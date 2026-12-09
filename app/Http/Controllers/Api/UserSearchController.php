<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Username autocomplete used by the conversation participant picker.
 * Authenticated, throttled, and returns only public profile fields.
 */
class UserSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:50'],
        ]);

        $term = addcslashes($validated['q'], '%_\\');

        $users = User::query()
            ->where('name', 'like', '%' . $term . '%')
            ->whereKeyNot($request->user()->id)
            ->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END', [$term . '%'])
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'avatar']);

        return response()->json($users->map(fn (User $user) => [
            'id' => $user->id,
            'name' => $user->name,
            'avatar' => $user->avatar ?: '/avatar/' . rawurlencode($user->name),
        ])->values());
    }
}
