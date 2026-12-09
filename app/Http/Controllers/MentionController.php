<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class MentionController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth']);
    }

    /**
     * Search users by name prefix for @mention dropdown.
     * Only returns users who allow mentions (notify_mentions = true).
     */
    public function search(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        if ($q === '' || strlen($q) < 1) {
            return response()->json([]);
        }

        // Require permission to use mentions
        if (! auth()->check()) {
            return response()->json([]);
        }
        $actor = auth()->user();
        $allowed = false;
        try {
            // Primary gate: group permission
            $allowed = $actor->hasGroupPermission('can_mention_users');
            // Fallback: if user has common roles but no group permission configured yet, allow
            if (! $allowed) {
                $allowed = ($actor->hasRole('Admin') || $actor->hasRole('Moderator') || $actor->hasRole('VIP') || $actor->hasRole('Member'));
            }
        } catch (\Throwable $e) { /* ignore */
        }
        if (! $allowed) {
            return response()->json([]);
        }

        $results = User::query()
            ->where('name', 'like', $q.'%')
            ->where(function ($qq) {
                $qq->whereNull('notify_mentions')->orWhere('notify_mentions', true);
            })
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name']);

        return response()->json($results);
    }
}
