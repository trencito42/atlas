@extends('admin.layouts.app')

@section('title', 'Attachments - Admin Panel - ' . config('product.community.name'))

@php
    $fmt = function ($bytes) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = (float) $bytes;
        for ($i = 0; $bytes >= 1024 && $i < count($units) - 1; $i++) { $bytes /= 1024; }
        return round($bytes, 1) . ' ' . $units[$i];
    };
@endphp

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white">Attachments</h1>
            <p class="text-zinc-400 text-sm">Review, approve and remove files uploaded by members.</p>
        </div>
        <form method="POST" action="{{ route('admin.attachments.cleanup') }}">
            @csrf
            <button class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm">Clean up temporary uploads</button>
        </form>
    </div>

    @include('admin.attachments._nav')

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach ([
            ['Total files', number_format($stats['total'])],
            ['Pending approval', number_format($stats['pending_approval'])],
            ['Storage used', $fmt($stats['total_size'])],
            ['Uploaded today', number_format($stats['today_uploads'])],
        ] as [$label, $value])
            <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-4">
                <div class="text-xs uppercase tracking-wide text-zinc-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-semibold text-white">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    <form method="GET" class="flex flex-wrap gap-3 mb-4">
        <input type="search" name="search" value="{{ $search }}" placeholder="File name, type or uploader"
               class="flex-1 min-w-[12rem] rounded-lg bg-zinc-900 border-zinc-700 text-zinc-100 text-sm">
        <select name="type" class="rounded-lg bg-zinc-900 border-zinc-700 text-zinc-100 text-sm">
            <option value="">All types</option>
            @foreach (['image' => 'Images', 'video' => 'Video', 'audio' => 'Audio', 'application' => 'Documents & other'] as $value => $label)
                <option value="{{ $value }}" @selected($filterType === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="approval" class="rounded-lg bg-zinc-900 border-zinc-700 text-zinc-100 text-sm">
            <option value="">Any status</option>
            <option value="1" @selected($filterApproval === '1')>Approved</option>
            <option value="0" @selected($filterApproval === '0')>Pending</option>
        </select>
        <button class="px-4 py-2 rounded-lg bg-orange-600 hover:bg-orange-500 text-white text-sm">Filter</button>
    </form>

    <form method="POST" action="{{ route('admin.attachments.bulk-action') }}" x-data="{ all: false }">
        @csrf
        <div class="overflow-x-auto rounded-xl border border-zinc-800">
            <table class="min-w-full text-sm">
                <thead class="bg-zinc-900 text-zinc-400 text-left">
                    <tr>
                        <th class="p-3 w-8"><input type="checkbox" x-model="all" @change="$root.querySelectorAll('.row-check').forEach(c => c.checked = all)"></th>
                        <th class="p-3">File</th>
                        <th class="p-3">Uploader</th>
                        <th class="p-3">Size</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Uploaded</th>
                        <th class="p-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-800 text-zinc-200">
                    @forelse ($attachments as $attachment)
                        <tr>
                            <td class="p-3"><input type="checkbox" class="row-check" name="attachments[]" value="{{ $attachment->id }}"></td>
                            <td class="p-3">
                                <a href="{{ route('admin.attachments.show', $attachment) }}" class="text-white hover:underline">{{ $attachment->original_filename }}</a>
                                <div class="text-xs text-zinc-500">{{ $attachment->mime_type }}</div>
                            </td>
                            <td class="p-3">{{ $attachment->user?->name ?? 'Deleted user' }}</td>
                            <td class="p-3">{{ $fmt($attachment->file_size) }}</td>
                            <td class="p-3">
                                @if ($attachment->is_approved)
                                    <span class="text-emerald-400">Approved</span>
                                @else
                                    <span class="text-amber-400">Pending</span>
                                @endif
                            </td>
                            <td class="p-3 text-zinc-400">{{ $attachment->created_at?->diffForHumans() }}</td>
                            <td class="p-3 text-right">
                                <a href="{{ route('admin.attachments.show', $attachment) }}" class="text-orange-400 hover:text-orange-300">Details</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-6 text-center text-zinc-500">No attachments found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($attachments->count())
            <div class="flex items-center gap-3 mt-4">
                <select name="action" class="rounded-lg bg-zinc-900 border-zinc-700 text-zinc-100 text-sm">
                    <option value="approve">Approve selected</option>
                    <option value="reject">Mark selected as pending</option>
                    <option value="delete">Delete selected</option>
                </select>
                <button class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm"
                        onclick="return this.form.action.value !== 'delete' || confirm('Delete the selected files permanently?')">Apply</button>
            </div>
        @endif
    </form>

    <div class="mt-6">{{ $attachments->withQueryString()->links() }}</div>
</div>
@endsection
