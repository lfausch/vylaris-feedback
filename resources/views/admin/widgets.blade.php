<x-admin :title="__('Widgets')" :project="$project">
    @if(! $project->isPublic() || $project->setting('login_required_to_view'))<div class="card pad mb-4 border-amber-500/50">{{ __('Widgets funktionieren nur bei öffentlichen Projekten ohne Anmeldepflicht.') }}</div>@endif
    @unless($project->setting('allowed_domains'))<div class="card pad mb-4 border-amber-500/50">{{ __('Trage zuerst in den Einstellungen die erlaubten Domains ein, sonst blockiert der Browser die Einbettung.') }} <a class="link" href="{{ route('admin.settings', $project) }}">{{ __('Einstellungen') }}</a></div>@endunless
    @php
        $src = route('widget.script');
        $snippets = [
            __('Feedback-Button') => "<script src=\"{$src}\" data-project=\"{$project->slug}\" data-widget=\"button\"\n  data-position=\"bottom-right\" data-color=\"{$project->accent}\" data-label=\"Feedback\"\n  data-lang=\"{$project->locale}\" data-theme=\"auto\" async></script>",
            __('Feedback-Widget (eingebettet)') => "<div id=\"vf-feedback\"></div>\n<script src=\"{$src}\" data-project=\"{$project->slug}\" data-widget=\"feedback\" data-target=\"#vf-feedback\" async></script>",
            __('Changelog-Widget') => "<div id=\"vf-changelog\"></div>\n<script src=\"{$src}\" data-project=\"{$project->slug}\" data-widget=\"changelog\" data-target=\"#vf-changelog\" async></script>",
            __('Roadmap-Widget') => "<div id=\"vf-roadmap\"></div>\n<script src=\"{$src}\" data-project=\"{$project->slug}\" data-widget=\"roadmap\" data-target=\"#vf-roadmap\" async></script>",
        ];
    @endphp
    @foreach($snippets as $title => $code)
        <section class="card pad mb-4"><h2 class="h2 mb-2">{{ $title }}</h2><pre class="overflow-x-auto rounded-xl bg-raised p-3 text-xs select-all">{{ $code }}</pre></section>
    @endforeach
    <p class="hint">{{ __('Optionen: data-position (bottom-right, bottom-left), data-theme (auto, light, dark), data-projects (weitere Kürzel für die Projektauswahl).') }}</p>
    <div class="mt-4 flex gap-2">@foreach(['feedback' => 'Feedback', 'roadmap' => 'Roadmap', 'changelog' => 'Changelog'] as $k => $v)<a class="btn btn-sm" target="_blank" href="{{ route('embed.'.$k, $project) }}">{{ __('Vorschau') }}: {{ __($v) }}</a>@endforeach</div>
</x-admin>
