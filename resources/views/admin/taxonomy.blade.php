<x-admin :title="__('Kategorien & Status')" :project="$project">
    @php $groups = [
        'statuses' => [__('Statuswerte'), $project->statuses], 'categories' => [__('Kategorien'), $project->categories], 'boards' => [__('Feedback-Boards'), $project->boards],
        'columns' => [__('Roadmap-Spalten'), $project->roadmapColumns], 'tags' => [__('Tags'), $project->tags],
    ]; @endphp
    @foreach($groups as $kind => [$title, $terms])
        <section class="card pad mb-5">
            <h2 class="h2 mb-3">{{ $title }}</h2>
            @foreach($terms->concat([null]) as $term)
                <div class="mb-2 flex flex-wrap items-center gap-2 {{ $term ? '' : 'mt-4 border-t border-line pt-4' }}">
                    <form method="post" action="{{ $term ? route('admin.term.update', [$project, $kind, $term->id]) : route('admin.term.store', [$project, $kind]) }}" class="flex flex-1 flex-wrap items-center gap-2">
                        @csrf @if($term) @method('put') @endif
                        <input class="input !w-48" name="name" value="{{ $term?->name }}" required placeholder="{{ __('Neuer Eintrag') }}" aria-label="{{ __('Name') }}">
                        @if(in_array($kind, ['statuses', 'categories', 'columns']))<input type="color" class="h-9 w-12 rounded-lg border border-line bg-bg" name="color" value="{{ $term?->color ?? '#64748b' }}" aria-label="{{ __('Farbe') }}">@endif
                        @if($kind !== 'tags')<input type="number" class="input !w-20" name="position" min="0" value="{{ $term?->position ?? $terms->count() }}" aria-label="{{ __('Reihenfolge') }}" title="{{ __('Reihenfolge') }}">@endif
                        @if($kind === 'boards')
                            <select class="input !w-32" name="visibility" aria-label="{{ __('Sichtbarkeit') }}"><option value="public">{{ __('Öffentlich') }}</option><option value="private" @selected($term?->visibility === 'private')>{{ __('Privat') }}</option></select>
                            <input class="input !w-64" name="description" value="{{ $term?->description }}" placeholder="{{ __('Beschreibung') }}" aria-label="{{ __('Beschreibung') }}">
                        @endif
                        @if($kind === 'statuses')
                            @foreach(['active' => __('Aktiv'), 'is_default' => __('Standard'), 'is_closed' => __('Geschlossen'), 'is_done' => __('Erledigt')] as $flag => $label)
                                <label class="check"><input type="checkbox" name="{{ $flag }}" value="1" @checked($term ? $term->{$flag} : $flag === 'active')>{{ $label }}</label>
                            @endforeach
                        @endif
                        <button class="btn btn-sm">{{ $term ? __('Speichern') : __('Hinzufügen') }}</button>
                    </form>
                    @if($term)<form method="post" action="{{ route('admin.term.destroy', [$project, $kind, $term->id]) }}" data-confirm="{{ __('Eintrag löschen?') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger" aria-label="{{ __('Löschen') }}"><i class="bx bx-trash"></i></button></form>@endif
                </div>
            @endforeach
        </section>
    @endforeach
</x-admin>
