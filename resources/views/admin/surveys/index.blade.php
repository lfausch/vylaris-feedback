<x-admin :title="__('Umfragen')" :project="$project">
    @php $manage = \App\Support\Access::can(auth()->user(), $project, 'surveys.manage'); @endphp
    @if($manage)
    <form method="post" action="{{ route('admin.surveys.store', $project) }}" class="card pad mb-4">
        @csrf
        <h2 class="h2 mb-3">{{ __('Neue Umfrage') }}</h2>
        <x-field name="title" :label="__('Titel')" required />
        <label class="check mb-4"><input type="checkbox" name="template" value="1" checked><span>{{ __('Mit Vorlage «Kundenzufriedenheit» beginnen') }}</span></label>
        <button class="btn btn-primary"><i class="bx bx-plus"></i>{{ __('Anlegen') }}</button>
    </form>
    @endif
    @if($surveys->isEmpty())
        <div class="empty"><i class="bx bx-poll"></i>{{ __('Noch keine Umfragen.') }}</div>
    @else
        <div class="card overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('Titel') }}</th><th>{{ __('Status') }}</th><th>{{ __('Einladungen') }}</th><th>{{ __('Antworten') }}</th></tr></thead>
            <tbody>@foreach($surveys as $s)
                <tr><td><a class="link" href="{{ route($manage ? 'admin.surveys.edit' : 'admin.surveys.results', [$project, $s->id]) }}">{{ $s->title }}</a></td>
                    <td>{{ ['draft' => __('Entwurf'), 'active' => __('Aktiv'), 'closed' => __('Abgeschlossen')][$s->status] }}</td>
                    <td>{{ $s->invitations_count }}</td><td><a class="link" href="{{ route('admin.surveys.results', [$project, $s->id]) }}">{{ $s->responses_count }}</a></td></tr>
            @endforeach</tbody>
        </table></div>
    @endif
</x-admin>
