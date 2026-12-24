@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'options' => null])
@php
    $dotted = str_replace(['[', ']'], ['.', ''], $name);
    $old = old($dotted, $value);
    $error = $errors->first(rtrim($dotted, '.'));
    $id = 'f-'.\Illuminate\Support\Str::slug(str_replace('.', '-', $dotted)).'-'.substr(md5($label), 0, 4);
    $described = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
    $common = ['id' => $id, 'aria-invalid' => $error ? 'true' : null, 'aria-describedby' => $described ?: null];
@endphp
<div class="field">
    <label for="{{ $id }}" class="label">{{ $label }}</label>
    @if($options !== null)
        <select name="{{ $name }}" {{ $attributes->merge($common)->class('input') }}>
            @foreach($options as $key => $text)<option value="{{ $key }}" @selected((string) $old === (string) $key)>{{ $text }}</option>@endforeach
        </select>
    @elseif($type === 'textarea')
        <textarea name="{{ $name }}" {{ $attributes->merge($common + ['rows' => 4])->class('input') }}>{{ $old }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" @unless(in_array($type, ['password', 'file'])) value="{{ $old }}" @endunless {{ $attributes->merge($common)->class('input') }}>
    @endif
    @if($hint)<span id="{{ $id }}-hint" class="hint block">{{ $hint }}</span>@endif
    @if($error)<p id="{{ $id }}-error" class="field-error"><i class="bx bx-error-circle mt-px text-sm" aria-hidden="true"></i>{{ $error }}</p>@endif
</div>
