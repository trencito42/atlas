@props([
    'action',
    'actions' => [],
    'noun' => 'item',
    'confirm' => 'Apply this action to the selected items?',
])
{{--
    Bulk-action bar. Place it inside an element with x-data="acpBulk", give each row
    <input type="checkbox" data-bulk-item value="ID" x-model="selected"> and the header
    <input type="checkbox" @change="toggleAll($event)" :checked="allChecked()">.
--}}
<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}"
      x-show="selected.length > 0" x-cloak x-transition.opacity
      class="sticky bottom-4 z-20 mx-auto mt-4 flex w-fit flex-wrap items-center gap-3 rounded-xl border border-acp-border bg-acp-raised px-4 py-3 shadow-lg shadow-black/40"
      role="region" aria-label="Bulk actions">
    @csrf
    <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
    <span class="text-sm"><strong x-text="selected.length"></strong> <span x-text="selected.length === 1 ? @js($noun) : @js(Str::plural($noun))"></span> selected</span>
    <label for="bulk-action-{{ $attributes->get('id', 'x') }}" class="sr-only">Action</label>
    <select id="bulk-action-{{ $attributes->get('id', 'x') }}" name="action" class="acp-input w-auto py-1.5 text-sm" required>
        <option value="">Choose an action…</option>
        @foreach ($actions as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </select>
    <button class="acp-btn-primary py-1.5">Apply</button>
    <button type="button" class="acp-btn-ghost py-1.5" @click="selected = []">Clear</button>
</form>
