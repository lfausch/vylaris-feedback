<!doctype html>
<html lang="{{ app()->getLocale() }}" style="--accent: {{ \App\Support\Settings::get('app.accent') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $survey->title }} · {{ $survey->company() }}</title>
    <script src="{{ asset('theme.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans">
<main class="mx-auto max-w-2xl px-4 py-8">
    <header class="mb-5 border-t-4 border-accent pt-4">
        @if($logo = \App\Support\Settings::get('app.logo'))<img src="{{ route('media', $logo) }}" alt="" class="mb-3 size-12 rounded-xl object-cover">@endif
        <p class="muted text-sm font-semibold">{{ $survey->company() }}</p>
        <h1 class="h1">{{ $survey->title }}</h1>
    </header>
    @yield('content')
</main>
<footer class="mx-auto flex max-w-2xl flex-wrap justify-center gap-4 px-4 py-6 text-xs muted">
    @if($url = \App\Support\Settings::get('app.imprint_url'))<a class="hover:underline" href="{{ $url }}">{{ __('Impressum') }}</a>@endif
    @if($url = \App\Support\Settings::get('app.privacy_url'))<a class="hover:underline" href="{{ $url }}">{{ __('Datenschutz') }}</a>@endif
</footer>
<x-ui />
</body>
</html>
