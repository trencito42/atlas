<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminNotificationController extends Controller
{
    public function index(): View
    {
        $notifications = SiteNotification::with('user')->latest()->paginate(20);

        return view('admin.notifications.index', compact('notifications'));
    }

    public function create(): View
    {
        return view('admin.notifications.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'type' => 'required|in:info,warning,success,error',
            'send_to' => 'required|in:all,admins,moderators,members',
        ]);

        $users = $this->getUsersForSendTo($request->send_to);

        foreach ($users as $user) {
            SiteNotification::create([
                'user_id' => $user->id,
                'title' => $request->title,
                'message' => $request->message,
                'type' => $request->type,
            ]);
        }

        return redirect()->route('admin.notifications.index')->with('success', 'Notifications sent successfully.');
    }

    private function getUsersForSendTo(string $sendTo): Collection
    {
        return match ($sendTo) {
            'all' => User::all(),
            'admins' => User::role('Admin')->get(),
            'moderators' => User::role(['Admin', 'Moderator'])->get(),
            'members' => User::role('Member')->get(),
            default => collect(),
        };
    }
}
