<x-admin :title="__('Umfragen')">
    <form method="post" action="{{ route('admin.surveys.store') }}" class="card pad mb-5">
        @csrf
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-52 flex-1"><x-field name="title" :label="__('Neue Umfrage')" maxlength="160" required data-new-survey :placeholder="__('z. B. Kundenzufriedenheit Support')" /></div>
            <button class="btn btn-primary mb-4"><i class="bx bx-plus" aria-hidden="true"></i>{{ __('Anlegen') }}</button>
        </div>
        <label class="check"><input type="checkbox" name="template" value="1" checked><span>{{ __('Mit Vorlage «Kundenzufriedenheit» beginnen') }}</span></label>
    </form>
    @if($surveys->isEmpty())
        <x-empty icon="bx-poll" :title="__('Noch keine Umfragen')">
            {{ __('Lege oben die erste Umfrage an. Die Vorlage bringt typische Fragen zur Kundenzufriedenheit mit, du kannst sie danach frei ändern.') }}
            <x-slot:action><a class="btn btn-primary" href="#neu" onclick="document.querySelector('[data-new-survey]').focus(); return false;"><i class="bx bx-plus" aria-hidden="true"></i>{{ __('Erste Umfrage anlegen') }}</a><a class="btn" href="https://github.com/lfausch/vylaris-feedback/blob/main/docs/UMFRAGEN.md" rel="noopener">{{ __('Anleitung') }}</a></x-slot:action>
        </x-empty>
    @else
        <div data-filter-root>
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <label class="relative min-w-52 flex-1"><span class="sr-only">{{ __('Umfragen durchsuchen') }}</span><i class="bx bx-search pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 muted" aria-hidden="true"></i><input class="input pl-9" type="search" data-filter-search placeholder="{{ __('Umfragen durchsuchen') }}"></label>
                <div class="flex gap-1" role="group" aria-label="{{ __('Nach Status filtern') }}">
                    <button type="button" class="btn btn-sm" data-filter-status="all" aria-pressed="true">{{ __('Alle') }}</button>
                    @foreach(['active' => __('Aktiv'), 'draft' => __('Entwurf'), 'closed' => __('Abgeschlossen')] as $key => $text)<button type="button" class="btn btn-sm" data-filter-status="{{ $key }}" aria-pressed="false">{{ $text }}</button>@endforeach
                </div>
            </div>
            <p class="hint mb-3" data-filter-count data-template="{{ __(':shown von :total Umfragen') }}" aria-live="polite">{{ __(':shown von :total Umfragen', ['shown' => $surveys->count(), 'total' => $surveys->count()]) }}</p>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach($surveys as $s)
                    <article class="card flex flex-col gap-3 p-4 transition-colors hover:border-accent" data-filter-item data-status="{{ $s->status }}" data-title="{{ mb_strtolower($s->title) }}">
                        <div class="flex items-start gap-2">
                            <h2 class="h2 min-w-0 flex-1"><a class="hover:underline" href="{{ route('admin.surveys.edit', $s->id) }}">{{ $s->title }}</a></h2>
                            <x-status :status="$s->status" />
                        </div>
                        <p class="hint">{{ __(':responses Antworten · :invitations Einladungen', ['responses' => $s->responses_count, 'invitations' => $s->invitations_count]) }} · {{ __('geändert') }} <x-time :at="$s->updated_at" /></p>
                        <div class="mt-auto flex flex-wrap gap-2">
                            <a class="btn btn-sm" href="{{ route('admin.surveys.edit', $s->id) }}"><i class="bx bx-edit" aria-hidden="true"></i>{{ __('Formular') }}</a>
                            <a class="btn btn-sm" href="{{ route('admin.surveys.invitations', $s->id) }}"><i class="bx bx-mail-send" aria-hidden="true"></i>{{ __('Versenden') }}</a>
                            <a class="btn btn-sm" href="{{ route('admin.surveys.results', $s->id) }}"><i class="bx bx-bar-chart-alt-2" aria-hidden="true"></i>{{ __('Auswertung') }}</a>
                        </div>
                    </article>
                @endforeach
            </div>
            <x-empty icon="bx-search-alt" :title="__('Keine passende Umfrage')" data-filter-empty hidden>
                {{ __('Zu Suche und Filter gibt es keine Umfrage.') }}
                <x-slot:action><button type="button" class="btn" data-filter-reset>{{ __('Filter zurücksetzen') }}</button></x-slot:action>
            </x-empty>
        </div>
    @endif
</x-admin>
