@props(['title', 'project' => null])
@php
    $user = auth()->user();
    $can = fn (string $p) => $project && \App\Support\Access::can($user, $project, $p);
    $links = [];
    if ($project) {
        $links = array_filter([
            ['admin.project', 'bx-home-alt', __('Übersicht'), true],
            ['admin.feedback', 'bx-bulb', __('Feedback'), $can('internal.view')],
            ['admin.moderation', 'bx-shield', __('Moderation'), $can('feedback.moderate') || $can('comments.moderate')],
            ['admin.roadmap', 'bx-map-alt', __('Roadmap'), $can('roadmap.edit')],
            ['admin.changelog', 'bx-news', __('Changelog'), $can('changelog.publish')],
            ['admin.surveys', 'bx-poll', __('Umfragen'), $can('surveys.manage')],
            ['admin.stats', 'bx-bar-chart-alt-2', __('Statistiken'), $can('stats.view')],
            ['admin.taxonomy', 'bx-purchase-tag', __('Kategorien & Status'), $can('project.settings')],
            ['admin.members', 'bx-group', __('Mitglieder & Rechte'), $can('members.manage')],
            ['admin.integrations', 'bx-plug', __('Integrationen'), $can('integrations.manage')],
            ['admin.widgets', 'bx-code-block', __('Widgets'), $can('project.settings')],
            ['admin.settings', 'bx-cog', __('Einstellungen'), $can('project.settings')],
            ['admin.audit', 'bx-history', __('Protokoll'), $can('project.settings')],
        ], fn ($l) => $l[3]);
    }
    $global = [['admin.dashboard', 'bx-grid-alt', __('Dashboard')], ['admin.organizations', 'bx-buildings', __('Organisationen')]];
    $system = $user->is_superadmin ? [['admin.system.users', 'bx-user', __('Benutzer')], ['admin.system.settings', 'bx-slider', __('Konfiguration')], ['admin.system.files', 'bx-file', __('Dateien')],
        ['admin.system.audit', 'bx-list-check', __('Audit-Log')], ['admin.system.status', 'bx-pulse', __('Systemstatus')], ['admin.system.updates', 'bx-cloud-download', __('Updates')]] : [];
    $switch = \App\Support\Access::manageableProjects($user)->orderBy('name')->get();
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="--accent: {{ $project?->accent ?? \App\Support\Settings::get('app.accent') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="base-path" content="{{ request()->getBaseUrl() }}">
    @if(session('clear_draft'))<meta name="clear-draft" content="{{ session('clear_draft') }}">@endif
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
    @foreach($global as [$route, $icon, $label])
        <a class="navlink" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif><i class="bx {{ $icon }} text-lg"></i>{{ $label }}</a>
    @endforeach
    @if($switch->isNotEmpty())
        <div class="hint mt-3 px-3">{{ __('Projekt') }}</div>
        <x-dropdown :label="__('Projekt wechseln')">
            <x-slot:trigger><i class="bx bx-cube text-lg"></i><span class="w-40 truncate text-left">{{ $project?->name ?? __('Projekt wählen') }}</span><i class="bx bx-chevron-down"></i></x-slot:trigger>
            @foreach($switch as $p)<a href="{{ route('admin.project', $p) }}"><span class="dot" style="background: {{ $p->accent }}"></span>{{ $p->name }}</a>@endforeach
        </x-dropdown>
    @endif
    @foreach($links as [$route, $icon, $label])
        <a class="navlink" href="{{ route($route, $project) }}" @if(request()->routeIs($route, $route.'.*')) aria-current="page" @endif><i class="bx {{ $icon }} text-lg"></i>{{ $label }}</a>
    @endforeach
    @if($system)
        <details class="mt-3" @if(request()->routeIs('admin.system.*')) open @endif>
            <summary class="navlink cursor-pointer list-none"><i class="bx bx-server text-lg"></i><span class="flex-1">{{ __('System') }}</span><i class="bx bx-chevron-down"></i></summary>
            <div class="mt-1 flex flex-col gap-1 pl-3">
                @foreach($system as [$route, $icon, $label])
                    <a class="navlink" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif><i class="bx {{ $icon }} text-lg"></i>{{ $label }}</a>
                @endforeach
            </div>
        </details>
    @endif
    <div class="mt-auto border-t border-line pt-2">
        @if($project)<a class="navlink" href="{{ route('portal.board', $project) }}"><i class="bx bx-link-external"></i>{{ __('Öffentliche Ansicht') }}</a>@endif
        <a class="navlink" href="{{ route('account') }}"><x-avatar :user="$user" size="size-5" />{{ $user->name }}</a>
        <x-preferences />
        <form method="post" action="{{ route('logout') }}" data-logout>@csrf<button class="navlink w-full cursor-pointer"><i class="bx bx-log-out"></i>{{ __('Abmelden') }}</button></form>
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
