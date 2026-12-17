# Architektur

Laravel 13, Blade, Tailwind 4, Alpine.js, Boxicons. MySQL/MariaDB, Warteschlange, Cache und Sitzungen in der Datenbank.

| Ort | Inhalt |
|---|---|
| `app/Models` | Datenmodell; fast alle Datensätze hängen an einem Projekt |
| `app/Support` | Rechte (`Access`), Sichtbarkeit (`Visibility`), Einstellungen, Installer |
| `app/Services` | Fachlogik: Feedback, Stimmen, Kommentare, Webhooks, Benachrichtigungen, Updater |
| `app/Http/Controllers` | Portal, Widgets (`Embed`), API, Verwaltung (`Admin`) |
| `routes` | `web.php`, `api.php`, `console.php` |

## Mandantentrennung

- Die Middleware `project` prüft den Zugriff; fremde Projekte liefern 404.
- Unterressourcen werden immer über die Beziehung des Projekts geladen, nie über eine globale ID.
- Referenzen in Formularen werden gegen das Projekt geprüft.
- `tests/Feature/TenancyTest.php` sichert dieses Verhalten ab. Neue Ressourcen dort ergänzen.

## Rechte

Global: Superadministrator. Je Organisation: Administrator, Mitglied. Je Projekt: Administrator, Manager, Moderator,
Entwickler, Community-Mitglied, Leser. Die Rechte je Rolle sind pro Projekt anpassbar und werden serverseitig geprüft.

## Sichtbarkeit

Interne Notizen, ausgeblendete Kommentare, ungeprüfte Beiträge und private Boards oder Roadmap-Einträge erreichen
weder Portal, Widgets, Suche, API noch Webhooks, sofern die Person kein Recht darauf hat.

## Hintergrundarbeit

`schedule:run` (Cron oder Cron-URL) verarbeitet die Warteschlange, veröffentlicht geplante Einträge,
wiederholt Webhooks und löscht täglich nach den Aufbewahrungsfristen.

## Datenschutz

Für anonyme Stimmen wird keine IP-Adresse gespeichert, nur ein HMAC. Konten lassen sich exportieren und anonymisieren.

## Erweiterungen

Weitere Dienste (VylarisChat, Tasks, Deploy) lassen sich über Webhooks, API und die Tabelle `integrations` anbinden.
