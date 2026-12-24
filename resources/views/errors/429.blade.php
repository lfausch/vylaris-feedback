<x-errors.layout code="429" icon="bx-timer" :heading="__('Zu viele Anfragen')" :text="__('Du hast in kurzer Zeit zu viele Anfragen gesendet. Warte einen Moment und versuche es dann erneut.')">
    <x-slot:actions><a class="btn btn-primary" href="{{ url()->current() }}"><i class="bx bx-refresh" aria-hidden="true"></i>{{ __('Seite neu laden') }}</a></x-slot:actions>
</x-errors.layout>
