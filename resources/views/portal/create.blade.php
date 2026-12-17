<x-layout :project="$project" :title="__('Feedback einreichen')">
    <div class="mx-auto max-w-2xl" x-data="similar(@js(route('portal.similar', $project)))">
        <h1 class="h1 mb-5">{{ __('Feedback einreichen') }}</h1>
        <form method="post" action="{{ route('portal.feedback.store', $project) }}" enctype="multipart/form-data" class="card pad" data-draft="new:{{ $project->id }}">
            @csrf
            <x-field name="title" :label="__('Titel')" required minlength="4" maxlength="160" @input="search($event.target.value)" autocomplete="off" />
            <div class="field" x-show="items.length" x-cloak>
                <p class="label">{{ __('Gibt es das schon? Stimme lieber dort ab.') }}</p>
                <template x-for="item in items" :key="item.url">
                    <a :href="item.url" class="mb-1 flex items-center gap-3 rounded-xl border border-line px-3 py-2 text-sm hover:border-accent">
                        <span class="font-bold text-accent" x-text="item.votes"></span><span class="flex-1" x-text="item.title"></span><span class="badge" x-text="item.status"></span>
                    </a>
                </template>
            </div>
            <div class="grid gap-x-4 sm:grid-cols-3">
                <x-field name="type" :label="__('Art')" :options="\App\Models\Feedback::typeLabels()" />
                <x-field name="board_id" :label="__('Board')" :options="$boards->pluck('name', 'id')->all()" :value="request('board')" />
                <x-field name="category_id" :label="__('Kategorie')" :options="['' => __('Keine')] + $categories->pluck('name', 'id')->all()" />
            </div>
            <x-markdown-editor :label="__('Beschreibung')" rows="8" required minlength="10" maxlength="10000" />
            @if($project->setting('attachments_enabled') && auth()->check() && $extensions)
                <x-field name="attachments[]" type="file" :label="__('Anhänge')" multiple :accept="'.'.implode(',.', $extensions)"
                    :hint="__('Höchstens 5 Dateien, je :size KB. Erlaubt: :types', ['size' => \App\Support\Settings::get('upload.max_kb'), 'types' => implode(', ', $extensions)])" />
            @endif
            <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
            @guest<p class="hint mb-3">{{ __('Ohne Anmeldung wird dein Beitrag vor der Veröffentlichung geprüft.') }}</p>@endguest
            <button class="btn btn-primary"><i class="bx bx-send"></i>{{ __('Absenden') }}</button>
        </form>
    </div>
</x-layout>
