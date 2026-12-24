@props(['title', 'crumbs' => null])
@php
    $user = auth()->user();
    $system = $user->is_superadmin ? [
        ['admin.system.users', 'bx-group', __('Benutzer')], ['admin.system.settings', 'bx-slider', __('Konfiguration')], ['admin.integrations', 'bx-plug', __('API & Webhooks')],
        ['admin.system.audit', 'bx-list-check', __('Protokoll')], ['admin.system.status', 'bx-pulse', __('Systemstatus')], ['admin.system.updates', 'bx-cloud-download', __('Updates')],
    ] : [];
    $palette = collect([['label' => __('Alle Umfragen'), 'url' => route('admin.dashboard'), 'icon' => 'bx-poll', 'group' => __('Seite')], ['label' => __('Neue Umfrage'), 'url' => route('admin.dashboard').'#neu', 'icon' => 'bx-plus', 'group' => __('Aktion')], ['label' => __('Mein Konto'), 'url' => route('account'), 'icon' => 'bx-user', 'group' => __('Seite')]])
        ->concat(collect($system)->map(fn ($s) => ['label' => $s[2], 'url' => route($s[0]), 'icon' => $s[1], 'group' => __('Verwaltung')]))
        ->concat(\App\Models\Survey::orderByDesc('updated_at')->limit(200)->get(['id', 'title'])->flatMap(fn ($s) => [
            ['label' => $s->title, 'url' => route('admin.surveys.edit', $s->id), 'icon' => 'bx-edit', 'group' => __('Formular')],
            ['label' => $s->title.' – '.__('Auswertung'), 'url' => route('admin.surveys.results', $s->id), 'icon' => 'bx-bar-chart-alt-2', 'group' => __('Auswertung')],
        ]))->values();
    $trail = $crumbs ?? (request()->routeIs('admin.system.*', 'admin.integrations') ? [[__('Verwaltung'), null], [$title, null]] : null);
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="--accent: {{ \App\Support\Settings::get('app.accent') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-path" content="{{ request()->getBaseUrl() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · {{ \App\Support\Settings::get('app.name') }}</title>
    <script src="{{ asset('theme.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans lg:flex" x-data="{ nav: false }">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-2 btn">{{ __('Zum Inhalt springen') }}</a>
<div class="sticky top-0 z-30 flex items-center justify-between border-b border-line bg-bg p-3 lg:hidden" style="padding-top: max(0.75rem, env(safe-area-inset-top))">
    <span class="font-bold">{{ \App\Support\Settings::get('app.name') }}</span>
    <span class="flex gap-2">
        <button type="button" class="btn btn-sm" data-palette aria-label="{{ __('Suchen') }}"><i class="bx bx-search text-xl" aria-hidden="true"></i></button>
        <button type="button" class="btn btn-sm" @click="nav = !nav" @keydown.escape="nav = false" :aria-expanded="nav" aria-controls="sidebar" aria-label="{{ __('Menü') }}"><i class="bx bx-menu text-xl" aria-hidden="true"></i></button>
    </span>
</div>
<aside id="sidebar" aria-label="{{ __('Hauptnavigation') }}" class="hidden w-full shrink-0 flex-col gap-1 border-r border-line bg-surface p-3 lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-64 lg:overflow-y-auto" :class="nav && '!flex'">
    <a href="{{ route('home') }}" class="mb-2 flex items-center gap-2 px-3 py-2 font-bold"><i class="bx bx-message-square-dots text-2xl text-accent"></i>{{ \App\Support\Settings::get('app.name') }}</a>
    <button type="button" class="navlink w-full cursor-pointer" data-palette><i class="bx bx-search text-lg" aria-hidden="true"></i><span class="flex-1 text-left">{{ __('Suchen') }}</span><span class="kbd">Strg K</span></button>
    <a class="navlink" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard', 'admin.surveys.*')) aria-current="page" @endif><i class="bx bx-poll text-lg"></i>{{ __('Umfragen') }}</a>
    @if($system)
        <details class="mt-1" @if(request()->routeIs('admin.system.*', 'admin.integrations')) open @endif>
            <summary class="navlink cursor-pointer list-none"><i class="bx bx-cog text-lg"></i><span class="flex-1">{{ __('Verwaltung') }}</span><i class="bx bx-chevron-down"></i></summary>
            <div class="mt-1 flex flex-col gap-1 pl-3">
                @foreach($system as [$route, $icon, $label])
                    <a class="navlink" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif><i class="bx {{ $icon }} text-lg"></i>{{ $label }}</a>
                @endforeach
            </div>
        </details>
    @endif
    <div class="mt-auto border-t border-line pt-2">
        <a class="navlink" href="{{ route('account') }}"><x-avatar :user="$user" size="size-5" />{{ $user->name }}</a>
        <x-preferences />
        <form method="post" action="{{ route('logout') }}">@csrf<button class="navlink w-full cursor-pointer"><i class="bx bx-log-out"></i>{{ __('Abmelden') }}</button></form>
        <p class="hint px-3">{{ __('Version') }} {{ \App\Services\Updater::current() }}</p>
        @if(\App\Support\Settings::get('app.show_vylaris_branding') === '1')<a class="hint block px-3" href="https://vylaris.ch">Powered by VylarisFeedback</a>@endif
    </div>
</aside>
<main id="main" class="min-w-0 flex-1 p-4 sm:p-8">
    <div class="mx-auto max-w-5xl">
        @if($trail)
            <nav class="crumbs" aria-label="{{ __('Brotkrumen') }}">
                <a href="{{ route('admin.dashboard') }}">{{ __('Umfragen') }}</a>
                @foreach($trail as [$label, $url])
                    <i class="bx bx-chevron-right" aria-hidden="true"></i>
                    @if($url)<a href="{{ $url }}">{{ $label }}</a>@else<span @if($loop->last) aria-current="page" @endif class="{{ $loop->last ? 'text-text' : '' }} max-w-60 truncate">{{ $label }}</span>@endif
                @endforeach
            </nav>
        @endif
        <h1 class="h1 mb-6">{{ $title }}</h1>
        <x-flash />
        {{ $slot }}
    </div>
</main>
<script type="application/json" id="palette-data">@json($palette, JSON_HEX_TAG | JSON_HEX_AMP)</script>
<x-ui />
</body>
</html>
