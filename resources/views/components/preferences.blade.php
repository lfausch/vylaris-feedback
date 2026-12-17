<div class="border-t border-line px-3 py-2" x-data="theme">
    <div class="hint mb-1">{{ __('Darstellung') }}</div>
    <div class="flex gap-1">
        @foreach([['light', 'bx-sun', __('Hell')], ['dark', 'bx-moon', __('Dunkel')], ['system', 'bx-desktop', __('System')]] as [$mode, $icon, $text])
            <button type="button" class="!w-auto !px-2" :class="mode === '{{ $mode }}' && 'bg-raised text-accent'" @click="set('{{ $mode }}')" title="{{ $text }}" aria-label="{{ $text }}"><i class="bx {{ $icon }}"></i></button>
        @endforeach
    </div>
    <div class="hint mt-2 mb-1">{{ __('Sprache') }}</div>
    <div class="flex gap-1">
        @foreach(\App\Http\Middleware\Prepare::LOCALES as $code => $name)
            <a class="rounded-lg px-2 py-1 text-xs uppercase hover:bg-raised {{ app()->getLocale() === $code ? 'bg-raised text-accent' : '' }}" href="{{ route('locale', $code) }}" title="{{ $name }}">{{ $code }}</a>
        @endforeach
    </div>
</div>
