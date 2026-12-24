@props(['title' => null])
@php
    $app = \App\Support\Settings::get('app.name');
    $logo = \App\Support\Settings::get('app.logo');
    $user = auth()->user();
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="--accent: {{ \App\Support\Settings::get('app.accent') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-path" content="{{ request()->getBaseUrl() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title ? $title.' · ' : '' }}{{ $app }}</title>
    <script src="{{ asset('theme.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 btn">{{ __('Zum Inhalt springen') }}</a>
<header class="border-b border-line">
    <div class="mx-auto flex max-w-6xl items-center gap-4 px-4 py-3">
        <a href="{{ route('home') }}" class="flex items-center gap-2 font-bold">
            @if($logo)<img src="{{ route('media', $logo) }}" alt="" class="size-7 rounded-lg object-cover">@else<i class="bx bx-poll text-2xl text-accent" aria-hidden="true"></i>@endif
            <span>{{ $app }}</span>
        </a>
        <div class="ml-auto">
            <x-dropdown :label="__('Menü')">
                <x-slot:trigger>
                    @if($user)<x-avatar :user="$user" />@else<i class="bx bx-dots-vertical-rounded text-xl"></i>@endif
                </x-slot:trigger>
                @if($user)
                    <a href="{{ route('admin.dashboard') }}"><i class="bx bx-grid-alt"></i>{{ __('Umfragen') }}</a>
                    <a href="{{ route('account') }}"><i class="bx bx-user"></i>{{ __('Mein Konto') }}</a>
                @else
                    <a href="{{ route('login') }}"><i class="bx bx-log-in"></i>{{ __('Anmelden') }}</a>
                @endif
                <x-preferences />
                @if($user)<form method="post" action="{{ route('logout') }}">@csrf<button><i class="bx bx-log-out"></i>{{ __('Abmelden') }}</button></form>@endif
            </x-dropdown>
        </div>
    </div>
</header>
<main id="main" class="mx-auto max-w-6xl px-4 py-8">
    <x-flash />
    {{ $slot }}
</main>
<footer class="mx-auto flex max-w-6xl flex-wrap justify-center gap-4 px-4 py-8 text-xs muted">
    @if($url = \App\Support\Settings::get('app.imprint_url'))<a class="hover:underline" href="{{ $url }}">{{ __('Impressum') }}</a>@endif
    @if($url = \App\Support\Settings::get('app.privacy_url'))<a class="hover:underline" href="{{ $url }}">{{ __('Datenschutz') }}</a>@endif
    <a class="hover:underline" href="https://github.com/lfausch/vylaris-feedback">{{ __('Quellcode (AGPL-3.0)') }}</a>
    @if(\App\Support\Settings::get('app.show_vylaris_branding') === '1')<a class="hover:underline" href="https://vylaris.ch">Powered by VylarisFeedback</a>@endif
</footer>
<x-ui />
</body>
</html>
