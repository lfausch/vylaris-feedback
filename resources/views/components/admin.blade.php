@props(['title', 'project' => null])
@php
    $user = auth()->user();
    $can = fn (string $p) => $project && \App\Support\Access::can($user, $project, $p);
    $system = $user->is_superadmin ? [['admin.system.users', 'bx-user', __('Benutzer')], ['admin.system.settings', 'bx-slider', __('Konfiguration')], ['admin.system.audit', 'bx-list-check', __('Audit-Log')], ['admin.system.status', 'bx-pulse', __('Systemstatus')], ['admin.system.updates', 'bx-cloud-download', __('Updates')]] : [];
    $switch = \App\Support\Access::manageableProjects($user)->orderBy('name')->get();
    // Ohne geöffnetes Projekt gelten die Verwaltungslinks für das einzige Projekt.
    $manage = $project ?? ($switch->count() === 1 ? $switch->first() : null);
    $links = $manage ? array_filter([
        ['admin.members', 'bx-group', __('Mitglieder & Rechte'), \App\Support\Access::can($user, $manage, 'members.manage')],
        ['admin.integrations', 'bx-plug', __('API & Webhooks'), \App\Support\Access::can($user, $manage, 'integrations.manage')],
        ['admin.settings', 'bx-cog', __('Aussehen & Sprache'), \App\Support\Access::can($user, $manage, 'project.settings')],
        ['admin.audit', 'bx-history', __('Protokoll'), \App\Support\Access::can($user, $manage, 'project.settings')],
    ], fn ($l) => $l[3]) : [];
    $inSettings = request()->routeIs('admin.system.*', 'admin.organization*', 'admin.members', 'admin.integrations', 'admin.settings', 'admin.audit');
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="--accent: {{ $project?->accent ?? \App\Support\Settings::get('app.accent') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-path" content="{{ request()->getBaseUrl() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · {{ $project?->name ?? \App\Support\Settings::get('app.name') }}</title>
    <script src="{{ asset('theme.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans lg:flex" x-data="{ nav: false }">
<div class="flex items-center justify-between border-b border-line p-3 lg:hidden">
    <span class="font-bold">{{ $project?->name ?? __('Verwaltung') }}</span>
    <button type="button" class="btn btn-sm" @click="nav = !nav" :aria-expanded="nav" aria-label="{{ __('Menü') }}"><i class="bx bx-menu text-xl"></i></button>
</div>
<aside class="hidden w-full shrink-0 flex-col gap-1 border-r border-line bg-surface p-3 lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-64 lg:overflow-y-auto" :class="nav && '!flex'">
    <a href="{{ route('home') }}" class="mb-2 flex items-center gap-2 px-3 py-2 font-bold"><i class="bx bx-message-square-dots text-2xl text-accent"></i>{{ \App\Support\Settings::get('app.name') }}</a>
    <a class="navlink" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard', 'admin.surveys', 'admin.surveys.*')) aria-current="page" @endif><i class="bx bx-poll text-lg"></i>{{ __('Umfragen') }}</a>
    <details class="mt-1" @if($inSettings) open @endif>
        <summary class="navlink cursor-pointer list-none"><i class="bx bx-cog text-lg"></i><span class="flex-1">{{ __('Verwaltung') }}</span><i class="bx bx-chevron-down"></i></summary>
        <div class="mt-1 flex flex-col gap-1 pl-3">
            <a class="navlink" href="{{ route('admin.organizations') }}" @if(request()->routeIs('admin.organization*')) aria-current="page" @endif><i class="bx bx-buildings text-lg"></i>{{ __('Firma & Absender') }}</a>
            @if($switch->count() > 1)
                <x-dropdown :label="__('Projekt wechseln')">
                    <x-slot:trigger><i class="bx bx-cube text-lg"></i><span class="w-36 truncate text-left">{{ $project?->name ?? __('Projekt wählen') }}</span><i class="bx bx-chevron-down"></i></x-slot:trigger>
                    @foreach($switch as $p)<a href="{{ route('admin.settings', $p) }}"><span class="dot" style="background: {{ $p->accent }}"></span>{{ $p->name }}</a>@endforeach
                </x-dropdown>
            @endif
            @foreach($links as [$route, $icon, $label])
                <a class="navlink" href="{{ route($route, $manage) }}" @if(request()->routeIs($route)) aria-current="page" @endif><i class="bx {{ $icon }} text-lg"></i>{{ $label }}</a>
            @endforeach
            @foreach($system as [$route, $icon, $label])
                <a class="navlink" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif><i class="bx {{ $icon }} text-lg"></i>{{ $label }}</a>
            @endforeach
        </div>
    </details>
    <div class="mt-auto border-t border-line pt-2">
        <a class="navlink" href="{{ route('account') }}"><x-avatar :user="$user" size="size-5" />{{ $user->name }}</a>
        <x-preferences />
        <form method="post" action="{{ route('logout') }}">@csrf<button class="navlink w-full cursor-pointer"><i class="bx bx-log-out"></i>{{ __('Abmelden') }}</button></form>
        <p class="hint px-3">{{ __('Version') }} {{ \App\Services\Updater::current() }}</p>
        @if(\App\Support\Settings::get('app.show_vylaris_branding') === '1')<a class="hint block px-3" href="https://vylaris.ch">Powered by VylarisFeedback</a>@endif
    </div>
</aside>
<main class="min-w-0 flex-1 p-4 sm:p-8">
    <div class="mx-auto max-w-5xl">
        <h1 class="h1 mb-6">{{ $title }}</h1>
        <x-flash />
        {{ $slot }}
    </div>
</main>
</body>
</html>
