<x-admin :title="__('Umfragen')">
    <form method="post" action="{{ route('admin.surveys.store') }}" class="card pad mb-5">
        @csrf
        <div class="flex flex-wrap items-end gap-3">
            <label class="min-w-52 flex-1"><span class="label">{{ __('Neue Umfrage') }}</span><input class="input" name="title" value="{{ old('title') }}" maxlength="160" placeholder="{{ __('z. B. Kundenzufriedenheit Support') }}" required></label>
            <button class="btn btn-primary"><i class="bx bx-plus"></i>{{ __('Anlegen') }}</button>
        </div>
        <label class="check mt-3"><input type="checkbox" name="template" value="1" checked><span>{{ __('Mit Vorlage «Kundenzufriedenheit» beginnen') }}</span></label>
    </form>
    @if($surveys->isEmpty())
        <div class="empty"><i class="bx bx-poll"></i>{{ __('Noch keine Umfragen.') }}</div>
    @else
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach($surveys as $s)
                <article class="card flex flex-col gap-3 p-4">
                    <div class="flex items-start gap-2">
                        <h2 class="h2 min-w-0 flex-1"><a class="hover:underline" href="{{ route('admin.surveys.edit', $s->id) }}">{{ $s->title }}</a></h2>
                        <x-status :status="$s->status" />
                    </div>
                    <p class="hint">{{ __(':responses Antworten · :invitations Einladungen', ['responses' => $s->responses_count, 'invitations' => $s->invitations_count]) }}</p>
                    <div class="mt-auto flex flex-wrap gap-2">
                        <a class="btn btn-sm" href="{{ route('admin.surveys.edit', $s->id) }}"><i class="bx bx-edit"></i>{{ __('Formular') }}</a>
                        <a class="btn btn-sm" href="{{ route('admin.surveys.invitations', $s->id) }}"><i class="bx bx-mail-send"></i>{{ __('Versenden') }}</a>
                        <a class="btn btn-sm" href="{{ route('admin.surveys.results', $s->id) }}"><i class="bx bx-bar-chart-alt-2"></i>{{ __('Auswertung') }}</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-admin>
