<x-admin :title="$survey->title" :project="$project">
    @include('admin.surveys.tabs')

    @unless($smtp)
        <div class="card pad mb-4 border-amber-500/60" role="alert"><p class="flex items-start gap-2 text-sm"><i class="bx bx-error text-lg text-amber-500"></i><span>{{ __('Es ist noch kein SMTP-Server eingetragen. Mails vom Webserver selbst landen oft im Spam oder gar nicht.') }}
            @can('superadmin')<a class="link" href="{{ route('admin.system.settings') }}">{{ __('Jetzt einrichten') }}</a>@endcan</span></p></div>
    @endunless

    <form method="post" action="{{ route('admin.surveys.invite', [$project, $survey->id]) }}" class="card pad mb-4">
        @csrf
        <h2 class="h2 mb-3">{{ __('Einladen') }}</h2>
        <x-field name="recipients" type="textarea" :label="__('Empfänger')" rows="4" required :placeholder="'Anna Muster <anna@example.com>'" :hint="__('Eine Person pro Zeile, z. B. anna@example.com oder Anna Muster <anna@example.com>')" />
        <details class="mb-4" @if(old('send_at') || old('reference')) open @endif>
            <summary class="cursor-pointer text-sm text-muted">{{ __('Später senden oder Referenz angeben') }}</summary>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <x-field name="send_at" type="datetime-local" :label="__('Versand am (optional)')" :hint="__('Schweizer Zeit. Leer: sofort.')" />
                <x-field name="reference" :label="__('Referenz (optional)')" :hint="__('z. B. Ticketnummer')" />
            </div>
            @unless($cronOk)<p class="hint text-amber-600">{{ __('Der Cronjob läuft zurzeit nicht. Geplante Mails gehen erst raus, wenn danach jemand die Seite besucht.') }}
                @can('superadmin')<a class="link" href="{{ route('admin.system.status') }}">{{ __('Cron einrichten') }}</a>@endcan</p>@endunless
        </details>
        @if($survey->isActive())
            <button class="btn btn-primary"><i class="bx bx-mail-send"></i>{{ __('Einladungen verschicken') }}</button>
        @else
            <button class="btn btn-primary" name="activate" value="1"><i class="bx bx-mail-send"></i>{{ __('Umfrage aktivieren und verschicken') }}</button>
        @endif
    </form>

    <section class="card pad mb-4">
        <h2 class="h2 mb-1">{{ __('So sieht die Mail aus') }}</h2>
        <p class="hint mb-3">{{ __('Absender: :name <:email>', ['name' => $survey->company(), 'email' => config('mail.from.address')]) }}
            @if(\App\Support\Access::isOrgAdmin(auth()->user(), $project->organization_id)) · <a class="link" href="{{ route('admin.organization', $project->organization_id) }}">{{ __('Absender ändern') }}</a>@endif</p>
        @php $sample = fn (string $t) => strtr($t, ['{name}' => 'Anna Muster', '{firma}' => $survey->company()]); $logo = $project->logo ?: \App\Support\Settings::get('app.logo'); @endphp
        <p class="mb-2 text-sm"><span class="muted">{{ __('Betreff') }}:</span> <strong>{{ $sample($survey->mail_subject) }}</strong></p>
        <div class="mx-auto max-w-lg overflow-hidden rounded-xl border border-line bg-white text-slate-800">
            <div class="h-1.5" style="background: {{ $project->accent ?: '#4f46e5' }}"></div>
            <div class="px-6 py-5 text-sm leading-relaxed">
                @if($logo)<img src="{{ route('media', $logo) }}" alt="{{ $survey->company() }}" class="mb-4 h-9 w-auto">@else<p class="mb-4 text-lg font-bold">{{ $survey->company() }}</p>@endif
                <p class="whitespace-pre-line">{{ $sample($survey->mail_body) }}</p>
                <span class="mt-4 inline-block rounded-lg px-5 py-2.5 font-semibold text-white" style="background: {{ $project->accent ?: '#4f46e5' }}">{{ __('Zur Umfrage') }}</span>
                <p class="mt-4 border-t border-slate-200 pt-3 text-xs text-slate-500">{{ __('Sie erhalten diese E-Mail, weil Sie kürzlich Kontakt mit :firma hatten.', ['firma' => $survey->company()]) }}<br><u>{{ __('Keine Umfragen mehr erhalten') }}</u></p>
            </div>
        </div>
        <form method="post" action="{{ route('admin.surveys.test-mail', [$project, $survey->id]) }}" class="mt-3 text-center">@csrf<button class="btn btn-sm"><i class="bx bx-send"></i>{{ __('Testmail an mich (:email)', ['email' => auth()->user()->email]) }}</button></form>
        <details class="mt-4" @if($errors->has('mail_subject') || $errors->has('mail_body')) open @endif>
            <summary class="cursor-pointer text-sm font-semibold">{{ __('Text der Mail anpassen') }}</summary>
            <form method="post" action="{{ route('admin.surveys.update', [$project, $survey->id]) }}" class="mt-3" data-guard>
                @csrf @method('put')
                <x-field name="mail_subject" :label="__('Betreff')" :value="$survey->mail_subject" required />
                <x-field name="mail_body" type="textarea" :label="__('Text')" :value="$survey->mail_body" rows="8" required :hint="__('Platzhalter: {name} und {firma}. Button und Abmeldelink werden automatisch ergänzt.')" />
                <x-field name="cooldown_days" type="number" :label="__('Sperrfrist in Tagen')" :value="$survey->cooldown_days" min="0" max="365" :hint="__('Dieselbe Adresse wird in diesem Zeitraum nicht erneut eingeladen. 0 schaltet die Sperre ab.')" required />
                <button class="btn btn-primary">{{ __('Speichern') }}</button>
            </form>
        </details>
    </section>

    @if($survey->public_link)
        <section class="card pad mb-4">
            <h2 class="h2 mb-2">{{ __('Öffentlicher Link') }}</h2>
            <div class="flex gap-2"><input class="input" readonly value="{{ route('survey.show', $survey->token) }}" id="public-link"><button type="button" class="btn" data-copy="#public-link"><i class="bx bx-copy"></i>{{ __('Kopieren') }}</button></div>
        </section>
    @endif

    <details class="card pad mb-4">
        <summary class="cursor-pointer font-semibold">{{ __('Automatisch per API einladen') }}</summary>
        <p class="hint">{{ __('Einen API-Token mit Schreibrecht erstellst du unter «API & Webhooks».') }}</p>
        <pre class="mt-2 overflow-x-auto rounded-xl bg-raised p-3 text-xs select-all">curl -X POST {{ url('api/v1/projects/'.$project->slug.'/surveys/'.$survey->id.'/invitations') }} \
  -H "Authorization: Bearer TOKEN" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"anna@example.com","name":"Anna Muster","reference":"T-1001","delay_hours":24}'</pre>
    </details>

    @if($invitations->isNotEmpty())
        <div class="card overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('Empfänger') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
            <tbody>@foreach($invitations as $i)
                <tr><td>{{ $i->name }}<div class="hint">{{ $i->email }}@if($i->reference) · {{ $i->reference }}@endif</div></td>
                    <td>
                        @if($i->responded_at)<span class="badge"><i class="bx bx-check text-emerald-500"></i>{{ __('Beantwortet') }}</span>
                        @elseif($i->sent_at){{ __('Verschickt') }} · {{ $i->sent_at->timezone('Europe/Zurich')->format('d.m.Y H:i') }}
                        @elseif($i->failed_at)<span class="text-red-500">{{ __('Versand fehlgeschlagen') }}</span>
                        @elseif($i->send_error)<span class="text-amber-600">{{ __('Wird erneut versucht') }}</span>
                        @else{{ __('Geplant') }}@if($i->send_at) · {{ $i->send_at->timezone('Europe/Zurich')->format('d.m.Y H:i') }}@endif
                        @endif
                        @if($i->send_error && ! $i->sent_at)<div class="hint break-all">{{ $i->send_error }}</div>@endif
                    </td>
                    <td class="text-right whitespace-nowrap">
                        @unless($i->responded_at)<form method="post" action="{{ route('admin.surveys.invitations.resend', [$project, $survey->id, $i->id]) }}" class="inline">@csrf<button class="btn btn-sm" title="{{ $i->sent_at ? __('Erneut senden') : __('Jetzt senden') }}"><i class="bx bx-send"></i>{{ $i->sent_at ? __('Erneut senden') : __('Jetzt senden') }}</button></form>@endunless
                        <form method="post" action="{{ route('admin.surveys.invitations.destroy', [$project, $survey->id, $i->id]) }}" class="inline" data-confirm="{{ __('Einladung löschen? Der Link wird ungültig.') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger" aria-label="{{ __('Löschen') }}"><i class="bx bx-trash"></i></button></form>
                    </td></tr>
            @endforeach</tbody>
        </table></div>
        <x-pagination :paginator="$invitations" />
    @endif
</x-admin>
