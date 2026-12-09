<?php

namespace App\Http\Controllers;

use App\Models\Topic;
use Illuminate\Http\Request;

class SimilarTopicsController extends Controller
{
    public function index(Request $request)
    {
        $title = trim($request->get('title', ''));
        if (strlen($title) < 3) {
            return response()->json(['data' => []]);
        }
        $q = Topic::query()->select(['id', 'title', 'forum_id', 'created_at'])
            ->where('title', 'like', '%'.str_replace(['%', '_'], '', $title).'%')
            ->orderBy('created_at', 'desc')
            ->limit(8)
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'title' => $t->title,
                'url' => route('topics.show', $t),
                'age' => $t->created_at->diffForHumans(),
            ]);

        return response()->json(['data' => $q]);
    }
}
