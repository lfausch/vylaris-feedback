<x-admin :title="__('Mitglieder & Rechte')" :project="$project">
    @php $roles = \App\Support\Access::roleLabels(); @endphp
    <div class="card mb-6">
        <table class="table"><tbody>
            @forelse($members as $m)
                <tr><td>{{ $m->user->name }}<div class="hint">{{ $m->user->email }}</div></td><td>{{ $roles[$m->role] ?? $m->role }}</td>
                    <td class="text-right"><form method="post" action="{{ route('admin.members.destroy', [$project, $m->id]) }}" data-confirm="{{ __('Mitglied entfernen?') }}">@csrf @method('delete')<button class="btn btn-sm btn-danger">{{ __('Entfernen') }}</button></form></td></tr>
            @empty
                <tr><td class="muted">{{ __('Noch keine Projektmitglieder. Organisationsadministratoren haben immer Zugriff.') }}</td></tr>
            @endforelse
        </tbody></table>
        <form method="post" action="{{ route('admin.members.store', $project) }}" class="flex flex-wrap items-end gap-3 border-t border-line p-5">
            @csrf
            <div class="flex-1"><x-field name="email" type="email" :label="__('E-Mail-Adresse')" required /></div>
            <x-field name="role" :label="__('Rolle')" value="viewer" :options="$roles" />
            <button class="btn mb-4">{{ __('Speichern') }}</button>
        </form>
    </div>
    @if(\App\Support\Access::role(auth()->user(), $project) === 'admin')
        <form method="post" action="{{ route('admin.permissions.update', $project) }}" class="card overflow-x-auto">
            @csrf @method('put')
            <h2 class="h2 p-5 pb-2">{{ __('Berechtigungen je Rolle') }}</h2>
            <table class="table"><thead><tr><th>{{ __('Berechtigung') }}</th>@foreach(array_keys($matrix) as $role)<th>{{ $roles[$role] }}</th>@endforeach</tr></thead><tbody>
                @foreach(\App\Support\Access::permissionLabels() as $permission => $label)
                    <tr><td>{{ $label }}</td>@foreach($matrix as $role => $perms)<td><input type="checkbox" name="p[{{ $role }}][{{ str_replace('.', '_', $permission) }}]" value="1" @checked($perms[$permission]) aria-label="{{ $label }} – {{ $roles[$role] }}"></td>@endforeach</tr>
                @endforeach
            </tbody></table>
            <div class="p-5"><p class="hint mb-2">{{ __('Projektadministratoren haben immer alle Rechte.') }}</p><button class="btn btn-primary">{{ __('Speichern') }}</button></div>
        </form>
    @endif
</x-admin>
