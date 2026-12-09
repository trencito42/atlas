@extends('admin.layouts.app')

@section('content')
<div class="max-w-6xl mx-auto p-6">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-semibold text-white">Unban Appeals (Admin)</h1>
    </div>

    <div class="bg-zinc-900 border border-zinc-800 rounded-lg divide-y divide-zinc-800">
        @forelse($appeals as $appeal)
            <div class="p-4 flex items-center justify-between">
                <div>
                    <div class="text-white font-medium">#{{ $appeal->id }} &middot; {{ ucfirst($appeal->status) }}</div>
                    <div class="text-zinc-400 text-sm">User: {{ optional($appeal->user)->name ?? $appeal->steam_id }} &middot; Ban ID: {{ $appeal->sb_bid ?? 'N/A' }} &middot; {{ $appeal->created_at->diffForHumans() }}</div>
                </div>
                <a href="{{ route('appeals.admin.show', $appeal) }}" class="px-3 py-1 bg-zinc-800 text-white rounded">Review</a>
            </div>
        @empty
            <div class="p-6 text-zinc-500">No appeals.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $appeals->links() }}</div>
</div>
@endsection

