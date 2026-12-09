{{--
    Maintenance / 503 page. Pre-rendered by `php artisan down --render`, so it is the
    same HTML for every visitor: no user data, no secrets, no admin controls. Admins
    get back in through the bypass link shown in Admin CP → Maintenance.
--}}
@extends('layouts.maintenance')

@php
    $maintenance = \Illuminate\Support\Facades\Cache::get('maintenance_data', []);
    $message = $maintenance['message'] ?? null;
    $expectedEnd = isset($maintenance['expected_end']) ? \Carbon\Carbon::parse($maintenance['expected_end']) : null;
@endphp

@section('title', 'Down for maintenance · ' . config('product.community.name'))

@section('content')
    <div class="mx-auto w-full max-w-xl text-center">
        <div class="mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-accent/25">
            <x-application-logo class="h-9 w-9" />
        </div>
        <p class="text-sm font-semibold uppercase tracking-widest text-accent-strong">Maintenance</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">We'll be right back</h1>
        <p class="mt-4 text-lg text-muted">
            {{ $message ?: config('product.community.name') . ' is getting some upkeep. Thanks for your patience.' }}
        </p>

        @if ($expectedEnd && $expectedEnd->isFuture())
            <p class="mt-6 inline-flex items-center gap-2 rounded-full border border-zinc-800 bg-surface px-4 py-1.5 text-sm text-muted">
                Expected back around
                <time datetime="{{ $expectedEnd->toIso8601String() }}" data-local-time class="font-semibold text-ink">{{ $expectedEnd->format('H:i') }} UTC</time>
            </p>
        @endif

        <div class="mt-8">
            <a href="{{ url('/') }}" class="ec-btn ec-btn-md ec-btn-primary">Try again</a>
        </div>
        <p class="mt-3 text-xs text-muted">This page checks again automatically every minute.</p>
    </div>
@endsection

@push('scripts')
    <script>
        // Show the expected time in the visitor's own timezone.
        document.querySelectorAll('time[data-local-time]').forEach((el) => {
            const d = new Date(el.getAttribute('datetime'));
            if (!isNaN(d)) el.textContent = d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        });
        setTimeout(() => location.reload(), 60000);
    </script>
@endpush
