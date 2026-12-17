# Architektur

Laravel 13, Blade, Tailwind 4, Alpine.js, Boxicons. MySQL/MariaDB, Warteschlange, Cache und Sitzungen in der Datenbank.

| Ort | Inhalt |
|---|---|
| `app/Models` | Datenmodell; Umfragen hängen an einem Projekt |
| `app/Support` | Rechte (`Access`), Einstellungen, Installer |
| `app/Services` | Fachlogik: Umfragen, Webhooks, Updater |
| `app/Http/Controllers` | Öffentliches Formular, API, Verwaltung (`Admin`) |
| `routes` | `web.php`, `api.php`, `console.php` |

## Mandantentrennung

- Die Middleware `project` prüft den Zugriff; fremde Projekte liefern 404.
- Unterressourcen werden immer über das Projekt geladen, nie nur über eine globale ID.
- `tests/Feature/AccessTest.php` und `IntegrationTest.php` sichern dieses Verhalten ab.

## Rechte

Global: Superadministrator. Je Organisation: Administrator, Mitglied. Je Projekt: Projektadministrator, Projektmanager,
Auswertung ansehen. Die Rechte je Rolle sind pro Projekt anpassbar und werden serverseitig geprüft.

## Hintergrundarbeit

`schedule:run` (Cron oder Cron-URL) verarbeitet die Warteschlange (Einladungen, Alarme), wiederholt Webhooks und löscht
täglich nach den Aufbewahrungsfristen.

## Datenschutz

Anonyme Antworten werden ohne Verknüpfung zur Person und nur mit Datum gespeichert. Konten lassen sich exportieren und anonymisieren.
