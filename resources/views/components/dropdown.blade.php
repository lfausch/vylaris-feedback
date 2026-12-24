@props(['label'])
<div class="relative" x-data="{ open: false, items() { return [...this.$refs.menu.querySelectorAll('a, button')]; }, focus(n) { const list = this.items(); list[(n + list.length) % list.length]?.focus(); } }"
     @keydown.escape="open = false; $refs.trigger.focus()" @click.outside="open = false">
    <button type="button" x-ref="trigger" class="navlink cursor-pointer" @click="open = !open" @keydown.arrow-down.prevent="open = true; $nextTick(() => focus(0))" :aria-expanded="open" aria-haspopup="menu" aria-label="{{ $label }}">{{ $trigger }}</button>
    <div class="menu" x-ref="menu" role="menu" x-show="open" x-cloak x-transition.opacity.duration.120ms
         @keydown.arrow-down.prevent="focus(items().indexOf($event.target) + 1)" @keydown.arrow-up.prevent="focus(items().indexOf($event.target) - 1)" @keydown.home.prevent="focus(0)" @keydown.end.prevent="focus(-1)">{{ $slot }}</div>
</div>
