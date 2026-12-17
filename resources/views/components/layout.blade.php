@props(['title' => null, 'project' => null])
@php
    $app = \App\Support\Settings::get('app.name');
    $accent = $project?->accent ?? \App\Support\Settings::get('app.accent');
    $logo = $project?->logo_path ?? \App\Support\Settings::get('app.logo');
    $user = auth()->user();
    $branding = \App\Support\Settings::get('app.show_vylaris_branding') === '1' && ($project?->setting('show_vylaris_branding') ?? true);
    $unread = $user ? $user->unreadNotifications()->count() : 0;
    $canManage = $user && ($user->is_superadmin || \App\Support\Access::manageableProjects($user)->exists() || $user->organizationMemberships()->where('role', 'admin')->exists());
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="--accent: {{ $accent }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-path" content="{{ request()->getBaseUrl() }}">
    @if(session('clear_draft'))<meta name="clear-draft" content="{{ session('clear_draft') }}">@endif
    <title>{{ $title ? $title.' · ' : '' }}{{ $project?->name ?? $app }}</title>
    @if($project)<link rel="alternate" type="application/rss+xml" title="{{ $project->name }} Changelog" href="{{ route('portal.rss', $project) }}">@endif
    <script src="{{ asset('theme.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 btn">{{ __('Zum Inhalt springen') }}</a>
<header class="sticky top-0 z-20 border-b border-line bg-bg/85 backdrop-blur">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-4 gap-y-2 px-4 py-3">
        <a href="{{ $project ? route('portal.board', $project) : route('home') }}" class="flex items-center gap-2 font-bold">
            @if($logo)<img src="{{ route('media', $logo) }}" alt="" class="size-7 rounded-lg object-cover">@else<i class="bx bx-message-square-dots text-2xl text-accent" aria-hidden="true"></i>@endif
            <span>{{ $project?->name ?? $app }}</span>
        </a>
        @if($project)
            <nav class="order-last flex w-full gap-1 overflow-x-auto sm:order-none sm:w-auto" aria-label="{{ __('Projekt') }}">
                <a class="navlink" href="{{ route('portal.board', $project) }}" @if(request()->routeIs('portal.board', 'portal.feedback.*')) aria-current="page" @endif><i class="bx bx-bulb"></i>{{ __('Feedback') }}</a>
                <a class="navlink" href="{{ route('portal.roadmap', $project) }}" @if(request()->routeIs('portal.roadmap')) aria-current="page" @endif><i class="bx bx-map-alt"></i>{{ __('Roadmap') }}</a>
                <a class="navlink" href="{{ route('portal.changelog', $project) }}" @if(request()->routeIs('portal.changelog*')) aria-current="page" @endif><i class="bx bx-news"></i>{{ __('Changelog') }}</a>
            </nav>
        @endif
        <div class="ml-auto flex items-center gap-1">
            <a class="navlink" data-search title="{{ __('Suche') }} (/)" href="{{ route('search', $project ? ['project' => $project->slug] : []) }}" aria-label="{{ __('Suche') }}"><i class="bx bx-search text-lg"></i></a>
            @if($user)
                <a class="navlink relative" href="{{ route('notifications') }}" aria-label="{{ __('Benachrichtigungen') }}"><i class="bx bx-bell text-lg"></i>@if($unread)<span class="absolute top-0 right-0 rounded-full bg-accent px-1.5 text-[10px] font-bold text-white">{{ $unread > 99 ? '99+' : $unread }}</span>@endif</a>
            @endif
            <x-dropdown :label="__('Menü')">
                <x-slot:trigger>
                    @if($user)<x-avatar :user="$user" />@else<i class="bx bx-dots-vertical-rounded text-xl"></i>@endif
                </x-slot:trigger>
                @if($user)
                    <a href="{{ route('account') }}"><i class="bx bx-user"></i>{{ __('Mein Konto') }}</a>
                    @if($canManage)<a href="{{ $project && \App\Support\Access::manages($user, $project) ? route('admin.project', $project) : route('admin.dashboard') }}"><i class="bx bx-cog"></i>{{ __('Verwaltung') }}</a>@endif
                @else
                    <a href="{{ route('login') }}"><i class="bx bx-log-in"></i>{{ __('Anmelden') }}</a>
                @endif
                <a href="{{ route('home') }}"><i class="bx bx-grid-alt"></i>{{ __('Alle Projekte') }}</a>
                <x-preferences />
                @if($user)<form method="post" action="{{ route('logout') }}" data-logout>@csrf<button><i class="bx bx-log-out"></i>{{ __('Abmelden') }}</button></form>@endif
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
    @if($branding)<a class="hover:underline" href="https://vylaris.ch">Powered by VylarisFeedback</a>@endif
</footer>
</body>
</html>
