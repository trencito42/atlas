@php
  $groups = \App\Models\Group::query()
    ->where('show_in_legend', true)
    ->orderBy('legend_order')
    ->orderByDesc('priority')
    ->get();
@endphp
<div class="bg-zinc-900 border border-zinc-800 rounded-xl p-6">
  <h2 class="text-xl font-semibold text-white mb-4">Legend</h2>
  @if($groups->count())
    <div class="flex flex-wrap gap-4">
      @foreach($groups as $g)
        <div class="flex items-center gap-2">
          @if($g->slug)
            <a href="{{ route('groups.show', $g->slug) }}" class="text-sm hover:underline transition-colors">
              {!! $g->styled_name !!}
            </a>
          @else
            <span class="text-sm">
              {!! $g->styled_name !!}
            </span>
          @endif
        </div>
      @endforeach
    </div>
  @else
    <div class="text-sm text-zinc-500">No groups configured for legend</div>
  @endif
</div>

