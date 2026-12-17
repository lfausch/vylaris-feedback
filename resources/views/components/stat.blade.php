@props(['label', 'value', 'icon'])
<div class="card p-4"><div class="flex items-center gap-2 text-xs muted"><i class="bx {{ $icon }} text-lg text-accent"></i>{{ $label }}</div><div class="mt-1 text-2xl font-bold">{{ $value }}</div></div>
