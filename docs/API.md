# API und Webhooks

Token unter Projekt → API & Webhooks erzeugen (wird nur einmal angezeigt) und als `Authorization: Bearer <token>` senden.
Ein Token gilt für genau ein Projekt und hat höchstens die Rechte der Person, die ihn erstellt hat. Grenze: 120 Anfragen pro Minute.

Basis: `/api/v1/projects/{projekt}/surveys`

| Methode | Pfad | Inhalt | nötig |
|---|---|---|---|
| GET | `/` | alle Umfragen | Auswertungen ansehen |
| GET | `/{id}` | Fragen und öffentlicher Link | Auswertungen ansehen |
| GET | `/{id}/results` | Anzahl, Durchschnitt, NPS, Verteilung und Texte je Frage | Auswertungen ansehen |
| GET | `/{id}/responses` | einzelne Antworten; `since`, `reference`, `page`, `per_page` (max. 100) | Auswertungen ansehen |
| GET | `/{id}/invitations` | Stand der Einladungen; `reference`, `email`, `page`, `per_page` | Umfragen verwalten |
| POST | `/{id}/invitations` | Umfrage auslösen | Umfragen verwalten, Schreibzugriff |

## Umfrage auslösen

Felder: `email`, optional `name`, `reference` (z. B. Ticketnummer), `delay_hours` (0 bis 720).

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
     -d email=anna@example.com -d name=Anna -d reference=T-7 -d delay_hours=24 \
     https://feedback.example.com/api/v1/projects/kunden/surveys/1/invitations
```

Antwort `201` mit `{"data": {"invited": true, "id": 12}}`. Wird nicht eingeladen, kommt `200` mit `invited: false` und dem Grund:
`optout` (abgemeldet), `recent` (kürzlich eingeladen) oder `invalid`. Ist die Umfrage nicht aktiv, kommt `409`.

## Ergebnisse abrufen

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
     "https://feedback.example.com/api/v1/projects/kunden/surveys/1/responses?since=2026-01-01"
```

Bei anonymen Umfragen enthalten die Antworten keine Person, nur das Datum, und lassen sich nicht nach Referenz filtern.

## Webhooks

Ereignis: `survey.response`, sobald jemand eine Umfrage ausgefüllt hat. `data` enthält die Umfrage (`survey`) und die Antwort
im selben Format wie bei `/responses`. Bei anonymen Umfragen ist `contact` leer und `created_at` nur ein Datum.

```json
{"event": "survey.response", "project": "kunden", "created_at": "2026-01-01T12:00:00+00:00",
 "data": {"survey": {"id": 1, "title": "Kundenzufriedenheit"}, "response_id": 7, "created_at": "2026-01-01T12:00:00+00:00",
          "poor_rating": false, "contact": {"name": "Anna", "email": "anna@example.com", "reference": "T-7"},
          "answers": [{"question_id": 1, "label": "Wie zufrieden waren Sie insgesamt?", "value": "5"}]}}
```

Header: `X-VF-Event`, `X-VF-Delivery` (eindeutig je Zustellung), `X-VF-Timestamp`, `X-VF-Signature`.

Prüfung:

```php
$body = file_get_contents('php://input');
$expected = 'sha256='.hash_hmac('sha256', $_SERVER['HTTP_X_VF_TIMESTAMP'].'.'.$body, $secret);
if (! hash_equals($expected, $_SERVER['HTTP_X_VF_SIGNATURE'])) {
    http_response_code(401);
    exit;
}
```

Eine Zustellung gilt bei einer 2xx-Antwort als erfolgreich. Sonst folgen bis zu vier Wiederholungen
(nach 1, 5, 30 und 120 Minuten). Das Protokoll steht im Projekt unter «API & Webhooks».
Ziele in privaten Netzen sind gesperrt, ausser ein Superadministrator erlaubt sie in der Konfiguration.
