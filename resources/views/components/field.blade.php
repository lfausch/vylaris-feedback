@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'options' => null])
@php $old = old(str_replace(['[', ']'], ['.', ''], $name), $value); @endphp
<label class="field block">
    <span class="label">{{ $label }}</span>
    @if($options !== null)
        <select name="{{ $name }}" {{ $attributes->class('input') }}>
            @foreach($options as $key => $text)<option value="{{ $key }}" @selected((string) $old === (string) $key)>{{ $text }}</option>@endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea name="{{ $name }}" {{ $attributes->merge(['rows' => 4])->class('input') }}>{{ $old }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" @unless(in_array($type, ['password', 'file'])) value="{{ $old }}" @endunless {{ $attributes->class('input') }}>
    @endif
    @if($hint)<span class="hint block">{{ $hint }}</span>@endif
</label>
