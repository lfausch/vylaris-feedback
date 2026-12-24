@props(['code', 'icon', 'heading', 'text'])
@php
    $app = \App\Support\Settings::get('app.name');
    $home = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="--accent: {{ \App\Support\Settings::get('app.accent') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $heading }} · {{ $app }}</title>
    <script src="{{ asset('theme.js') }}"></script>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen font-sans">
<main id="main" class="mx-auto flex min-h-screen max-w-lg flex-col items-center justify-center gap-4 px-6 text-center">
    <i class="bx {{ $icon }} text-5xl text-accent" aria-hidden="true"></i>
    <p class="text-sm font-semibold tracking-wide muted">{{ $code }}</p>
    <h1 class="h1">{{ $heading }}</h1>
    <p class="muted">{{ $text }}</p>
    <div class="mt-2 flex flex-wrap justify-center gap-2">
        @if(isset($actions) && ! $actions->isEmpty()){{ $actions }}@else
            <a class="btn btn-primary" href="{{ $home }}"><i class="bx bx-home" aria-hidden="true"></i>{{ __('Zur Startseite') }}</a>
        @endif
    </div>
    <p class="hint">{{ $app }}</p>
</main>
</body>
</html>
