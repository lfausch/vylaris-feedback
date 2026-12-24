# Architektur

Laravel 13, Blade, Tailwind 4, Alpine.js, Boxicons. MySQL/MariaDB, Warteschlange, Cache und Sitzungen in der Datenbank.

| Ort | Inhalt |
|---|---|
| `app/Models` | Datenmodell |
| `app/Support` | Einstellungen, Installer |
| `app/Services` | Fachlogik: Umfragen, Webhooks, Updater |
| `app/Http/Controllers` | Öffentliches Formular, API, Verwaltung (`Admin`) |
| `routes` | `web.php`, `api.php`, `console.php` |

## Rechte

Eine Installation gehört einer Firma; es gibt keine Mandanten. Jedes aktive Konto verwaltet alle Umfragen.
Administratoren (`users.is_superadmin`) verwalten zusätzlich Benutzer, Konfiguration, API & Webhooks und Updates.
Konten legt nur die Administration an; gesperrte Konten werden bei jeder Anfrage abgemeldet.

## Hintergrundarbeit

`schedule:run` (Cron oder Cron-URL) verarbeitet die Warteschlange (Einladungen, Alarme), wiederholt Webhooks und löscht
täglich nach den Aufbewahrungsfristen.

## Datenschutz

Anonyme Antworten werden ohne Verknüpfung zur Person und nur mit Datum gespeichert. Konten lassen sich exportieren und anonymisieren.

## Oberfläche

- Gestaltungswerte (Bewegung, Farben) sind CSS-Variablen in `resources/css/app.css`; Komponenten sind Klassen wie `.toast`, `.dialog`, `.palette`, `.banner`.
- `resources/js/ui.js` bündelt das Verhalten: Toasts, Bestätigungsdialog, Kopieren, Befehlspalette, Filter, Verbindungsstatus. Texte kommen übersetzt aus dem versteckten Element `#ui` (`components/ui.blade.php`), weil die CSP keine Inline-Skripte erlaubt. Die Daten der Befehlspalette stehen als JSON-Block im Layout.
- Blade-Komponenten: `field` (Label, Hinweis, Feldfehler), `empty`, `time`, `flash`, `dropdown`, `errors/layout`.
- Bewusst nicht umgesetzt: Skeleton-Platzhalter (Seiten werden serverseitig gerendert, nichts wird nachgeladen), Benachrichtigungscenter, Tour, Diagrammbibliothek.
