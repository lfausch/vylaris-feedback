<x-admin :title="__('Organisationen')">
    <div class="grid gap-4 md:grid-cols-2">
        @forelse($organizations as $o)
            <a class="card pad hover:border-accent" href="{{ route('admin.organization', $o) }}"><h2 class="h2">{{ $o->name }}</h2><p class="hint">{{ __(':projects Projekte · :members Mitglieder', ['projects' => $o->projects_count, 'members' => $o->members_count]) }}</p></a>
        @empty
            <x-empty icon="bx-buildings"><p>{{ __('Noch keine Organisation.') }}</p></x-empty>
        @endforelse
    </div>
    @can('superadmin')
        <form method="post" action="{{ route('admin.organizations.store') }}" class="card pad mt-6 max-w-lg">
            @csrf<h2 class="h2 mb-3">{{ __('Neue Organisation') }}</h2>
            <x-field name="name" :label="__('Name')" required />
            <x-field name="description" type="textarea" :label="__('Beschreibung')" rows="2" />
            <button class="btn btn-primary">{{ __('Anlegen') }}</button>
        </form>
    @endcan
</x-admin>
