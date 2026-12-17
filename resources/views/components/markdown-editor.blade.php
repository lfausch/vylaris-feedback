@props(['name' => 'body', 'value' => '', 'rows' => 5, 'label' => null])
<div class="field" x-data="editor">
    @if($label)<span class="label">{{ $label }}</span>@endif
    <div class="mb-1 flex gap-1">
        @foreach([['bx-bold', __('Fett'), '**', '**'], ['bx-italic', __('Kursiv'), '_', '_'], ['bx-code-alt', __('Code'), '`', '`'], ['bx-list-ul', __('Liste'), '- ', ''], ['bx-link', __('Link'), '[', '](https://)']] as [$icon, $title, $a, $b])
            <button type="button" class="btn btn-sm" @click="wrap(@js($a), @js($b))" title="{{ $title }}" aria-label="{{ $title }}"><i class="bx {{ $icon }}"></i></button>
        @endforeach
    </div>
    <textarea x-ref="text" name="{{ $name }}" rows="{{ $rows }}" {{ $attributes->class('input') }} aria-label="{{ $label ?? __('Text') }}">{{ old($name, $value) }}</textarea>
    <span class="hint block">{{ __('Markdown wird unterstützt.') }}</span>
</div>
