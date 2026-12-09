<?php

namespace App\Http\Controllers;

use App\Events\UserActivityEvent;
use App\Models\Attachment;
use App\Models\Forum;
use App\Models\Post;
use App\Models\Topic;
use App\Models\User;
use App\Notifications\Mentioned;
use App\Services\AuditLogger;
use App\Services\ContentFilterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TopicController extends Controller
{
    public function show(Topic $topic)
    {
        // Load forum for breadcrumbs/context
        $topic->load(['forum']);

        // Enforce forum access for authenticated users
        if (auth()->check() && Gate::denies('access-forum', $topic->forum)) {
            abort(404);
        }

        // Check if we have a post parameter for direct post linking
        if (request()->has('post')) {
            $postId = (int) request()->get('post');

            // Find the post and calculate which page it's on
            $post = $topic->posts()->where('id', $postId)->first();
            if ($post) {
                // Count posts before this one to determine page
                $postsBeforeCount = $topic->posts()
                    ->where('created_at', '<', $post->created_at)
                    ->orWhere(function ($query) use ($post) {
                        $query->where('created_at', '=', $post->created_at)
                            ->where('id', '<', $post->id);
                    })
                    ->count();

                $postsPerPage = 10;
                $correctPage = floor($postsBeforeCount / $postsPerPage) + 1;

                // Redirect to the correct page with anchor
                $url = route('topics.show', $topic);
                if ($correctPage > 1) {
                    $url .= '?page='.$correctPage;
                }
                $url .= '#post-'.$postId;

                return redirect($url);
            }
        }

        // Paginate posts (10 per page) with user counts and like state for auth user
        $postsQuery = $topic->posts()->with(['user' => function ($query) {
            $query->withCount(['posts', 'topics'])->with(['groups', 'favoriteAchievement', 'favoriteBadge', 'level']);
        }, 'attachments']);
        if (auth()->check()) {
            $postsQuery->with(['likes' => function ($q) {
                $q->where('user_id', auth()->id());
            }]);
        }
        $posts = $postsQuery->orderBy('created_at', 'asc')->paginate(10);

        // Increment views
        $topic->increment('views');

        // Set breadcrumbs
        $breadcrumbs = [
            ['title' => 'Home', 'url' => route('home')],
            ['title' => 'Forums', 'url' => route('forums.index')],
            ['title' => $topic->forum->name, 'url' => route('forums.show', $topic->forum), 'icon' => $topic->forum->icon ?? 'forum'],
            ['title' => $topic->title, 'url' => null],
        ];

        return view('topics.show', compact('topic', 'posts', 'breadcrumbs'));
    }

    public function create(Request $request, ?Forum $forum = null)
    {
        // If forum_id is passed as query parameter, use that instead
        if ($request->has('forum_id') && ! $forum) {
            $forum = Forum::findOrFail($request->forum_id);
        }

        if (! $forum) {
            return redirect()->route('forums.index')->with('error', 'Please select a forum to post in.');
        }

        // Prevent posting in category forums (those with children)
        if ($forum->children()->exists()) {
            return redirect()->route('forums.show', $forum)->with('error', 'You cannot create topics in a category. Please choose a subforum.');
        }

        $this->authorize('create', [Topic::class, $forum]);
        // Set breadcrumbs
        $breadcrumbs = [
            ['title' => 'Home', 'url' => route('home')],
            ['title' => 'Forums', 'url' => route('forums.index')],
            ['title' => $forum->name, 'url' => route('forums.show', $forum), 'icon' => $forum->icon ?? 'forum'],
            ['title' => 'Create Topic', 'url' => null],
        ];

        return view('topics.create', compact('forum', 'breadcrumbs'));
    }

    public function store(Request $request)
    {
        $forum = Forum::with('server')->findOrFail($request->forum_id);

        // Prevent posting in category forums (those with children)
        if ($forum->children()->exists()) {
            return redirect()->route('forums.show', $forum)->with('error', 'You cannot create topics in a category. Please choose a subforum.');
        }

        $this->authorize('create', [Topic::class, $forum]);

        $user = auth()->user();
        // Determine minimum content length
        $minContentLength = 10; // Default
        $canBypassMinLength = $user->hasGroupPermission('bypass_min_content_length');

        if (! $canBypassMinLength) {
            // Get minimum content length from user's groups
            foreach ($user->groups as $group) {
                if (isset($group->min_topic_content_length) && $group->min_topic_content_length > $minContentLength) {
                    $minContentLength = $group->min_topic_content_length;
                }
            }
        }

        $validated = $request->validate([
            'forum_id' => 'required|exists:forums,id',
            'title' => 'required|string|max:255',
            'content' => 'required|string|min:'.($canBypassMinLength ? 1 : $minContentLength),
            'is_sticky' => 'sometimes|boolean',
            'is_locked' => 'sometimes|boolean',
            'is_important' => 'sometimes|boolean',
        ]);

        // Language filter (banned words) for title and content; skip if user has bypass permission
        try {
            $user = auth()->user();
            $canBypass = $user && $user->hasGroupPermission('bypass_language_filter');
            if (! $canBypass) {
                $filter = app(ContentFilterService::class);
                $off = $filter->findInFields([
                    'title' => $validated['title'],
                    'content' => $validated['content'],
                ]);
                if (! empty($off)) {
                    $errs = [];
                    foreach ($off as $field => $w) {
                        $label = $field === 'title' ? 'title' : 'content';
                        $errs[$field] = "Your topic {$label} contains a banned word: '{$w}'. Please revise.";
                    }

                    return back()->withErrors($errs)->withInput();
                }
            }
        } catch (\Throwable $e) { /* ignore filter failures */
        }

        // Create topic
        $topic = Topic::create([
            'forum_id' => $validated['forum_id'],
            'user_id' => auth()->id(),
            'title' => $validated['title'],
            'is_sticky' => $request->boolean('is_sticky') && auth()->user()->can('moderate', $forum),
            'is_locked' => $request->boolean('is_locked') && auth()->user()->can('moderate', $forum),
            'is_important' => $request->boolean('is_important') && auth()->user()->can('moderate', $forum),
            'views' => 0,
            'last_post_at' => now(),
        ]);

        // Create first post
        $firstPost = Post::create([
            'topic_id' => $topic->id,
            'user_id' => auth()->id(),
            'content' => $validated['content'],
        ]);

        // Handle attachments for the first post
        if ($request->hasFile('attachments') && auth()->user()->canUploadAttachments()) {
            foreach ($request->file('attachments') as $file) {
                if ($file->isValid()) {
                    $attachment = Attachment::createFromUpload($file, $firstPost, auth()->user());
                    if (! $attachment) {
                        return back()->withErrors(['attachments' => 'Failed to upload one or more attachments.'])->withInput();
                    }
                }
            }
        }

        // Log topic creation
        AuditLogger::logForum('create', 'topic', $topic->id, [
            'title' => $validated['title'],
            'forum_id' => $forum->id,
            'forum_name' => $forum->name,
        ], $request);

        // Incremental XP: treat topic creation as a post XP (reuse per_post) plus optional bonus (future)
        $actor = auth()->user();
        $actor->addActivityXp(config('xp.per_post', 5));
        $actor->assignLevel();

        // Mentions in first post content (requires permission)
        try {
            $actor = auth()->user();
            if ($actor && $actor->hasGroupPermission('can_mention_users')) {
                if (preg_match_all('/@([A-Za-z0-9_\.\-]{2,32})/', $validated['content'], $m)) {
                    $names = array_unique($m[1] ?? []);
                    if (! empty($names)) {
                        $users = User::whereIn('name', $names)->get();
                        foreach ($users as $u) {
                            if ($u->id !== $actor->id && ($u->notify_mentions ?? true)) {
                                $ctx = [
                                    'topic_id' => $topic->id,
                                    'topic_title' => $topic->title,
                                    'by_user_id' => $actor->id,
                                    'by_user_name' => $actor->name,
                                    'url' => route('topics.show', $topic).'#post-'.$firstPost->id,
                                ];
                                try {
                                    $u->notify(new Mentioned('topic', $ctx));
                                } catch (\Throwable $e) { /* ignore */
                                }
                            }
                        }
                    }
                }
            }
        } catch (\Throwable $e) { /* ignore mention failures */
        }

        // Fire event for achievement checking
        event(new UserActivityEvent(auth()->user(), 'topic_created'));

        // Redirect based on forum type
        if ($forum->server) {
            // If this is a server forum, redirect to the server page
            return redirect()->route('servers.show', $forum->server)->with('status', 'Topic created successfully!');
        } else {
            // For regular forums, redirect to the forum
            return redirect()->route('forums.show', $forum)->with('status', 'Topic created successfully!');
        }
    }

    public function edit(Topic $topic)
    {
        $this->authorize('update', $topic);

        return view('topics.edit', compact('topic'));
    }

    public function update(Request $request, Topic $topic)
    {
        $this->authorize('update', $topic);

        $user = auth()->user();
        // Determine minimum content length
        $minContentLength = 10; // Default
        $canBypassMinLength = $user->hasGroupPermission('bypass_min_content_length');

        if (! $canBypassMinLength) {
            // Get minimum content length from user's groups
            foreach ($user->groups as $group) {
                if (isset($group->min_topic_content_length) && $group->min_topic_content_length > $minContentLength) {
                    $minContentLength = $group->min_topic_content_length;
                }
            }
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'sometimes|required|string|min:'.($canBypassMinLength ? 1 : $minContentLength),
            'is_sticky' => 'sometimes|boolean',
            'is_locked' => 'sometimes|boolean',
            'is_important' => 'sometimes|boolean',
        ]);

        // Update topic details
        $topic->update([
            'title' => $validated['title'],
            'is_sticky' => $request->boolean('is_sticky') && auth()->user()->can('moderate', $topic->forum),
            'is_locked' => $request->boolean('is_locked') && auth()->user()->can('moderate', $topic->forum),
            'is_important' => $request->boolean('is_important') && auth()->user()->can('moderate', $topic->forum),
        ]);

        // Update the first post content if provided
        if ($request->has('content') && $topic->posts->first()) {
            $firstPost = $topic->posts->first();

            // Only allow the topic author or moderators to edit content
            if (auth()->user()->id === $firstPost->user_id || auth()->user()->can('moderate', $topic->forum)) {
                $firstPost->update([
                    'content' => $validated['content'],
                    'updated_at' => now(),
                ]);
            }
        }

        return redirect()->route('topics.show', $topic)->with('status', 'Topic updated successfully!');
    }

    public function destroy(Topic $topic)
    {
        $this->authorize('delete', $topic);

        $forum = $topic->forum;
        $topic->delete();

        return redirect()->route('forums.show', $forum)->with('status', 'Topic deleted successfully!');
    }

    // Moderator actions
    public function move(Request $request, Topic $topic)
    {
        $this->authorize('moderate', $topic->forum);
        $validated = $request->validate([
            'forum_id' => 'required|exists:forums,id',
        ]);
        $topic->forum_id = $validated['forum_id'];
        $topic->save();

        return redirect()->route('topics.show', $topic)->with('status', 'Topic moved successfully!');
    }

    public function lock(Topic $topic)
    {
        $this->authorize('moderate', $topic->forum);
        $topic->update(['is_locked' => true]);

        return back()->with('status', 'Topic locked');
    }

    public function unlock(Topic $topic)
    {
        $this->authorize('moderate', $topic->forum);
        $topic->update(['is_locked' => false]);

        return back()->with('status', 'Topic unlocked');
    }

    public function pin(Topic $topic)
    {
        $this->authorize('moderate', $topic->forum);
        $topic->update(['is_sticky' => true]);

        return back()->with('status', 'Topic pinned');
    }

    public function unpin(Topic $topic)
    {
        $this->authorize('moderate', $topic->forum);
        $topic->update(['is_sticky' => false]);

        return back()->with('status', 'Topic unpinned');
    }
}
