<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function readAll(Request $request)
    {
        $user = $request->user();
        // Mark all unread database notifications as read for this user
        $user->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('notifications.index')->with('status', 'All notifications marked as read');
    }

    public function go(Request $request, string $notificationId)
    {
        $user = $request->user();
        $n = $user->notifications()->whereKey($notificationId)->firstOrFail();
        if (is_null($n->read_at)) {
            $n->markAsRead();
        }
        $data = $n->data ?? [];
        $url = $data['url'] ?? null;

        return $url ? redirect($url) : redirect()->route('notifications.index');
    }

    public function markAsRead(Request $request, $notificationId)
    {
        $user = $request->user();
        $notification = $user->notifications()->whereKey($notificationId)->firstOrFail();
        $notification->markAsRead();

        return response()->json(['success' => true]);
    }
}
