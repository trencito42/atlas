<?php

namespace App\Http\Controllers;

use App\Events\UserActivityEvent;
use App\Models\Attachment;
use App\Models\Post;
use App\Models\Topic;
use App\Models\User;
use App\Notifications\Mentioned;
use App\Notifications\TopicReplied;
use App\Services\AuditLogger;
use App\Services\ContentFilterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PostController extends Controller
{
    /**
     * Redirect to topic with correct page for a specific post
     */
    public function show(Post $post)
    {
        $topic = $post->topic;

        // Check if topic still exists
        if (! $topic) {
            abort(404, 'Topic not found');
        }

        // Check if user has access to the forum
        if (auth()->check() && Gate::denies('access-forum', $topic->forum)) {
            abort(404);
        }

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

        // Build URL to topic with correct page and anchor
        $url = route('topics.show', $topic);
        if ($correctPage > 1) {
            $url .= '?page='.$correctPage;
        }
        $url .= '#post-'.$post->id;

        return redirect($url, 301); // Use permanent redirect for SEO
    }

    public function store(Request $request)
    {
        $topic = Topic::findOrFail($request->topic_id);

        // Check if topic is locked
        if ($topic->is_locked && ! auth()->user()->can('moderate', $topic->forum)) {
            return back()->withErrors(['message' => 'This topic is locked.']);
        }

        $this->authorize('create', [Post::class, $topic]);

        $user = auth()->user();
        // Determine minimum content length
        $minContentLength = 10; // Default
        $canBypassMinLength = $user->hasGroupPermission('bypass_min_content_length');

        if (! $canBypassMinLength) {
            // Get minimum content length from user's groups
            foreach ($user->groups as $group) {
                if (isset($group->min_post_length) && $group->min_post_length > $minContentLength) {
                    $minContentLength = $group->min_post_length;
                }
            }
        }

        $validated = $request->validate([
            'topic_id' => 'required|exists:topics,id',
            'content' => 'required|string|min:'.($canBypassMinLength ? 1 : $minContentLength),
        ]);

        // Language filter with bypass permission
        try {
            $canBypass = auth()->check() && auth()->user()->hasGroupPermission('bypass_language_filter');
            if (! $canBypass) {
                $filter = app(ContentFilterService::class);
                if ($bad = $filter->findInText($validated['content'])) {
                    return back()->withErrors(['content' => "Your post contains a banned word: '{$bad}'. Please revise your content."])->withInput();
                }
            }
        } catch (\Throwable $e) { /* ignore filter failures */
        }

        $post = Post::create([
            'topic_id' => $validated['topic_id'],
            'user_id' => auth()->id(),
            'content' => $validated['content'],
        ]);

        // Handle attachments
        if ($request->hasFile('attachments') && auth()->user()->canUploadAttachments()) {
            foreach ($request->file('attachments') as $file) {
                if ($file->isValid()) {
                    $attachment = Attachment::createFromUpload($file, $post, auth()->user());
                    if (! $attachment) {
                        return back()->withErrors(['attachments' => 'Failed to upload one or more attachments.'])->withInput();
                    }
                }
            }
        }

        // Log post creation
        AuditLogger::logForum('create', 'post', $post->id, [
            'topic_id' => $topic->id,
            'topic_title' => $topic->title,
            'content_excerpt' => str($validated['content'])->limit(80)->toString(),
        ], $request);

        // Apply incremental XP (per post) using delta multiplier logic
        $user = auth()->user();
        $user->addActivityXp(config('xp.per_post', 5));
        $user->assignLevel();

        // Update topic's last_post_at
        $topic->update(['last_post_at' => now()]);

        // Notify topic owner about reply (if not self and preference enabled)
        $owner = $topic->user;
        if ($owner && $owner->id !== auth()->id() && ($owner->notify_topic_replies ?? true)) {
            try {
                $owner->notify(new TopicReplied($post));
            } catch (\Throwable $e) { /* ignore */
            }
        }

        // Mentions in post content (requires permission)
        if (auth()->user()->hasGroupPermission('can_mention_users')) {
            if (preg_match_all('/@([A-Za-z0-9_\.\-]{2,32})/', $validated['content'], $m)) {
                $names = array_unique($m[1] ?? []);
                if (! empty($names)) {
                    $mentioned = User::whereIn('name', $names)->get();
                    foreach ($mentioned as $mu) {
                        if ($mu->id !== auth()->id() && ($mu->notify_mentions ?? true)) {
                            $ctx = [
                                'topic_id' => $topic->id,
                                'topic_title' => $topic->title,
                                'by_user_id' => auth()->id(),
                                'by_user_name' => auth()->user()->name,
                                'url' => route('topics.show', $topic).'#post-'.$post->id,
                            ];
                            try {
                                $mu->notify(new Mentioned('topic', $ctx));
                            } catch (\Throwable $e) { /* ignore */
                            }
                        }
                    }
                }
            }
        }

        // Fire event for achievement checking
        event(new UserActivityEvent(auth()->user(), 'post_created'));

        return redirect()->route('topics.show', $topic)->with('status', 'Reply posted successfully!');
    }

    public function edit(Post $post)
    {
        $this->authorize('update', $post);

        return view('posts.edit', compact('post'));
    }

    public function update(Request $request, Post $post)
    {
        $this->authorize('update', $post);

        $user = auth()->user();
        // Determine minimum content length
        $minContentLength = 10; // Default
        $canBypassMinLength = $user->hasGroupPermission('bypass_min_content_length');

        if (! $canBypassMinLength) {
            // Get minimum content length from user's groups
            foreach ($user->groups as $group) {
                if (isset($group->min_post_length) && $group->min_post_length > $minContentLength) {
                    $minContentLength = $group->min_post_length;
                }
            }
        }

        $validated = $request->validate([
            'content' => 'required|string|min:'.($canBypassMinLength ? 1 : $minContentLength),
        ]);

        // Language filter: banned words check
        try {
            $filter = app(ContentFilterService::class);
            if ($bad = $filter->findInText($validated['content'])) {
                return back()->withErrors(['content' => "Your post contains a banned word: '{$bad}'. Please revise your content."])->withInput();
            }
        } catch (\Throwable $e) { /* ignore filter failures */
        }

        $post->update([
            'content' => $validated['content'],
            'edited_at' => now(),
        ]);

        return redirect()->route('topics.show', $post->topic)->with('status', 'Post updated successfully!');
    }

    public function destroy(Post $post)
    {
        $this->authorize('delete', $post);

        $topic = $post->topic;
        $post->delete();

        return redirect()->route('topics.show', $topic)->with('status', 'Post deleted successfully!');
    }
}
