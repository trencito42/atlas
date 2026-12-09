@extends('admin.layouts.app')

@section('title', 'Attachment permissions - Admin Panel - ' . config('product.community.name'))

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <h1 class="text-2xl font-bold text-white">Attachment permissions</h1>
    <p class="text-zinc-400 text-sm mb-6">Upload limits and rights per user group. Sizes are in kilobytes.</p>

    @include('admin.attachments._nav')

    <div class="space-y-4">
        @foreach ($groups as $group)
            <form method="POST" action="{{ route('admin.attachments.permissions.update', $group) }}"
                  class="rounded-xl border border-zinc-800 bg-zinc-900 p-4">
                @csrf @method('PUT')
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-semibold" style="color: {{ $group->color }}">{{ $group->name }}</h2>
                    <button class="px-3 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-500 text-white text-sm">Save</button>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 text-sm text-zinc-300">
                    @foreach ([
                        'can_upload_attachments' => 'Can upload',
                        'can_download_attachments' => 'Can download',
                        'can_delete_own_attachments' => 'Can delete own files',
                        'can_delete_any_attachments' => 'Can delete any file',
                        'attachments_require_approval' => 'Uploads need approval',
                    ] as $field => $label)
                        <label class="flex items-center gap-2">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" name="{{ $field }}" value="1" @checked($group->{$field})>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>

                <div class="grid sm:grid-cols-3 gap-3 mt-3 text-sm">
                    @foreach ([
                        'max_attachment_size' => 'Max file size (KB)',
                        'max_attachments_per_post' => 'Max files per post',
                        'daily_attachment_quota' => 'Daily quota (KB)',
                    ] as $field => $label)
                        <label class="text-zinc-400">{{ $label }}
                            <input type="number" min="0" name="{{ $field }}" value="{{ (int) $group->{$field} }}"
                                   class="mt-1 w-full rounded-lg bg-zinc-950 border-zinc-700 text-zinc-100">
                        </label>
                    @endforeach
                </div>
            </form>
        @endforeach
    </div>
</div>
@endsection
