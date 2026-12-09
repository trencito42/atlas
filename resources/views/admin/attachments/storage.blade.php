@extends('admin.layouts.app')

@section('title', 'Attachment storage - Admin Panel - ' . config('product.community.name'))

@php
    $fmt = function ($bytes) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = (float) $bytes;
        for ($i = 0; $bytes >= 1024 && $i < count($units) - 1; $i++) { $bytes /= 1024; }
        return round($bytes, 1) . ' ' . $units[$i];
    };
@endphp

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <h1 class="text-2xl font-bold text-white mb-6">Attachment storage</h1>

    @include('admin.attachments._nav')

    <div class="grid lg:grid-cols-3 gap-6">
        @foreach ([
            ['By type', $usageByType, fn ($row) => ucfirst($row->type ?: 'unknown'), 'count'],
            ['By month (last 12)', $usageByMonth, fn ($row) => $row->month, 'count'],
            ['Top uploaders', $topUploaders, fn ($row) => $row->user?->name ?? 'Deleted user', 'upload_count'],
        ] as [$title, $rows, $label, $countField])
            <section class="rounded-xl border border-zinc-800 bg-zinc-900 p-4">
                <h2 class="text-sm font-semibold text-zinc-300 mb-3">{{ $title }}</h2>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-zinc-800">
                        @forelse ($rows as $row)
                            <tr>
                                <td class="py-2 text-zinc-200">{{ $label($row) }}</td>
                                <td class="py-2 text-right text-zinc-400 tabular-nums">{{ number_format($row->{$countField}) }} files</td>
                                <td class="py-2 text-right text-zinc-200 tabular-nums">{{ $fmt($row->total_size) }}</td>
                            </tr>
                        @empty
                            <tr><td class="py-4 text-center text-zinc-500" colspan="3">No data yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach
    </div>
</div>
@endsection
