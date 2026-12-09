<?php

namespace App\Http\Controllers;

use App\Models\Draft;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class DraftController extends Controller
{
    public function upsert(Request $request)
    {
        Gate::authorize('manage-drafts');

        $data = $request->validate([
            'key' => 'required|string|max:255',
            'content' => 'nullable|string',
            'draftable_type' => 'nullable|string|max:100',
            'draftable_id' => 'nullable|integer'
        ]);

        $draft = Draft::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'key' => $data['key'],
            ],
            [
                'draftable_type' => $data['draftable_type'] ?? null,
                'draftable_id' => $data['draftable_id'] ?? null,
                'content' => $data['content'] ?? null,
            ]
        );

        return response()->json([
            'success' => true,
            'updated_at' => $draft->updated_at?->toIso8601String(),
        ]);
    }

    public function show(Request $request)
    {
        Gate::authorize('manage-drafts');
        
        $request->validate(['key' => 'required|string|max:255']);
        $draft = Draft::where('user_id', Auth::id())->where('key', $request->key)->first();
        return response()->json([
            'exists' => (bool) $draft,
            'content' => $draft?->content,
            'updated_at' => $draft?->updated_at?->toIso8601String(),
        ]);
    }

    public function destroy(Request $request)
    {
        Gate::authorize('manage-drafts');
        
        $request->validate(['key' => 'required|string|max:255']);
        Draft::where('user_id', Auth::id())->where('key', $request->key)->delete();
        return response()->json(['success' => true]);
    }
}
