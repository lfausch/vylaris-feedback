<x-errors.layout code="419" icon="bx-time-five" :heading="__('Sitzung abgelaufen')" :text="__('Du warst zu lange inaktiv oder die Seite war zu lange offen. Lade sie neu und versuche es nochmals. Eingaben in diesem Formular sind eventuell verloren gegangen.')">
    <x-slot:actions><a class="btn btn-primary" href="{{ url()->current() }}"><i class="bx bx-refresh" aria-hidden="true"></i>{{ __('Seite neu laden') }}</a><a class="btn" href="{{ route('login') }}">{{ __('Zur Anmeldung') }}</a></x-slot:actions>
</x-errors.layout>
