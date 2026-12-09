@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'bg-green-500/20 border border-green-500/30 text-green-400 px-4 py-3 rounded-lg font-medium text-sm']) }}>
        <i class="material-icons !text-base mr-2">check_circle</i>{{ $status }}
    </div>
@endif
