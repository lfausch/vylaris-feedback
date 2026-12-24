@props(['icon' => 'bx-inbox', 'title' => null])
<div {{ $attributes->class('empty') }}><i class="bx {{ $icon }}" aria-hidden="true"></i>@if($title)<p class="h2 text-text">{{ $title }}</p>@endif<div class="max-w-md text-sm">{{ $slot }}</div>@isset($action)<div class="mt-2 flex flex-wrap justify-center gap-2">{{ $action }}</div>@endisset</div>
