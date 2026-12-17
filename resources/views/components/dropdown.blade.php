@props(['label'])
<div class="relative" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
    <button type="button" class="navlink cursor-pointer" @click="open = !open" :aria-expanded="open" aria-label="{{ $label }}">{{ $trigger }}</button>
    <div class="menu" x-show="open" x-cloak x-transition.opacity.duration.120ms>{{ $slot }}</div>
</div>
