<x-admin :title="$entry->exists ? __('Eintrag bearbeiten') : __('Neuer Eintrag')" :project="$project">
    <form method="post" data-guard enctype="multipart/form-data" action="{{ $entry->exists ? route('admin.changelog.update', [$project, $entry->id]) : route('admin.changelog.store', $project) }}" class="card pad">
        @csrf @if($entry->exists) @method('put') @endif
        <x-field name="title" :label="__('Titel')" :value="$entry->title" required />
        <x-markdown-editor :label="__('Beschreibung')" :value="$entry->body" rows="12" required />
        <div class="grid gap-x-3 sm:grid-cols-4">
            <x-field name="version" :label="__('Version')" :value="$entry->version" />
            <x-field name="category" :label="__('Kategorie')" :value="$entry->category" :options="collect(\App\Support\Labels::changelog())->map(fn ($c) => $c[0])->all()" />
            <x-field name="status" :label="__('Status')" :value="$entry->status" :options="['draft' => __('Entwurf'), 'scheduled' => __('Geplant'), 'published' => __('Veröffentlicht')]" />
            <x-field name="published_at" type="datetime-local" :label="__('Veröffentlichungsdatum')" :value="$entry->published_at?->format('Y-m-d\TH:i')" :hint="config('app.timezone')" />
        </div>
        <x-picker name="feedback" :label="__('Verknüpftes Feedback')" :items="$feedback" :selected="$entry->exists ? $entry->feedback->pluck('id')->all() : []" />
        <x-picker name="items" :label="__('Verknüpfte Roadmap-Einträge')" :items="$items" :selected="$entry->exists ? $entry->roadmapItems->pluck('id')->all() : []" />
        @if($entry->exists)@foreach($entry->attachments as $file)<label class="check mb-1"><input type="checkbox" name="remove[]" value="{{ $file->id }}">{{ __('Entfernen') }}: {{ $file->name }}</label>@endforeach @endif
        <x-field name="attachments[]" type="file" :label="__('Anhänge oder Bilder')" multiple />
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </form>
    @if($entry->exists)<form method="post" action="{{ route('admin.changelog.destroy', [$project, $entry->id]) }}" class="mt-4" data-confirm="{{ __('Eintrag löschen?') }}">@csrf @method('delete')<button class="btn btn-danger">{{ __('Löschen') }}</button></form>@endif
</x-admin>
