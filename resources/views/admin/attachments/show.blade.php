@extends('admin.layouts.app')

@section('title', 'Attachment details - Admin Panel - ' . config('product.community.name'))

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <a href="{{ route('admin.attachments.index') }}" class="text-sm text-zinc-400 hover:text-white">&larr; All attachments</a>
    <h1 class="mt-2 mb-6 text-2xl font-bold text-white break-all">{{ $attachment->original_filename }}</h1>

    @include('admin.attachments._nav')

    <div class="grid md:grid-cols-2 gap-6">
        <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-4 flex items-center justify-center min-h-[12rem]">
            @if ($attachment->is_image && $attachment->fileExists())
                <img src="{{ $attachment->url }}" alt="" class="max-h-80 rounded-lg">
            @else
                <span class="text-zinc-500 text-sm">{{ $attachment->fileExists() ? 'No preview for this file type.' : 'File is missing from storage.' }}</span>
            @endif
        </div>

        <dl class="rounded-xl border border-zinc-800 bg-zinc-900 p-4 text-sm grid grid-cols-3 gap-y-2">
            <dt class="text-zinc-500">Type</dt><dd class="col-span-2 text-zinc-200">{{ $attachment->mime_type }}</dd>
            <dt class="text-zinc-500">Size</dt><dd class="col-span-2 text-zinc-200">{{ $attachment->human_file_size }}</dd>
            <dt class="text-zinc-500">Uploader</dt><dd class="col-span-2 text-zinc-200">{{ $attachment->user?->name ?? 'Deleted user' }}</dd>
            <dt class="text-zinc-500">Attached to</dt>
            <dd class="col-span-2 text-zinc-200">{{ $attachment->attachable ? class_basename($attachment->attachable_type) . ' #' . $attachment->attachable_id : 'Nothing (temporary upload)' }}</dd>
            <dt class="text-zinc-500">Downloads</dt><dd class="col-span-2 text-zinc-200">{{ number_format($attachment->download_count) }}</dd>
            <dt class="text-zinc-500">Status</dt><dd class="col-span-2 {{ $attachment->is_approved ? 'text-emerald-400' : 'text-amber-400' }}">{{ $attachment->is_approved ? 'Approved' : 'Pending approval' }}</dd>
            <dt class="text-zinc-500">SHA-256</dt><dd class="col-span-2 text-zinc-400 font-mono text-xs break-all">{{ $attachment->file_hash }}</dd>
            <dt class="text-zinc-500">Uploaded</dt><dd class="col-span-2 text-zinc-200">{{ $attachment->created_at }}</dd>
        </dl>
    </div>

    <div class="flex flex-wrap gap-3 mt-6">
        @if ($attachment->is_approved)
            <form method="POST" action="{{ route('admin.attachments.reject', $attachment) }}">@csrf
                <button class="px-4 py-2 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm">Mark as pending</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.attachments.approve', $attachment) }}">@csrf
                <button class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm">Approve</button>
            </form>
        @endif
        <form method="POST" action="{{ route('admin.attachments.destroy', $attachment) }}" onsubmit="return confirm('Delete this file permanently?')">
            @csrf @method('DELETE')
            <button class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-500 text-white text-sm">Delete</button>
        </form>
    </div>
</div>
@endsection
