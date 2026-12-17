{!! implode("\n\n", $paragraphs) !!}

{!! __('Zur Umfrage') !!}:
{!! $link !!}

--
{!! __('Sie erhalten diese E-Mail, weil Sie kürzlich Kontakt mit :firma hatten.', ['firma' => $company]) !!}
{!! __('Keine Umfragen mehr erhalten') !!}: {!! $optout !!}
