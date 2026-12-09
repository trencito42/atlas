@extends('admin.layouts.app')

@section('title', 'License')

@php
    $licence = $status['licence'];
    $row = fn (bool $ok) => $ok ? 'acp-badge-success' : 'acp-badge-muted';
@endphp

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold">License</h1>
        <p class="mt-1 max-w-3xl text-sm text-acp-muted">
            Your licence is verified on this server, offline. It never switches your community off:
            when an entitlement ends, everything you have keeps working. You stop receiving new releases
            or support until you renew.
        </p>
    </div>

    @if (! $status['enforced'])
        <div class="acp-alert-warning mb-6"><span class="material-icons">info</span>Licence checks are turned off in this environment (LICENSING_ENFORCE=false). Licensed modules can be enabled without a licence.</div>
    @endif

    @if ($status['state'] === 'invalid')
        <div class="acp-alert-danger mb-6" role="alert"><span class="material-icons">error</span><div><strong>The stored licence is not valid.</strong> {{ $status['error'] }}</div></div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            <section class="acp-card">
                <div class="acp-card-header"><h2 class="acp-card-title">Entitlements</h2>
                    @if ($licence)<span class="acp-badge-success">Licensed</span>@else<span class="acp-badge-muted">Free core</span>@endif
                </div>
                <div class="acp-card-body">
                    @if ($licence)
                        <dl class="grid gap-4 text-sm sm:grid-cols-2">
                            <div><dt class="text-acp-muted">Licensee</dt><dd class="font-medium">{{ $licence->licensee }}</dd></div>
                            <div><dt class="text-acp-muted">Licence</dt><dd class="font-mono text-xs">{{ $licence->id }} · {{ ucfirst($licence->edition) }}</dd></div>
                            <div><dt class="text-acp-muted">Use</dt><dd><span class="acp-badge-success">Perpetual</span> <span class="acp-help">Run every version you received, forever.</span></dd></div>
                            <div><dt class="text-acp-muted">Updates</dt><dd><span class="{{ $row($status['updates']) }}">{{ $status['updates'] ? 'Active' : 'Ended' }}</span> until {{ $licence->updatesUntil->toFormattedDateString() }}</dd></div>
                            <div><dt class="text-acp-muted">Security fixes</dt><dd><span class="{{ $row($status['security']) }}">{{ $status['security'] ? 'Active' : 'Ended' }}</span> until {{ $licence->securityUntil->toFormattedDateString() }}</dd></div>
                            <div><dt class="text-acp-muted">Support</dt><dd><span class="{{ $row($status['support']) }}">{{ $status['support'] ? 'Active' : 'Ended' }}</span> until {{ $licence->supportUntil->toFormattedDateString() }}</dd></div>
                            <div class="sm:col-span-2"><dt class="text-acp-muted">Licensed modules</dt>
                                <dd>{{ in_array('*', $licence->modules, true) ? 'All modules' : (implode(', ', $licence->modules) ?: 'None') }}</dd></div>
                            @if ($licence->domains)
                                <div class="sm:col-span-2"><dt class="text-acp-muted">Domains</dt>
                                    <dd>{{ implode(', ', $licence->domains) }}
                                        @unless ($status['domain_ok'])<span class="acp-badge-warning ml-2">{{ $status['host'] }} is not listed</span>@endunless
                                    </dd></div>
                            @endif
                        </dl>
                    @else
                        <p class="text-sm text-acp-muted">No licence installed. The free core (forums, members, messages, notifications, themes) is fully usable. Licensed modules need a licence before they can be enabled.</p>
                    @endif
                </div>
            </section>

            <section class="acp-card">
                <div class="acp-card-header"><h2 class="acp-card-title">{{ $licence ? 'Replace licence' : 'Add licence' }}</h2></div>
                <form method="POST" action="{{ route('admin.license.update') }}" enctype="multipart/form-data" class="acp-card-body space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="licence" class="acp-label">Licence file contents</label>
                        <textarea id="licence" name="licence" rows="5" class="acp-input font-mono text-xs" placeholder='{"key_id": "…", "payload": "…", "signature": "…"}' spellcheck="false">{{ old('licence') }}</textarea>
                        @error('licence')<p class="acp-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="licence_file" class="acp-label">…or upload the licence file</label>
                        <input id="licence_file" type="file" name="licence_file" accept=".json,.lic,.txt" class="block w-full text-xs text-acp-muted file:mr-3 file:rounded-md file:border-0 file:bg-acp-raised file:px-3 file:py-1.5 file:text-acp-text">
                    </div>
                    <div class="flex justify-end"><button class="acp-btn-primary"><span class="material-icons">verified</span>Verify and save</button></div>
                </form>
            </section>
        </div>

        <aside class="space-y-4">
            <div class="acp-card">
                <div class="acp-card-header"><h2 class="acp-card-title">Modules</h2></div>
                <ul class="acp-card-body space-y-2 text-sm">
                    @forelse ($modules as $m)
                        @php $licensed = in_array($m['manifest']->edition, \App\Platform\Licensing\LicensedEntitlements::FREE_EDITIONS, true) || ($licence && $licence->coversModule($m['manifest']->id)); @endphp
                        <li class="flex justify-between gap-2"><span>{{ $m['manifest']->name }}</span>
                            <span class="{{ $licensed ? 'acp-badge-success' : 'acp-badge-muted' }}">{{ $m['manifest']->edition === 'pro' ? ($licensed ? 'Licensed' : 'Needs licence') : 'Free' }}</span></li>
                    @empty
                        <li class="text-acp-muted">No modules installed.</li>
                    @endforelse
                </ul>
            </div>
            @if ($licence)
                <form method="POST" action="{{ route('admin.license.destroy') }}" data-confirm="Remove the licence from this installation? Enabled modules keep running.">
                    @csrf @method('DELETE')
                    <button class="acp-btn-ghost w-full justify-center text-acp-danger"><span class="material-icons">delete</span>Remove licence</button>
                </form>
            @endif
            <p class="acp-help">See the release policy for what each entitlement covers.</p>
        </aside>
    </div>
@endsection
