<div class="flex flex-wrap gap-2 mb-6 text-sm">
    @foreach ([
        'admin.attachments.index' => 'Attachments',
        'admin.attachments.permissions' => 'Group permissions',
        'admin.attachments.storage' => 'Storage',
    ] as $route => $label)
        <a href="{{ route($route) }}"
           class="px-3 py-1.5 rounded-lg border {{ request()->routeIs($route) ? 'border-orange-500 text-orange-400 bg-orange-500/10' : 'border-zinc-800 text-zinc-300 hover:border-zinc-600' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

@if (session('success'))
    <div class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
@endif
