<!doctype html>
<html lang="{{ app()->getLocale() }}" style="--accent: {{ preg_match('/^#[0-9a-fA-F]{6}$/', (string) request('color')) ? request('color') : $project->accent }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $project->name }}</title>
    <script src="{{ asset('embed-theme.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/embed.js'])
</head>
<body class="font-sans">
    <div class="p-4">@yield('content')</div>
    @if($project->setting('show_vylaris_branding') && \App\Support\Settings::get('app.show_vylaris_branding') === '1')<p class="hint pb-3 text-center">Powered by VylarisFeedback</p>@endif
</body>
</html>
