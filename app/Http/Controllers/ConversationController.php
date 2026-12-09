<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\ConversationMessageReceived;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $query = auth()->user()->conversations()
            ->with(['latestMessage.user', 'participants'])
            ->orderBy('last_message_at', 'desc');

        // Unread filter
        if ($request->boolean('unread')) {
            $query->where(function ($q) {
                $q->whereNull('conversation_participants.last_read_at')
                    ->orWhereColumn('conversation_participants.last_read_at', '<', 'conversations.last_message_at');
            });
        }

        // Simple search: subject and latest message content
        if ($request->filled('q')) {
            $qStr = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $request->input('q')).'%';
            $query->where(function ($qq) use ($qStr) {
                $qq->where('subject', 'like', $qStr)
                    ->orWhereHas('latestMessage', function ($mq) use ($qStr) {
                        $mq->where('content', 'like', $qStr);
                    });
            });
        }

        $conversations = $query->paginate(15)->appends($request->only(['q', 'unread']));

        return view('conversations.index', compact('conversations'));
    }

    public function show(Conversation $conversation)
    {
        // Check if user is participant
        if (! $conversation->participants->contains(auth()->user())) {
            abort(403);
        }

        $conversation->load(['messages.user', 'messages.attachments', 'participants']);

        // Mark messages as read
        $conversation->participants()
            ->where('user_id', auth()->id())
            ->update(['last_read_at' => now()]);

        return view('conversations.show', compact('conversation'));
    }

    public function create(Request $request)
    {
        $recipientId = $request->get('recipient');
        $recipient = null;

        if ($recipientId) {
            $recipient = User::findOrFail($recipientId);
        }

        // Set breadcrumbs
        $breadcrumbs = [
            ['title' => 'Home', 'url' => route('home')],
            ['title' => 'Messages', 'url' => route('conversations.index'), 'icon' => 'mail'],
            ['title' => 'New Message', 'url' => null],
        ];

        return view('conversations.create', compact('recipient', 'breadcrumbs'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'recipient_id' => 'required|exists:users,id|different:'.auth()->id(),
            'subject' => 'required|string|max:255',
            'content' => 'required|string|max:10000',
        ]);

        // Language filter: subject and content (bypass via permission)
        try {
            $canBypass = auth()->check() && auth()->user()->hasGroupPermission('bypass_language_filter');
            if (! $canBypass) {
                $filter = app(\App\Services\ContentFilterService::class);
                $off = $filter->findInFields([
                    'subject' => $validated['subject'],
                    'content' => $validated['content'],
                ]);
                if (! empty($off)) {
                    $errs = [];
                    foreach ($off as $field => $w) {
                        $errs[$field] = "Your message {$field} contains a banned word: '{$w}'. Please revise.";
                    }

                    return back()->withErrors($errs)->withInput();
                }
            }
        } catch (\Throwable $e) { /* ignore */
        }

        // Check if conversation already exists between these users
        $existingConversation = Conversation::whereHas('participants', function ($q) {
            $q->where('user_id', auth()->id());
        })->whereHas('participants', function ($q) use ($validated) {
            $q->where('user_id', $validated['recipient_id']);
        })->whereDoesntHave('participants', function ($q) use ($validated) {
            $q->whereNotIn('user_id', [auth()->id(), $validated['recipient_id']]);
        })->first();

        if ($existingConversation) {
            // Add message to existing conversation
            $message = Message::create([
                'conversation_id' => $existingConversation->id,
                'user_id' => auth()->id(),
                'content' => $validated['content'],
            ]);

            $existingConversation->update(['last_message_at' => now()]);

            // Mentions in message (requires permission)
            if (auth()->user()->hasGroupPermission('can_mention_users')) {
                if (preg_match_all('/@([A-Za-z0-9_\.\-]{2,32})/', $validated['content'], $m)) {
                    $names = array_unique($m[1] ?? []);
                    if (! empty($names)) {
                        $mentioned = User::whereIn('name', $names)->get();
                        foreach ($mentioned as $mu) {
                            if ($mu->id !== auth()->id() && ($mu->notify_mentions ?? true)) {
                                $ctx = [
                                    'conversation_id' => $existingConversation->id,
                                    'by_user_id' => auth()->id(),
                                    'by_user_name' => auth()->user()->name,
                                    'url' => route('conversations.show', $existingConversation).'#message-'.$message->id,
                                ];
                                try {
                                    $mu->notify(new \App\Notifications\Mentioned('conversation', $ctx));
                                } catch (\Throwable $e) { /* ignore */
                                }
                            }
                        }
                    }
                }
            }

            // Notify other participants
            foreach ($existingConversation->participants as $p) {
                if ($p->id !== auth()->id() && ($p->notify_private_messages ?? true)) {
                    try {
                        $p->notify(new ConversationMessageReceived($existingConversation, $message));
                    } catch (\Throwable $e) { /* ignore */
                    }
                }
            }

            return redirect()->route('conversations.show', $existingConversation)
                ->with('status', 'Message sent!');
        }

        // Create new conversation
        $conversation = Conversation::create([
            'subject' => $validated['subject'],
            'created_by' => auth()->id(),
            'last_message_at' => now(),
        ]);

        // Add participants
        $conversation->participants()->attach([
            auth()->id() => ['last_read_at' => now()],
            $validated['recipient_id'] => ['last_read_at' => null],
        ]);

        // Create first message
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'user_id' => auth()->id(),
            'content' => $validated['content'],
        ]);

        // Mentions in first message (requires permission)
        if (auth()->user()->hasGroupPermission('can_mention_users')) {
            if (preg_match_all('/@([A-Za-z0-9_\.\-]{2,32})/', $validated['content'], $m)) {
                $names = array_unique($m[1] ?? []);
                if (! empty($names)) {
                    $mentioned = User::whereIn('name', $names)->get();
                    foreach ($mentioned as $mu) {
                        if ($mu->id !== auth()->id() && ($mu->notify_mentions ?? true)) {
                            $ctx = [
                                'conversation_id' => $conversation->id,
                                'by_user_id' => auth()->id(),
                                'by_user_name' => auth()->user()->name,
                                'url' => route('conversations.show', $conversation).'#message-'.$message->id,
                            ];
                            try {
                                $mu->notify(new \App\Notifications\Mentioned('conversation', $ctx));
                            } catch (\Throwable $e) { /* ignore */
                            }
                        }
                    }
                }
            }
        }

        // Notify recipient
        $recipient = User::find($validated['recipient_id']);
        if ($recipient && ($recipient->notify_private_messages ?? true)) {
            try {
                $recipient->notify(new ConversationMessageReceived($conversation, $message));
            } catch (\Throwable $e) { /* ignore */
            }
        }

        return redirect()->route('conversations.show', $conversation)
            ->with('status', 'Conversation started!');
    }

    public function reply(Request $request, Conversation $conversation)
    {
        // Check if user is participant
        if (! $conversation->participants->contains(auth()->user())) {
            abort(403);
        }

        $validated = $request->validate([
            'content' => 'required|string|max:10000',
        ]);

        // Language filter: content only (bypass via permission)
        try {
            $canBypass = auth()->check() && auth()->user()->hasGroupPermission('bypass_language_filter');
            if (! $canBypass) {
                $filter = app(\App\Services\ContentFilterService::class);
                if ($bad = $filter->findInText($validated['content'])) {
                    return back()->withErrors(['content' => "Your message contains a banned word: '{$bad}'. Please revise."])->withInput();
                }
            }
        } catch (\Throwable $e) { /* ignore */
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'user_id' => auth()->id(),
            'content' => $validated['content'],
        ]);

        // Handle attachments
        if ($request->hasFile('attachments') && auth()->user()->canUploadAttachments()) {
            foreach ($request->file('attachments') as $file) {
                if ($file->isValid()) {
                    $attachment = \App\Models\Attachment::createFromUpload($file, $message, auth()->user());
                    if (! $attachment) {
                        return back()->withErrors(['attachments' => 'Failed to upload one or more attachments.'])->withInput();
                    }
                }
            }
        }

        $conversation->update(['last_message_at' => now()]);

        // Mentions in reply (requires permission)
        if (auth()->user()->hasGroupPermission('can_mention_users')) {
            if (preg_match_all('/@([A-Za-z0-9_\.\-]{2,32})/', $validated['content'], $m)) {
                $names = array_unique($m[1] ?? []);
                if (! empty($names)) {
                    $mentioned = User::whereIn('name', $names)->get();
                    foreach ($mentioned as $mu) {
                        if ($mu->id !== auth()->id() && ($mu->notify_mentions ?? true)) {
                            $ctx = [
                                'conversation_id' => $conversation->id,
                                'by_user_id' => auth()->id(),
                                'by_user_name' => auth()->user()->name,
                                'url' => route('conversations.show', $conversation).'#message-'.$message->id,
                            ];
                            try {
                                $mu->notify(new \App\Notifications\Mentioned('conversation', $ctx));
                            } catch (\Throwable $e) { /* ignore */
                            }
                        }
                    }
                }
            }
        }

        // Notify other participants
        foreach ($conversation->participants as $p) {
            if ($p->id !== auth()->id() && ($p->notify_private_messages ?? true)) {
                try {
                    $p->notify(new ConversationMessageReceived($conversation, $message));
                } catch (\Throwable $e) { /* ignore */
                }
            }
        }

        return redirect()->route('conversations.show', $conversation)
            ->with('status', 'Message sent!');
    }

    public function leave(Request $request, Conversation $conversation)
    {
        $userId = auth()->id();
        // Verify the user is part of this conversation (including if already left previously)
        $isParticipant = $conversation->participantsAll()->where('users.id', $userId)->exists();
        if (! $isParticipant) {
            abort(403);
        }

        // If already left, just redirect
        $pivot = $conversation->participantsAll()->where('users.id', $userId)->first()?->pivot;
        if ($pivot && $pivot->left_at) {
            return redirect()->route('conversations.index')->with('status', 'You have already left this conversation.');
        }

        // Add a small system-like message that user left
        try {
            Message::create([
                'conversation_id' => $conversation->id,
                'user_id' => $userId,
                'content' => '[i]left the conversation[/i]',
            ]);
            $conversation->update(['last_message_at' => now()]);
        } catch (\Throwable $e) { /* ignore */
        }

        // Mark as left on pivot (do not detach)
        $conversation->participantsAll()->updateExistingPivot($userId, ['left_at' => now()]);

        // If no active participants remain, consider deleting conversation
        if ($conversation->participants()->count() === 0) {
            try {
                $conversation->messages()->delete();
            } catch (\Throwable $e) {
            }
            $conversation->delete();

            return redirect()->route('conversations.index')->with('status', 'Conversation deleted as no participants remained.');
        }

        return redirect()->route('conversations.index')->with('status', 'You left the conversation.');
    }

    public function destroy(Request $request, Conversation $conversation)
    {
        // Only creator or admin can delete entirely
        $user = auth()->user();
        if (! ($user->id === $conversation->created_by || $user->hasRole('Admin'))) {
            abort(403);
        }
        try {
            $conversation->messages()->delete();
        } catch (\Throwable $e) {
        }
        try {
            $conversation->participants()->detach();
        } catch (\Throwable $e) {
        }
        $conversation->delete();

        return redirect()->route('conversations.index')->with('status', 'Conversation deleted.');
    }

    /**
     * Add a new participant to the conversation
     */
    public function addParticipant(Request $request, Conversation $conversation)
    {
        // Check if user is a participant and has permission to add others
        if (! $conversation->participants->contains(auth()->user())) {
            return response()->json(['error' => 'You must be a participant to add others'], 403);
        }

        // Check if user has permission to add participants
        if (! auth()->user()->hasGroupPermission('pm_add_participants')) {
            return response()->json(['error' => 'You do not have permission to add participants'], 403);
        }

        // Validate request
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        // Check if user is already a participant
        if ($conversation->participantsAll()->where('users.id', $validated['user_id'])->exists()) {
            return response()->json(['error' => 'User is already a participant'], 422);
        }

        // Get group limits for max participants
        $currentParticipantsCount = $conversation->participants()->count();
        $maxParticipants = auth()->user()->getGroupPermissionValue('pm_max_participants', 10);

        if ($currentParticipantsCount >= $maxParticipants) {
            return response()->json(['error' => "You cannot add more than {$maxParticipants} participants"], 422);
        }

        // Add user to conversation
        $user = \App\Models\User::find($validated['user_id']);
        $conversation->participants()->attach($validated['user_id'], ['last_read_at' => null]);

        // Create system message that user was added
        $message = \App\Models\Message::create([
            'conversation_id' => $conversation->id,
            'user_id' => auth()->id(),
            'content' => '[i]added '.$user->name.' to the conversation[/i]',
            'is_system' => true,
        ]);
        $conversation->update(['last_message_at' => now()]);

        // Notify the added user if they have notification preference enabled
        if ($user && ($user->notify_pm_participants ?? true)) {
            try {
                $user->notify(new \App\Notifications\ConversationParticipantAdded(
                    $conversation,
                    auth()->user()
                ));
            } catch (\Throwable $e) {
                // Ignore notification errors
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'participant' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'avatar_url' => $user->avatar_url,
                ],
            ]);
        }

        return redirect()->route('conversations.show', $conversation)
            ->with('status', "Added {$user->name} to the conversation");
    }

    /**
     * Remove a participant from the conversation
     */
    public function removeParticipant(Request $request, Conversation $conversation, \App\Models\User $user)
    {
        // Use the policy to check permission
        if (! auth()->user()->can('removeParticipant', [$conversation, $user])) {
            return response()->json(['error' => 'You do not have permission to remove this participant'], 403);
        }

        // Cannot remove self using this method (use leave instead)
        if ($user->id === auth()->id()) {
            return response()->json(['error' => 'Use the leave function to remove yourself'], 422);
        }

        // Check if user is actually a participant
        if (! $conversation->participants->contains($user)) {
            return response()->json(['error' => 'User is not a participant'], 404);
        }

        // Remove by marking as left (do not actually detach)
        $conversation->participantsAll()->updateExistingPivot($user->id, ['left_at' => now()]);

        // Create system message that user was removed
        $message = \App\Models\Message::create([
            'conversation_id' => $conversation->id,
            'user_id' => auth()->id(),
            'content' => '[i]removed '.$user->name.' from the conversation[/i]',
            'is_system' => true,
        ]);
        $conversation->update(['last_message_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
            ]);
        }

        return redirect()->route('conversations.show', $conversation)
            ->with('status', "Removed {$user->name} from the conversation");
    }
}
