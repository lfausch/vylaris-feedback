<x-admin :title="__('Einstellungen')" :project="$project">
    <form method="post" data-guard action="{{ route('admin.settings.update', $project) }}" enctype="multipart/form-data" class="card pad">
        @csrf @method('put')
        <x-field name="name" :label="__('Name')" :value="$project->name" required />
        <x-field name="description" type="textarea" :label="__('Beschreibung')" :value="$project->description" rows="3" />
        <div class="grid gap-x-3 sm:grid-cols-2">
            <x-field name="slug" :label="__('URL-Kürzel')" :value="$project->slug" :hint="url('api/v1/projects/'.$project->slug)" required />
            <x-field name="accent" type="color" :label="__('Akzentfarbe')" :value="$project->accent" class="h-10" />
            <x-field name="locale" :label="__('Standardsprache')" :value="$project->locale" :options="$locales" />
        </div>
        <x-field name="logo" type="file" :label="__('Logo')" accept="image/png,image/jpeg,image/gif,image/webp" />
        @if($project->logo_path)<label class="check mb-4"><input type="checkbox" name="remove_logo" value="1">{{ __('Logo entfernen') }}</label>@endif
        <label class="check mb-4"><input type="checkbox" name="show_vylaris_branding" value="1" @checked($project->setting('show_vylaris_branding'))>{{ __('Hinweis «Powered by» anzeigen') }}</label>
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
