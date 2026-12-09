@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto p-6">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-semibold text-white">My Appeals</h1>
        <a href="{{ route('appeals.create') }}" class="px-4 py-2 bg-orange-600 text-white rounded">New Appeal</a>
    </div>

    <div class="bg-zinc-900 border border-zinc-800 rounded-lg divide-y divide-zinc-800">
        @forelse($appeals as $appeal)
            <div class="p-4 flex items-center justify-between">
                <div>
                    <div class="text-white font-medium">Appeal #{{ $appeal->id }} — {{ ucfirst($appeal->status) }}</div>
                    <div class="text-zinc-400 text-sm">Ban ID: {{ $appeal->sb_bid ?? 'N/A' }} · Submitted {{ $appeal->created_at->diffForHumans() }}</div>
                </div>
                <a href="{{ route('appeals.show', $appeal) }}" class="text-orange-400 hover:text-orange-300">View</a>
            </div>
        @empty
            <div class="p-6 text-zinc-500">No appeals yet.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $appeals->links() }}</div>
</div>
@endsection

