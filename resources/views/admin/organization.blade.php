<x-admin :title="$organization->name">
    <div class="card mb-6">
        <h2 class="h2 p-5 pb-2">{{ __('Projekte') }}</h2>
        <table class="table"><tbody>
            @forelse($projects as $p)<tr><td><a class="link" href="{{ route('admin.project', $p) }}">{{ $p->name }}</a></td><td class="muted">{{ $p->visibility === 'public' ? __('Öffentlich') : __('Privat') }}</td></tr>@empty<tr><td class="muted">{{ __('Noch keine Projekte.') }}</td></tr>@endforelse
        </tbody></table>
        <form method="post" action="{{ route('admin.organization.projects', $organization) }}" class="border-t border-line p-5">
            @csrf<h3 class="h2 mb-3">{{ __('Neues Projekt') }}</h3>
            <x-field name="name" :label="__('Name')" required />
            <x-field name="description" type="textarea" :label="__('Beschreibung')" rows="2" />
            <x-field name="visibility" :label="__('Sichtbarkeit')" :options="['public' => __('Öffentlich'), 'private' => __('Privat')]" />
            <button class="btn btn-primary">{{ __('Projekt anlegen') }}</button>
        </form>
    </div>
    <div class="card mb-6">
        <h2 class="h2 p-5 pb-2">{{ __('Mitglieder') }}</h2>
        <table class="table"><tbody>
            @foreach($members as $m)
                <tr><td>{{ $m->user->name }}<div class="hint">{{ $m->user->email }}</div></td><td>{{ $m->role === 'admin' ? __('Organisationsadministrator') : __('Organisationsmitglied') }}</td>
                    <td class="text-right"><form method="post" action="{{ route('admin.organization.members.destroy', [$organization, $m->id]) }}" data-confirm="{{ __('Mitglied entfernen?') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger">{{ __('Entfernen') }}</button></form></td></tr>
            @endforeach
        </tbody></table>
        <form method="post" action="{{ route('admin.organization.members', $organization) }}" class="flex flex-wrap items-end gap-3 border-t border-line p-5">
            @csrf
            <div class="flex-1"><x-field name="email" type="email" :label="__('E-Mail-Adresse')" required /></div>
            <x-field name="role" :label="__('Rolle')" :options="['member' => __('Organisationsmitglied'), 'admin' => __('Organisationsadministrator')]" />
            <button class="btn mb-4">{{ __('Hinzufügen') }}</button>
        </form>
    </div>
    <form method="post" action="{{ route('admin.organization.update', $organization) }}" class="card pad mb-6">
        @csrf @method('put')
        <x-field name="name" :label="__('Name')" :value="$organization->name" required />
        <x-field name="description" type="textarea" :label="__('Beschreibung')" :value="$organization->description" rows="2" />
        <x-field name="survey_sender_name" :label="__('Absendername für Umfragen')" :value="$organization->survey_sender_name" :hint="__('Ersetzt {firma} in Einladungen. Leer: Name der Organisation.')" />
        <x-field name="survey_reply_to" type="email" :label="__('Antwortadresse für Umfragen')" :value="$organization->survey_reply_to" />
        <button class="btn btn-primary">{{ __('Speichern') }}</button>
    </form>
    @can('superadmin')
        <form method="post" action="{{ route('admin.organization.destroy', $organization) }}" class="card pad border-red-500/40">
            @csrf @method('delete')
            <x-field name="confirm" :label="__('Zum Löschen den Namen eingeben')" autocomplete="off" />
            <button class="btn btn-danger">{{ __('Organisation löschen') }}</button>
        </form>
    @endcan
</x-admin>
