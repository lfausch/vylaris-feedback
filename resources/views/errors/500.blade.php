<x-errors.layout code="500" icon="bx-error-circle" :heading="__('Da ist etwas schiefgelaufen')" :text="__('Auf dem Server ist ein Fehler aufgetreten. Deine Daten sind nicht verloren. Versuche es erneut. Bleibt der Fehler, sieht die Administration unter storage/logs nach.')">
    <x-slot:actions><a class="btn btn-primary" href="{{ url()->current() }}"><i class="bx bx-refresh" aria-hidden="true"></i>{{ __('Seite neu laden') }}</a></x-slot:actions>
</x-errors.layout>
