<x-errors.layout code="503" icon="bx-wrench" :heading="__('Wartungsarbeiten')" :text="__('Die Plattform wird gerade aktualisiert und ist gleich wieder da. Meist dauert das weniger als eine Minute.')">
    <x-slot:actions><a class="btn btn-primary" href="{{ url()->current() }}"><i class="bx bx-refresh" aria-hidden="true"></i>{{ __('Seite neu laden') }}</a></x-slot:actions>
</x-errors.layout>
