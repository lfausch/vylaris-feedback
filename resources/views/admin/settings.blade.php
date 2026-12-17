<x-admin :title="__('Einstellungen')" :project="$project">
    @php $labels = [
        'login_required_to_view' => __('Ansehen nur mit Anmeldung'), 'anonymous_voting' => __('Abstimmen ohne Konto erlauben'), 'voting_enabled' => __('Abstimmungen aktiv'),
        'voting_closed_locked' => __('Abgeschlossene Beiträge für Stimmen sperren'), 'comments_enabled' => __('Kommentare aktiv'), 'moderate_feedback' => __('Neue Beiträge vor Veröffentlichung prüfen'),
        'guest_feedback' => __('Feedback ohne Konto erlauben (wird immer geprüft)'), 'attachments_enabled' => __('Anhänge erlauben'), 'notify_team_new_feedback' => __('Team bei neuem Feedback benachrichtigen'),
        'show_vylaris_branding' => __('Hinweis «Powered by» anzeigen'),
    ]; @endphp
    <form method="post" data-guard action="{{ route('admin.settings.update', $project) }}" enctype="multipart/form-data" class="card pad">
        @csrf @method('put')
        <x-field name="name" :label="__('Name')" :value="$project->name" required />
        <x-field name="description" type="textarea" :label="__('Beschreibung')" :value="$project->description" rows="3" />
        <div class="grid gap-x-3 sm:grid-cols-2">
            <x-field name="slug" :label="__('URL-Kürzel')" :value="$project->slug" :hint="url('p/'.$project->slug)" required />
            <x-field name="accent" type="color" :label="__('Akzentfarbe')" :value="$project->accent" class="h-10" />
            <x-field name="visibility" :label="__('Sichtbarkeit')" :value="$project->visibility" :options="['public' => __('Öffentlich'), 'private' => __('Privat')]" />
            <x-field name="locale" :label="__('Standardsprache')" :value="$project->locale" :options="$locales" />
        </div>
        <x-field name="logo" type="file" :label="__('Logo')" accept="image/png,image/jpeg,image/gif,image/webp" />
        @if($project->logo_path)<label class="check mb-4"><input type="checkbox" name="remove_logo" value="1">{{ __('Logo entfernen') }}</label>@endif
        <fieldset class="field space-y-2"><legend class="label">{{ __('Regeln für Abstimmung, Moderation und Zugriff') }}</legend>
            @foreach($flags as $flag)<label class="check"><input type="checkbox" name="flags[{{ $flag }}]" value="1" @checked($project->setting($flag))>{{ $labels[$flag] }}</label>@endforeach
        </fieldset>
        <x-field name="allowed_domains" type="textarea" :label="__('Erlaubte Domains für Einbettungen')" :value="implode(PHP_EOL, (array) $project->setting('allowed_domains'))" rows="3" :hint="__('Eine Domain pro Zeile, z. B. www.example.com oder *.example.com')" />
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </form>
    @if(\App\Support\Access::isOrgAdmin(auth()->user(), $project->organization_id))
        <form method="post" action="{{ route('admin.settings.destroy', $project) }}" class="card pad mt-6 border-red-500/40" data-confirm="{{ __('Projekt mit allen Inhalten endgültig löschen?') }}">
            @csrf @method('delete')
            <x-field name="confirm" :label="__('Zum Löschen den Namen eingeben')" autocomplete="off" />
            <button class="btn btn-danger">{{ __('Projekt löschen') }}</button>
        </form>
    @endif
</x-admin>
