@props(['name', 'label', 'items', 'selected'])
<fieldset class="field" x-data="{ q: '' }">
    <legend class="label">{{ $label }}</legend>
    <input type="search" class="input mb-2" x-model="q" placeholder="{{ __('Liste filtern') }}" aria-label="{{ __('Liste filtern') }}">
    <div class="max-h-44 overflow-y-auto rounded-xl border border-line p-2">
        @forelse($items as $item)
            <label class="check py-0.5" x-show="$el.textContent.toLowerCase().includes(q.toLowerCase())"><input type="checkbox" name="{{ $name }}[]" value="{{ $item->id }}" @checked(in_array($item->id, (array) old($name, $selected)))>{{ $item->title }}</label>
        @empty
            <p class="hint">{{ __('Keine Einträge.') }}</p>
        @endforelse
    </div>
</fieldset>
