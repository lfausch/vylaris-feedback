<x-admin :title="$survey->title" :project="$project">
    @include('admin.surveys.tabs')
    <form method="post" action="{{ route('admin.surveys.invite', [$project, $survey->id]) }}" class="card pad mb-4">
        @csrf
        <h2 class="h2 mb-3">{{ __('Einladen') }}</h2>
        <x-field name="recipients" type="textarea" :label="__('Empfänger')" rows="5" required :hint="__('Eine Person pro Zeile, z. B. anna@example.com oder Anna Muster <anna@example.com>')" />
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="send_at" type="datetime-local" :label="__('Versand am (optional)')" :hint="__('Schweizer Zeit. Leer: so bald wie möglich.')" />
            <x-field name="reference" :label="__('Referenz (optional)')" :hint="__('z. B. Ticketnummer')" />
        </div>
        <button class="btn btn-primary"><i class="bx bx-mail-send"></i>{{ __('Einladungen verschicken') }}</button>
        <p class="hint mt-2">{{ __('Der Versand läuft über den Cronjob und startet innerhalb weniger Minuten.') }}</p>
    </form>
    <details class="card pad mb-4">
        <summary class="cursor-pointer font-semibold">{{ __('Automatisch per API einladen') }}</summary>
        <p class="hint">{{ __('Einen API-Token mit Schreibrecht erstellst du unter Integrationen.') }}</p>
        <pre class="mt-2 overflow-x-auto rounded-xl bg-raised p-3 text-xs select-all">curl -X POST {{ url('api/v1/projects/'.$project->slug.'/surveys/'.$survey->id.'/invitations') }} \
  -H "Authorization: Bearer TOKEN" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"anna@example.com","name":"Anna Muster","reference":"T-1001","delay_hours":24}'</pre>
    </details>
    @if($invitations->isEmpty())
        <div class="empty"><i class="bx bx-envelope"></i>{{ __('Noch keine Einladungen.') }}</div>
    @else
        <div class="card overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('Empfänger') }}</th><th>{{ __('Referenz') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>@foreach($invitations as $i)
                <tr><td>{{ $i->name }}<div class="hint">{{ $i->email }}</div></td><td>{{ $i->reference }}</td>
                    <td>
                        @if($survey->anonymous && $i->responded_at){{ __('Beantwortet') }}
                        @elseif($i->responded_at){{ __('Beantwortet') }} · {{ $i->responded_at->timezone('Europe/Zurich')->format('d.m.Y') }}
                        @elseif($i->sent_at){{ __('Verschickt') }} · {{ $i->sent_at->timezone('Europe/Zurich')->format('d.m.Y') }}
                        @elseif($i->failed_at)<span class="text-red-500">{{ __('Versand fehlgeschlagen') }}</span>
                        @else{{ __('Geplant') }}@if($i->send_at) · {{ $i->send_at->timezone('Europe/Zurich')->format('d.m.Y H:i') }}@endif
                        @endif
                    </td>
                    <td class="text-right"><form method="post" action="{{ route('admin.surveys.invitations.destroy', [$project, $survey->id, $i->id]) }}" data-confirm="{{ __('Einladung löschen? Der Link wird ungültig.') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger" aria-label="{{ __('Löschen') }}"><i class="bx bx-trash"></i></button></form></td></tr>
            @endforeach</tbody>
        </table></div>
        <x-pagination :paginator="$invitations" />
    @endif
</x-admin>
