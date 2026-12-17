# API und Webhooks

## Öffentliche API (ohne Token)

`GET /api/public/{projekt}/feedback | roadmap | changelog`

Nur für öffentliche Projekte. Aufrufe aus dem Browser sind nur von den erlaubten Domains möglich (CORS).

## API mit Token

Token unter Projekt → Integrationen erzeugen (wird nur einmal angezeigt) und als `Authorization: Bearer <token>` senden.
Ein Token gilt für genau ein Projekt und verliert seine Gültigkeit, wenn die erstellende Person ihre Rechte verliert.
Grenze: 120 Anfragen pro Minute.

Basis: `/api/v1/projects/{projekt}`

| Methode | Pfad | Felder |
|---|---|---|
| GET | `/feedback` | Liste |
| POST | `/feedback` | `title`, `body`, optional `type`, `board_id`, `category_id` |
| GET | `/feedback/{nummer}` | mit öffentlichen Kommentaren |
| POST | `/feedback/{nummer}/comments` | `body` |
| POST | `/feedback/{nummer}/vote` | `voter` (Kennung im eigenen System; erneuter Aufruf zieht zurück) |
| GET | `/roadmap`, `/changelog`, `/meta` | `meta` liefert Boards, Kategorien, Status |

`POST` braucht einen Token mit Schreibzugriff.

```bash
curl -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
     -d title="Export als CSV" -d body="Wir brauchen die Daten im Monatsbericht." \
     https://feedback.example.com/api/v1/projects/produkt/feedback
```

## Webhooks

Ereignisse: `feedback.created`, `feedback.updated`, `feedback.voted`, `feedback.status_changed`, `comment.created`,
`roadmap.created`, `roadmap.updated`, `changelog.published`.

```json
{"event": "feedback.created", "project": "produkt", "created_at": "2026-01-01T12:00:00+00:00", "data": {}}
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
(nach 1, 5, 30 und 120 Minuten). Das Protokoll steht im Projekt unter «Integrationen».
Ziele in privaten Netzen sind gesperrt, ausser ein Superadministrator erlaubt sie in der Konfiguration.
