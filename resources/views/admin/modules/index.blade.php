@extends('admin.layouts.app')

@section('title', 'Modules - Admin Panel - ' . config('product.community.name'))

@php
    use App\Platform\Modules\ModuleState;
    $badge = [
        'enabled' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
        'disabled' => 'bg-zinc-700/40 text-zinc-300 border-zinc-600',
        'installed' => 'bg-sky-500/15 text-sky-300 border-sky-500/30',
        'discovered' => 'bg-zinc-800 text-zinc-400 border-zinc-700',
        'uninstalled' => 'bg-zinc-800 text-zinc-500 border-zinc-700',
        'failed' => 'bg-red-500/15 text-red-300 border-red-500/30',
    ];
@endphp

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <h1 class="text-2xl font-bold text-white">Modules</h1>
    <p class="text-zinc-400 text-sm mt-1 mb-6">
        Optional features of {{ config('product.platform.name') }}. Disabling a module hides it immediately and keeps all of its data;
        enabling it again brings everything back.
    </p>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('success') }}</div>
    @endif
    @error('module')
        <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">{{ $message }}</div>
    @enderror
    @foreach ($manifestErrors as $error)
        <div class="mb-2 rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-2 text-xs text-amber-200">{{ $error }}</div>
    @endforeach

    <div class="space-y-3">
        @forelse ($modules as $row)
            @php
                $m = $row['manifest'];
                $state = $row['state'];
                $dependents = $manager->dependents($m->id, [ModuleState::Enabled]);
            @endphp
            <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-4 flex flex-col md:flex-row md:items-start gap-4">
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-semibold text-white">{{ $m->name }}</h2>
                        <span class="text-xs text-zinc-500 font-mono">{{ $m->id }} · v{{ $m->version }}</span>
                        <span class="text-[11px] uppercase tracking-wide px-2 py-0.5 rounded border {{ $badge[$state->value] ?? $badge['discovered'] }}">{{ $state->value }}</span>
                        @if ($m->edition === 'pro')
                            <span class="text-[11px] uppercase tracking-wide px-2 py-0.5 rounded border border-orange-500/30 text-orange-300">Pro</span>
                        @endif
                    </div>
                    <p class="text-sm text-zinc-400 mt-1">{{ $m->description }}</p>
                    @if ($m->dependencies)
                        <p class="text-xs text-zinc-500 mt-2">Requires: {{ collect($m->dependencies)->map(fn ($c, $id) => "$id $c")->implode(', ') }}</p>
                    @endif
                    @if ($dependents)
                        <p class="text-xs text-zinc-500 mt-1">Needed by: {{ implode(', ', $dependents) }}</p>
                    @endif
                    @if ($state === ModuleState::Failed && $row['record']?->last_error)
                        <p class="text-xs text-red-300 mt-2 font-mono break-all">{{ \Illuminate\Support\Str::limit($row['record']->last_error, 400) }}</p>
                    @endif
                </div>

                <div class="flex gap-2 shrink-0">
                    @if ($state === ModuleState::Enabled)
                        <form method="POST" action="{{ route('admin.modules.update', $m->id) }}">
                            @csrf
                            <input type="hidden" name="action" value="disable">
                            <button class="px-3 py-1.5 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm" @disabled($dependents)>Disable</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.modules.update', $m->id) }}">
                            @csrf
                            <input type="hidden" name="action" value="enable">
                            <button class="px-3 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-500 text-white text-sm">
                                {{ in_array($state, [ModuleState::Discovered, ModuleState::Uninstalled, ModuleState::Failed], true) ? 'Install & enable' : 'Enable' }}
                            </button>
                        </form>
                        @if (in_array($state, [ModuleState::Installed, ModuleState::Disabled], true))
                            <form method="POST" action="{{ route('admin.modules.update', $m->id) }}"
                                  onsubmit="return confirm('Uninstall {{ $m->name }}? Its data is kept and comes back if you install it again.')">
                                @csrf
                                <input type="hidden" name="action" value="uninstall">
                                <button class="px-3 py-1.5 rounded-lg border border-zinc-700 hover:border-zinc-500 text-zinc-300 text-sm">Uninstall</button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-6 text-center text-zinc-500 text-sm">
                No modules found in <span class="font-mono">{{ config('platform.modules_path') }}</span>.
            </div>
        @endforelse
    </div>

    <p class="text-xs text-zinc-500 mt-6">
        Permanently deleting a module's data is only available from the command line
        (<span class="font-mono">php artisan module uninstall &lt;id&gt; --purge</span>), after a backup.
    </p>
</div>
@endsection
