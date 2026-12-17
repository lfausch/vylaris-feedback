<x-layout :title="__('Benachrichtigungen')">
    <div class="mx-auto max-w-2xl">
        <div class="mb-5 flex items-center justify-between"><h1 class="h1">{{ __('Benachrichtigungen') }}</h1><form method="post" action="{{ route('notifications.read') }}">@csrf<button class="btn btn-sm">{{ __('Alle als gelesen markieren') }}</button></form></div>
        @forelse($items as $n)
            <a href="{{ route('notifications.open', $n->id) }}" class="card mb-2 flex gap-3 p-4 hover:border-accent {{ $n->read_at ? 'opacity-70' : '' }}">
                <span class="dot mt-2 {{ $n->read_at ? 'bg-line' : 'bg-accent' }}"></span>
                <span><span class="block font-semibold">{{ \App\Services\Notifier::eventLabels()[$n->data['event']] ?? $n->data['event'] }}</span><span class="block text-sm">{{ $n->data['subject'] }}</span><span class="hint">{{ $n->data['project'] }} · {{ $n->created_at->diffForHumans() }}</span></span>
            </a>
        @empty
            <x-empty icon="bx-bell"><p>{{ __('Nichts Neues.') }}</p></x-empty>
        @endforelse
        {{ $items->links() }}
    </div>
</x-layout>
