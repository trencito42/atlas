<?php

namespace App\Http\Controllers;

use App\Models\User;

class MembersController extends Controller
{
    public function index()
    {
        $query = User::query()
            ->with('roles')
            ->withCount('posts');

        // Search
        if (request()->filled('search')) {
            $search = request('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('steam_username', 'like', "%{$search}%");
            });
        }

        // Status filter
        if (request()->filled('status')) {
            switch (request('status')) {
                case 'online':
                    $query->where('last_seen', '>=', now()->subMinutes(5));
                    break;
                case 'admins':
                    $query->whereHas('roles', fn ($q) => $q->where('name', 'Admin'));
                    break;
                case 'moderators':
                    $query->whereHas('roles', fn ($q) => $q->where('name', 'Moderator'));
                    break;
            }
        }

        // Sorting
        $sort = request('sort', 'join_date');
        switch ($sort) {
            case 'name':
                $query->orderBy('name');
                break;
            case 'posts':
                $query->orderByDesc('posts_count');
                break;
            case 'last_active':
                $query->orderByRaw('last_seen IS NULL, last_seen DESC');
                break;
            case 'join_date':
            default:
                $query->orderByDesc('created_at');
                break;
        }

        $members = $query->paginate(20);

        return view('members.index', compact('members'));
    }
}
