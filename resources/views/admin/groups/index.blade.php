@extends('admin.layouts.app')

@section('title', 'Groups')

@php
    $defaultGroups = ['Administrator', 'Moderator', 'Premium', 'Member', 'Banned'];
    $sortLink = fn (string $field) => request()->fullUrlWithQuery(['sort' => $field, 'order' => request('sort') === $field && request('order') === 'asc' ? 'desc' : 'asc']);
    $sortIcon = fn (string $field) => request('sort') === $field ? (request('order') === 'asc' ? 'arrow_upward' : 'arrow_downward') : 'unfold_more';
@endphp

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Groups</h1>
            <p class="mt-1 text-sm text-acp-muted">A member's permissions come from their groups. Compare and change them side by side under <a href="{{ route('admin.permissions') }}" class="text-acp-accent hover:underline">Permissions</a>.</p>
        </div>
        <a href="{{ route('admin.groups.create') }}" class="acp-btn-primary"><span class="material-icons">add</span>New group</a>
    </div>

    @if ($errors->any())
        <div class="acp-alert-danger mb-4" role="alert"><span class="material-icons">error</span>{{ $errors->first() }}</div>
    @endif

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3" role="search">
        <div class="min-w-56 flex-1">
            <label for="search" class="acp-label">Search</label>
            <input id="search" name="search" value="{{ request('search') }}" class="acp-input" placeholder="Group name…">
        </div>
        <div>
            <label for="legend" class="acp-label">Legend</label>
            <select id="legend" name="legend" class="acp-input">
                <option value="">Any</option>
                <option value="shown" @selected(request('legend') === 'shown')>Shown in legend</option>
                <option value="hidden" @selected(request('legend') === 'hidden')>Hidden</option>
            </select>
        </div>
        <div>
            <label for="kind" class="acp-label">Type</label>
            <select id="kind" name="kind" class="acp-input">
                <option value="">Any</option>
                <option value="supporter" @selected(request('kind') === 'supporter')>Supporter groups</option>
                <option value="staff" @selected(request('kind') === 'staff')>Can enter the Admin CP</option>
            </select>
        </div>
        <button class="acp-btn-secondary"><span class="material-icons">filter_list</span>Filter</button>
        @if (request()->anyFilled(['search', 'legend', 'kind']))
            <a href="{{ route('admin.groups.index') }}" class="acp-btn-ghost">Clear</a>
        @endif
    </form>

    <div x-data="acpBulk">
        <div class="acp-card overflow-x-auto">
            <table class="acp-table">
                <thead>
                    <tr>
                        <th class="w-10"><input type="checkbox" @change="toggleAll($event)" :checked="allChecked()" class="rounded border-acp-border bg-acp-bg text-acp-accent" aria-label="Select all groups on this page"></th>
                        <th scope="col"><a href="{{ $sortLink('name') }}" class="inline-flex items-center gap-1">Name <span class="material-icons text-sm">{{ $sortIcon('name') }}</span></a></th>
                        <th scope="col"><a href="{{ $sortLink('priority') }}" class="inline-flex items-center gap-1">Priority <span class="material-icons text-sm">{{ $sortIcon('priority') }}</span></a></th>
                        <th scope="col"><a href="{{ $sortLink('users_count') }}" class="inline-flex items-center gap-1">Members <span class="material-icons text-sm">{{ $sortIcon('users_count') }}</span></a></th>
                        <th scope="col">Permissions</th>
                        <th scope="col">Legend</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groups as $g)
                        @php $locked = $g->name === 'Administrator' && ! auth()->user()->hasRole('Admin'); @endphp
                        <tr>
                            <td><input type="checkbox" data-bulk-item value="{{ $g->id }}" x-model="selected" @disabled($locked) class="rounded border-acp-border bg-acp-bg text-acp-accent" aria-label="Select {{ $g->name }}"></td>
                            <td>
                                <span class="inline-flex items-center gap-2 font-medium"><span class="inline-block h-3 w-3 rounded-full" style="background: {{ $g->color }}"></span>{{ $g->name }}</span>
                                @if ($g->description)<div class="acp-help max-w-md truncate">{{ $g->description }}</div>@endif
                            </td>
                            <td>{{ $g->priority }}</td>
                            <td>{{ number_format($g->users_count) }}</td>
                            <td class="text-xs text-acp-muted">{{ count((array) $g->permissions) }}</td>
                            <td>@if ($g->show_in_legend)<span class="acp-badge-success">Shown</span>@else<span class="acp-badge-muted">Hidden</span>@endif</td>
                            <td class="whitespace-nowrap text-right">
                                @unless ($locked)
                                    <a class="acp-btn-ghost text-xs" href="{{ route('admin.groups.edit', $g) }}">Edit</a>
                                    @unless (in_array($g->name, $defaultGroups, true))
                                        <form action="{{ route('admin.groups.destroy', $g) }}" method="POST" class="inline" data-confirm="Delete the group {{ $g->name }}? Its members stay; they only leave this group.">
                                            @csrf @method('DELETE')
                                            <button class="acp-btn-ghost text-xs text-acp-danger">Delete</button>
                                        </form>
                                    @endunless
                                @else
                                    <span class="acp-help">Admins only</span>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-sm text-acp-muted">
                            <span class="material-icons block text-3xl">group_off</span>
                            {{ request()->anyFilled(['search', 'legend', 'kind']) ? 'No groups match these filters.' : 'No groups yet.' }}
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-acp.bulk-bar id="groups" :action="route('admin.groups.bulk')" noun="group"
                        :actions="['legend_show' => 'Show in member legend', 'legend_hide' => 'Hide from member legend']" />
    </div>

    <div class="mt-4">{{ $groups->links() }}</div>
@endsection
