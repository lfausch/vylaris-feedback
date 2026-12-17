@extends('embed.layout')
@section('content')
    <div x-data="widget" data-base="{{ url('embed/'.$project->slug) }}" data-guest="{{ $project->setting('guest_feedback') ? '1' : '' }}" data-anonymous="{{ $project->setting('anonymous_voting') ? '1' : '' }}"
         data-error="{{ __('Das hat nicht geklappt. Bitte prüfe deine Eingaben.') }}" data-thanks="{{ __('Danke für dein Feedback!') }}" data-review="{{ __('Danke! Dein Beitrag wird vor der Veröffentlichung geprüft.') }}">
        @if($projects->count() > 1)
            <nav class="mb-3 flex flex-wrap gap-1" aria-label="{{ __('Projekt') }}">@foreach($projects as $p)<a class="navlink" href="{{ route('embed.feedback', [$p] + request()->query()) }}" @if($p->is($project)) aria-current="page" @endif>{{ $p->name }}</a>@endforeach</nav>
        @endif
        <p class="card mb-3 p-3 text-sm" x-show="message" x-cloak x-text="message" role="status"></p>

        <div x-show="view === 'list'">
            <div class="mb-3 flex gap-2">
                <input type="search" class="input" x-model="q" @input.debounce.300ms="load()" placeholder="{{ __('Vorschläge durchsuchen') }}" aria-label="{{ __('Suchen') }}">
                <button type="button" class="btn btn-primary" @click="compose()"><i class="bx bx-plus"></i>{{ __('Neu') }}</button>
            </div>
            <p class="py-6 text-center muted" x-show="loading"><i class="bx bx-loader-alt bx-spin text-2xl"></i></p>
            <template x-for="item in items" :key="item.number">
                <div class="card mb-2 flex gap-3 p-3">
                    <button type="button" class="vote" :aria-pressed="item.voted" @click="vote(item)" aria-label="{{ __('Abstimmen') }}"><i class="bx bx-up-arrow-alt text-xl"></i><span x-text="item.votes"></span></button>
                    <button type="button" class="min-w-0 flex-1 cursor-pointer text-left" @click="open(item.number)">
                        <span class="block font-semibold" x-text="item.title"></span>
                        <span class="badge mt-1"><span class="dot" :style="'background:' + item.color"></span><span x-text="item.status"></span></span>
                        <span class="hint"><i class="bx bx-comment"></i> <span x-text="item.comments"></span></span>
                    </button>
                </div>
            </template>
            <p class="py-6 text-center muted" x-show="!loading && !items.length">{{ __('Keine Beiträge gefunden.') }}</p>
        </div>

        <div x-show="view === 'detail'" x-cloak>
            <button type="button" class="navlink mb-2 cursor-pointer" @click="view = 'list'"><i class="bx bx-arrow-back"></i>{{ __('Zurück') }}</button>
            <template x-if="detail">
                <div>
                    <h2 class="text-lg font-bold" x-text="detail.title"></h2>
                    <div class="prose mt-2" x-html="detail.html"></div>
                    <h3 class="h2 mt-4 mb-2">{{ __('Kommentare') }}</h3>
                    <template x-for="(c, i) in detail.thread" :key="i">
                        <div class="card mb-2 p-3" :class="c.official && 'border-accent/50'">
                            <div class="hint"><strong x-text="c.author"></strong> <span x-show="c.official">· {{ __('Projektteam') }}</span> · <span x-text="c.date"></span></div>
                            <div class="prose !text-sm" x-html="c.html"></div>
                        </div>
                    </template>
                    <a class="btn mt-2" target="_blank" rel="noopener" :href="detail.url">{{ __('Im Portal öffnen und mitdiskutieren') }}</a>
                </div>
            </template>
        </div>

        <form x-show="view === 'new'" x-cloak @submit.prevent="submit($event.target)">
            <button type="button" class="navlink mb-2 cursor-pointer" @click="view = 'list'"><i class="bx bx-arrow-back"></i>{{ __('Zurück') }}</button>
            <x-field name="title" :label="__('Titel')" required minlength="4" maxlength="160" />
            <x-field name="type" :label="__('Art')" :options="\App\Models\Feedback::typeLabels()" />
            <x-field name="board_id" :label="__('Board')" :options="$boards->pluck('name', 'id')->all()" />
            <x-field name="body" type="textarea" :label="__('Beschreibung')" required minlength="10" rows="5" />
            <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
            <button class="btn btn-primary" :disabled="loading">{{ __('Absenden') }}</button>
        </form>

        <div x-show="view === 'login'" x-cloak class="card p-4">
            <button type="button" class="navlink mb-2 cursor-pointer" @click="view = 'list'"><i class="bx bx-arrow-back"></i>{{ __('Zurück') }}</button>
            <form @submit.prevent="requestCode()" x-show="!codeSent">
                <label class="label">{{ __('E-Mail-Adresse') }}<input class="input mt-1" type="email" x-model="email" required autocomplete="email"></label>
                <button class="btn btn-primary mt-3">{{ __('Code anfordern') }}</button>
            </form>
            <form @submit.prevent="verify()" x-show="codeSent">
                <label class="label">{{ __('Code aus der E-Mail') }}<input class="input mt-1" x-model="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code"></label>
                <button class="btn btn-primary mt-3">{{ __('Anmelden') }}</button>
            </form>
        </div>
    </div>
@endsection
