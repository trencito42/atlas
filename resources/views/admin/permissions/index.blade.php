@extends('admin.layouts.app')

@section('title', 'Permissions')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold">Permissions</h1>
        <p class="mt-1 max-w-3xl text-sm text-acp-muted">Every group side by side. Changes apply on the member's next request.</p>
    </div>

    <section class="acp-card mb-6" aria-labelledby="how-heading">
        <div class="acp-card-header"><h2 id="how-heading" class="acp-card-title">How permissions combine</h2></div>
        <div class="acp-card-body grid gap-4 text-sm text-acp-muted md:grid-cols-4">
            <p><strong class="block text-acp-text">1 · Groups</strong>A member has every permission of every group they belong to.</p>
            <p><strong class="block text-acp-text">2 · Personal</strong>Permissions granted on a member's own account are added on top (Members → Edit).</p>
            <p><strong class="block text-acp-text">3 · Wildcards</strong>A permission ending in <code class="text-acp-text">*</code> covers all permissions that start with it, e.g. “See every forum category”.</p>
            <p><strong class="block text-acp-text">4 · Admin role</strong>Opens every Admin CP area. Community features still follow the group permissions. Nothing can take a permission away; remove it from the group instead.</p>
        </div>
    </section>

    <section class="acp-card mb-6" aria-labelledby="check-heading">
        <div class="acp-card-header"><h2 id="check-heading" class="acp-card-title">Why can (or can't) a member…?</h2></div>
        <div class="acp-card-body">
            <form method="GET" action="{{ route('admin.permissions') }}" class="flex flex-wrap items-end gap-3">
                <div class="min-w-64 flex-1">
                    <label for="member" class="acp-label">Member name or e-mail</label>
                    <input id="member" name="member" value="{{ $memberQuery }}" class="acp-input" autocomplete="off" placeholder="exact name or e-mail">
                </div>
                <button class="acp-btn-secondary"><span class="material-icons">manage_search</span>Explain</button>
            </form>

            @if ($memberQuery !== '' && ! $member)
                <p class="acp-alert-warning mt-4" role="status">No member with that exact name or e-mail.</p>
            @elseif ($member)
                @php $granted = array_filter($explained); @endphp
                <div class="mt-5" x-data="{ onlyGranted: true, q: '' }">
                    <div class="mb-3 flex flex-wrap items-center gap-3 text-sm">
                        <span class="font-semibold">{{ $member->name }}</span>
                        @if ($memberIsAdmin)<span class="acp-badge-accent">Admin role · every Admin CP area</span>@endif
                        @forelse ($member->groups as $g)
                            <span class="acp-badge-muted">{{ $g->name }}</span>
                        @empty
                            <span class="acp-badge-warning">In no group</span>
                        @endforelse
                        <span class="text-acp-muted">{{ count($granted) }} of {{ count($explained) }} permissions</span>
                        <label class="ml-auto flex items-center gap-2 text-xs text-acp-muted"><input type="checkbox" x-model="onlyGranted" class="rounded border-acp-border bg-acp-bg text-acp-accent"> Only show what they have</label>
                        <input x-model="q" class="acp-input max-w-56 py-1 text-xs" placeholder="Filter…" aria-label="Filter permissions">
                    </div>
                    <div class="max-h-[28rem] overflow-auto rounded-lg border border-acp-border">
                        <table class="acp-table">
                            <thead class="sticky top-0"><tr><th scope="col">Permission</th><th scope="col">Has it?</th><th scope="col">Because of</th></tr></thead>
                            <tbody>
                            @foreach ($sections as $section)
                                @foreach ($section['permissions'] as $key => $label)
                                    @php $sources = $explained[$key] ?? []; @endphp
                                    <tr x-show="(!onlyGranted || {{ $sources ? 'true' : 'false' }}) && (q === '' || @js(mb_strtolower($label.' '.$key)).includes(q.toLowerCase()))">
                                        <td><span class="font-medium">{{ $label }}</span><div class="acp-help">{{ $section['label'] }} · <code>{{ $key }}</code></div></td>
                                        <td>@if ($sources)<span class="acp-badge-success">Yes</span>@else<span class="acp-badge-muted">No</span>@endif</td>
                                        <td class="text-xs">
                                            @forelse ($sources as $s)
                                                <div>{{ $s['label'] }}@if ($s['via']) <span class="text-acp-muted">via <code>{{ $s['via'] }}</code></span>@endif</div>
                                            @empty
                                                <span class="text-acp-muted">No group or personal permission grants it.</span>
                                            @endforelse
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <form method="POST" action="{{ route('admin.permissions.update') }}" class="acp-card" data-dirty-guard x-data="{ q: '' }"
          data-confirm="Save permission changes for all groups shown?">
        @csrf @method('PUT')
        <div class="acp-card-header flex flex-wrap items-center gap-3">
            <h2 class="acp-card-title">Group permissions</h2>
            <input x-model="q" class="acp-input ml-auto max-w-64 py-1 text-sm" placeholder="Filter permissions…" aria-label="Filter permissions">
            <button class="acp-btn-primary"><span class="material-icons">save</span>Save changes</button>
        </div>
        @error('grants')<div class="acp-alert-danger mx-5 mt-4" role="alert">{{ $message }}</div>@enderror
        @if ($groups->isEmpty())
            <p class="acp-card-body text-sm text-acp-muted">No groups yet. Create one under Groups.</p>
        @else
            @foreach ($groups as $g)
                @if ($editable[$g->id])<input type="hidden" name="groups[]" value="{{ $g->id }}">@endif
            @endforeach
            <div class="max-h-[70vh] overflow-auto">
                <table class="acp-table">
                    <thead class="sticky top-0 z-10">
                        <tr>
                            <th scope="col" class="sticky left-0 z-20 min-w-72 bg-acp-surface">Permission</th>
                            @foreach ($groups as $g)
                                <th scope="col" class="whitespace-nowrap text-center">
                                    <span style="color: {{ $g->color }}">{{ $g->name }}</span>
                                    <div class="acp-help font-normal">{{ $g->users_count }} {{ Str::plural('member', $g->users_count) }}</div>
                                    @unless ($editable[$g->id])<div class="acp-help font-normal">Admins only</div>@endunless
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    @foreach ($sections as $sectionKey => $section)
                        <tbody>
                            <tr><th colspan="{{ $groups->count() + 1 }}" scope="colgroup" class="sticky left-0 bg-acp-bg text-xs uppercase tracking-wide text-acp-muted">{{ $section['label'] }}</th></tr>
                            @foreach ($section['permissions'] as $key => $label)
                                <tr x-show="q === '' || @js(mb_strtolower($label.' '.$key)).includes(q.toLowerCase())">
                                    <th scope="row" class="sticky left-0 bg-acp-surface !text-sm !font-normal !normal-case !tracking-normal">
                                        <span class="text-acp-text">{{ $label }}</span>
                                        <div class="acp-help"><code>{{ $key }}</code></div>
                                    </th>
                                    @foreach ($groups as $g)
                                        @php
                                            $perms = (array) ($g->permissions ?? []);
                                            $direct = in_array($key, $perms, true);
                                            $wild = ! $direct ? collect($perms)->first(fn ($p) => is_string($p) && str_ends_with($p, '*') && $p !== $key && str_starts_with($key, rtrim($p, '*'))) : null;
                                        @endphp
                                        <td class="text-center">
                                            <input type="checkbox" name="grants[{{ $g->id }}][]" value="{{ $key }}" @checked($direct) @disabled(! $editable[$g->id])
                                                   class="h-4 w-4 rounded border-acp-border bg-acp-bg text-acp-accent"
                                                   aria-label="{{ $g->name }}: {{ $label }}">
                                            @if ($wild)<div class="acp-help" title="Granted by {{ $wild }}">via *</div>@endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
        @endif
    </form>
@endsection
