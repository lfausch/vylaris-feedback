<x-admin :title="$item->exists ? __('Eintrag bearbeiten') : __('Neuer Eintrag')" :project="$project">
    <form method="post" data-guard action="{{ $item->exists ? route('admin.roadmap.update', [$project, $item->id]) : route('admin.roadmap.store', $project) }}" class="card pad">
        @csrf @if($item->exists) @method('put') @endif
        <x-field name="title" :label="__('Titel')" :value="$item->title" required />
        <x-markdown-editor name="description" :label="__('Beschreibung')" :value="$item->description" />
        <div class="grid gap-x-3 sm:grid-cols-3">
            <x-field name="roadmap_column_id" :label="__('Status (Spalte)')" :value="$item->roadmap_column_id" :options="$columns->pluck('name', 'id')->all()" />
            <x-field name="start_date" type="date" :label="__('Beginn')" :value="$item->start_date?->toDateString()" />
            <x-field name="end_date" type="date" :label="__('Ende')" :value="$item->end_date?->toDateString()" />
            <x-field name="visibility" :label="__('Sichtbarkeit')" :value="$item->visibility" :options="['public' => __('Öffentlich'), 'private' => __('Intern')]" />
            <x-field name="assignee_id" :label="__('Verantwortlich')" :value="$item->assignee_id" :options="['' => __('Niemand')] + $team->pluck('name', 'id')->all()" />
        </div>
        <x-picker name="feedback" :label="__('Verknüpftes Feedback')" :items="$feedback" :selected="$item->exists ? $item->feedback->pluck('id')->all() : []" />
        <x-picker name="entries" :label="__('Verknüpfte Changelog-Einträge')" :items="$entries" :selected="$item->exists ? $item->changelogEntries->pluck('id')->all() : []" />
        <label class="check mb-4"><input type="checkbox" name="notify" value="1">{{ __('Abonnenten des verknüpften Feedbacks benachrichtigen') }}</label>
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </form>
    @if($item->exists)<form method="post" action="{{ route('admin.roadmap.destroy', [$project, $item->id]) }}" class="mt-4" data-confirm="{{ __('Eintrag löschen?') }}">@csrf @method('delete')<button class="btn btn-danger">{{ __('Löschen') }}</button></form>@endif
</x-admin>
