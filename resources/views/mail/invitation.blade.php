<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $subject }}</title></head>
<body style="margin:0;padding:0;background:#f4f5f8;font-family:-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2433;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f8;"><tr><td align="center" style="padding:32px 12px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e4e7ee;border-radius:12px;">
        <tr><td style="height:6px;background:{{ $accent }};border-radius:12px 12px 0 0;font-size:0;line-height:0;">&nbsp;</td></tr>
        <tr><td style="padding:28px 32px 0;">
            @if($logo)<img src="{{ $message->embed($logo) }}" alt="{{ $company }}" height="40" style="display:block;height:40px;width:auto;border:0;">
            @else<div style="font-size:18px;font-weight:700;">{{ $company }}</div>@endif
        </td></tr>
        <tr><td style="padding:20px 32px 0;font-size:15px;line-height:1.6;">
            @foreach($paragraphs as $paragraph)<p style="margin:0 0 16px;white-space:pre-line;">{{ $paragraph }}</p>@endforeach
        </td></tr>
        <tr><td style="padding:8px 32px 24px;">
            <table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="background:{{ $accent }};border-radius:8px;">
                <a href="{{ $link }}" style="display:inline-block;padding:13px 28px;font-size:15px;font-weight:600;color:#ffffff;text-decoration:none;">{{ __('Zur Umfrage') }}</a>
            </td></tr></table>
            <p style="margin:16px 0 0;font-size:12px;color:#6b7280;line-height:1.5;">{{ __('Falls der Button nicht funktioniert, kopieren Sie diese Adresse in den Browser:') }}<br><a href="{{ $link }}" style="color:#6b7280;word-break:break-all;">{{ $link }}</a></p>
        </td></tr>
        <tr><td style="padding:18px 32px 24px;border-top:1px solid #e4e7ee;font-size:12px;color:#6b7280;line-height:1.5;">
            {{ __('Sie erhalten diese E-Mail, weil Sie kürzlich Kontakt mit :firma hatten.', ['firma' => $company]) }}<br>
            <a href="{{ $optout }}" style="color:#6b7280;">{{ __('Keine Umfragen mehr erhalten') }}</a>
        </td></tr>
    </table>
</td></tr></table>
</body>
</html>
