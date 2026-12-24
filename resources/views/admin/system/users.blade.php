<x-admin :title="__('Benutzer')">
    <form method="post" action="{{ route('admin.system.users.store') }}" class="card pad mb-5">
        @csrf
        <h2 class="h2 mb-3">{{ __('Benutzer hinzufügen') }}</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="name" :label="__('Name')" required />
            <x-field name="email" type="email" :label="__('E-Mail-Adresse')" required />
        </div>
        <label class="check mb-4"><input type="checkbox" name="admin" value="1"><span>{{ __('Administrator (darf Benutzer, Einstellungen und API verwalten)') }}</span></label>
        <button class="btn btn-primary"><i class="bx bx-user-plus"></i>{{ __('Hinzufügen') }}</button>
    </form>
    <form method="get" class="mb-4 flex gap-2"><input class="input" type="search" name="q" value="{{ $q }}" placeholder="{{ __('Name oder E-Mail') }}" aria-label="{{ __('Suchen') }}"><button class="btn">{{ __('Suchen') }}</button></form>
    <div class="card overflow-x-auto"><table class="table"><tbody>
        @foreach($users as $u)
            <tr>
                <td>{{ $u->name }} @if($u->is_superadmin)<x-badge color="#8b5cf6">{{ __('Administrator') }}</x-badge>@endif @if($u->blocked_at)<x-badge color="#ef4444">{{ __('Gesperrt') }}</x-badge>@endif<div class="hint">{{ $u->email }} · <x-time :at="$u->last_seen_at" :fallback="__('nie angemeldet')" /></div></td>
                <td class="text-right">
                    @unless($u->anonymized_at)
                        <div class="flex flex-wrap justify-end gap-1">
                            @foreach(['export' => __('Export'), 'superadmin' => $u->is_superadmin ? __('Adminrechte entziehen') : __('Zum Administrator machen'), 'block' => $u->blocked_at ? __('Entsperren') : __('Sperren'), 'anonymize' => __('Daten löschen')] as $action => $label)
                                <form method="post" action="{{ route('admin.system.users.action', [$u, $action]) }}" @unless($action === 'export') data-confirm="{{ $label }}?" @endunless>@csrf<button class="btn btn-sm {{ $action === 'anonymize' ? 'btn-danger' : '' }}">{{ $label }}</button></form>
                            @endforeach
                        </div>
                    @endunless
                </td>
            </tr>
        @endforeach
    </tbody></table></div>
    {{ $users->links() }}
</x-admin>
