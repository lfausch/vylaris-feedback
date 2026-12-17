<x-layout :title="__('Suche')">
    <div class="mx-auto max-w-3xl">
        <h1 class="h1 mb-4">{{ __('Suche') }}</h1>
        <form method="get" class="card pad mb-6 grid gap-x-3 sm:grid-cols-[1fr_11rem_11rem]">
            <x-field name="q" type="search" :label="__('Suchbegriff')" :value="$q" autofocus required />
            <x-field name="project" :label="__('Projekt')" :value="$selected?->slug" :options="['' => __('Alle')] + $projects->pluck('name', 'slug')->all()" />
            <x-field name="type" :label="__('Bereich')" :value="$type" :options="['' => __('Alle'), 'feedback' => __('Feedback'), 'comment' => __('Kommentare'), 'roadmap' => __('Roadmap'), 'changelog' => __('Changelog'), 'project' => __('Projekte')]" />
            <button class="btn btn-primary sm:col-span-3"><i class="bx bx-search"></i>{{ __('Suchen') }}</button>
        </form>
        @php $names = ['feedback' => __('Feedback'), 'comment' => __('Kommentar'), 'roadmap' => __('Roadmap'), 'changelog' => __('Changelog'), 'project' => __('Projekt')]; @endphp
        @forelse($results as $r)
            <a href="{{ $r['url'] }}" class="card mb-3 block p-4 hover:border-accent">
                <div class="flex gap-2 text-xs muted"><x-badge>{{ $names[$r['type']] }}</x-badge>{{ $r['project'] }}</div>
                <h2 class="h2 mt-1">{{ $r['title'] }}</h2><p class="text-sm muted">{{ $r['excerpt'] }}</p>
            </a>
        @empty
            <x-empty icon="bx-search"><p>{{ $q ? __('Keine Treffer.') : __('Gib einen Suchbegriff ein.') }}</p></x-empty>
        @endforelse
    </div>
</x-layout>
