@extends('admin.layouts.app')

@section('title', 'System health')

@php
    $style = [
        'ok' => ['acp-badge-success', 'check_circle', 'text-acp-success'],
        'warning' => ['acp-badge-warning', 'warning', 'text-acp-warning'],
        'error' => ['acp-badge-danger', 'error', 'text-acp-danger'],
    ];
@endphp

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">System health</h1>
            <p class="mt-1 text-sm text-acp-muted">Live checks of this installation. Nothing here changes data.</p>
        </div>
        <a href="{{ route('admin.health') }}" class="acp-btn-secondary"><span class="material-icons">refresh</span>Run again</a>
    </div>

    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        @foreach (['ok' => 'Passing', 'warning' => 'Warnings', 'error' => 'Problems'] as $status => $label)
            <div class="acp-card acp-card-body flex items-center gap-3">
                <span class="material-icons text-2xl {{ $style[$status][2] }}">{{ $style[$status][1] }}</span>
                <div>
                    <div class="text-2xl font-semibold">{{ $counts[$status] ?? 0 }}</div>
                    <div class="text-xs text-acp-muted">{{ $label }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_18rem]">
        <div class="acp-card overflow-hidden">
            <table class="acp-table">
                <thead><tr><th scope="col">Check</th><th scope="col">Result</th><th scope="col" class="w-28">Status</th></tr></thead>
                <tbody>
                @foreach ($checks as $check)
                    <tr>
                        <td class="font-medium">{{ $check->label }}</td>
                        <td>
                            <div>{{ $check->message }}</div>
                            @if ($check->hint)<div class="acp-help">{{ $check->hint }}</div>@endif
                        </td>
                        <td><span class="{{ $style[$check->status][0] }}">{{ $check->status }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-4">
            <div class="acp-card">
                <div class="acp-card-header"><h2 class="acp-card-title">Installation</h2></div>
                <dl class="acp-card-body space-y-2 text-sm">
                    <div class="flex justify-between gap-2"><dt class="text-acp-muted">Platform</dt><dd>{{ $platform['name'] }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-acp-muted">Version</dt><dd>{{ $platform['version'] }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-acp-muted">Vendor</dt><dd>{{ $platform['vendor'] }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-acp-muted">PHP</dt><dd>{{ PHP_VERSION }}</dd></div>
                </dl>
            </div>
            <div class="acp-card">
                <div class="acp-card-header"><h2 class="acp-card-title">Modules</h2><a href="{{ route('admin.modules.index') }}" class="text-xs text-acp-accent">Manage</a></div>
                <ul class="acp-card-body space-y-2 text-sm">
                    @forelse ($modules as $row)
                        <li class="flex justify-between gap-2"><span class="truncate">{{ $row['manifest']->name }}</span><span class="acp-badge-muted">{{ $row['state']->value }}</span></li>
                    @empty
                        <li class="text-acp-muted">No modules installed.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection
