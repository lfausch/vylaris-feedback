@props(['color' => null])
<span {{ $attributes->class('badge') }}>@if($color)<span class="dot" style="background: {{ $color }}"></span>@endif{{ $slot }}</span>
