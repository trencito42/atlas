@extends('admin.layouts.app')

@section('title', 'Updates')

@php
    $statusBadge = ['completed' => 'acp-badge-success', 'running' => 'acp-badge-accent', 'failed' => 'acp-badge-danger', 'restored' => 'acp-badge-warning'];
@endphp

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Updates</h1>
            <p class="mt-1 text-sm text-acp-muted">Installed version <strong class="text-acp-text">{{ $installed }}</strong>. Releases are signed by the vendor and verified before anything is installed.</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_20rem]">
        <div class="space-y-6">
            <section class="acp-card">
                <div class="acp-card-header"><h2 class="acp-card-title">Available releases</h2></div>
                <div class="acp-card-body">
                    @if (! $configured)
                        <p class="text-sm text-acp-muted">No update feed is configured. Set <code class="text-acp-text">UPDATES_FEED_URL</code> in .env to check for releases.</p>
                    @elseif ($feedError)
                        <div class="acp-alert-danger" role="alert"><span class="material-icons">error</span>{{ $feedError }}</div>
                    @elseif ($releases === [])
                        <p class="flex items-center gap-2 text-sm"><span class="material-icons text-acp-success">check_circle</span>You are up to date.</p>
                    @else
                        <ul class="space-y-4">
                            @foreach ($releases as ['release' => $release, 'decision' => $d])
                                <li class="rounded-lg border border-acp-border p-4">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-lg font-semibold">{{ $release->version }}</span>
                                        <span class="acp-badge-muted">{{ ucfirst($d['type']) }}</span>
                                        @if ($release->security)<span class="acp-badge-danger">Security</span>@endif
                                        <span class="text-xs text-acp-muted">Released {{ $release->releasedAt->toFormattedDateString() }}</span>
                                    </div>
                                    @if ($release->notes)<p class="mt-2 whitespace-pre-line text-sm text-acp-muted">{{ $release->notes }}</p>@endif

                                    @if (! $d['installable'])
                                        <ul class="acp-alert-warning mt-3 list-inside list-disc text-xs">@foreach ($d['reasons'] as $reason)<li>{{ $reason }}</li>@endforeach</ul>
                                    @else
                                        <form method="POST" action="{{ route('admin.updates.apply', $release->version) }}" class="mt-3 space-y-3"
                                              data-confirm="Install {{ $release->version }}? The site goes into maintenance mode for the update. Files are backed up; database changes are not rolled back automatically.">
                                            @csrf
                                            @if ($d['type'] === 'major')
                                                <div>
                                                    <label for="major-{{ $loop->index }}" class="acp-label">Major release: type {{ $release->version }} to confirm you read the upgrade guide</label>
                                                    <input id="major-{{ $loop->index }}" name="confirm_major" class="acp-input max-w-xs" autocomplete="off" required>
                                                </div>
                                            @endif
                                            <label class="flex items-center gap-2 text-xs text-acp-muted">
                                                <input type="checkbox" name="database_backup_confirmed" value="1" class="rounded border-acp-border bg-acp-bg text-acp-accent">
                                                I have my own database backup (required only if this server has no mysqldump)
                                            </label>
                                            <button class="acp-btn-primary"><span class="material-icons">system_update</span>Install {{ $release->version }}</button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>

            <section class="acp-card overflow-hidden">
                <div class="acp-card-header"><h2 class="acp-card-title">History</h2></div>
                @if ($history->isEmpty())
                    <p class="acp-card-body text-sm text-acp-muted">No updates have been installed from this panel yet.</p>
                @else
                    <table class="acp-table">
                        <thead><tr><th scope="col">Update</th><th scope="col">Started</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                        @foreach ($history as $u)
                            <tr>
                                <td><span class="font-medium">{{ $u->from_version }} → {{ $u->to_version }}</span>
                                    <div class="acp-help">{{ ucfirst($u->type) }}{{ $u->security ? ' · security' : '' }}{{ $u->automatic ? ' · automatic' : ' · by '.($u->starter?->name ?? 'CLI') }}</div>
                                    @if ($u->error)<div class="acp-error">{{ $u->error }}</div>@endif
                                </td>
                                <td class="text-xs text-acp-muted">{{ $u->started_at?->diffForHumans() }}</td>
                                <td><span class="{{ $statusBadge[$u->status] ?? 'acp-badge-muted' }}">{{ $u->status }}</span></td>
                                <td class="text-right">
                                    @if (in_array($u->status, ['failed', 'completed'], true) && $u->backup_path)
                                        <form method="POST" action="{{ route('admin.updates.restore', $u) }}" data-confirm="Put back the files from before this update? The database is not changed.">@csrf
                                            <button class="acp-btn-ghost text-xs">Restore files</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </div>

        <aside class="space-y-4">
            <form method="POST" action="{{ route('admin.updates.policy') }}" class="acp-card" data-dirty-guard>
                @csrf @method('PUT')
                <div class="acp-card-header"><h2 class="acp-card-title">Automatic updates</h2></div>
                <fieldset class="acp-card-body space-y-3 text-sm">
                    <legend class="sr-only">Automatic update policy</legend>
                    @foreach (['none' => ['Never', 'Every update needs your approval.'], 'security' => ['Security fixes', 'Install security patch releases automatically.'], 'patch' => ['Security and patch releases', 'Install all patch releases automatically.']] as $value => [$label, $help])
                        <label class="flex gap-2.5">
                            <input type="radio" name="mode" value="{{ $value }}" @checked($mode === $value) class="mt-0.5 border-acp-border bg-acp-bg text-acp-accent">
                            <span><span class="font-medium">{{ $label }}</span><span class="acp-help block">{{ $help }}</span></span>
                        </label>
                    @endforeach
                    <p class="acp-help">Minor and major releases are never installed automatically. Automatic updates run from the scheduler, daily.</p>
                    <button class="acp-btn-secondary w-full justify-center">Save</button>
                </fieldset>
            </form>
            <div class="acp-card acp-card-body text-xs text-acp-muted space-y-2">
                <p><strong class="text-acp-text">What happens during an update:</strong> signature and checksum check → files and database backed up → maintenance mode → files replaced → migrations → health check → site back online.</p>
                <p>If something fails before files change, nothing changes. If the health check fails, the site stays in maintenance mode and you can restore the previous files here. Database changes are never rolled back automatically.</p>
                <p>For large updates the command line avoids web time limits: <code class="text-acp-text">php artisan platform:update</code>.</p>
            </div>
        </aside>
    </div>
@endsection
