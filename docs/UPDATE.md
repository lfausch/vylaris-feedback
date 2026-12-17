# Updates und Releases

## Update einer Installation

Verwaltung → System → Updates: Kanal **Stable** oder **Beta** wählen, suchen, installieren.
Der Beta-Kanal erhält auch alle Stable-Releases; angeboten wird jeweils die höchste Version.
Der Updater sichert die bisherigen Dateien und die Datenbank nach `storage/app/backups`, schaltet den Wartungsmodus ein,
kopiert die neue Version, führt die Migrationen aus und stellt bei einem Fehler die Dateien wieder her.
`.env` und `storage` bleiben unberührt. Bei privatem Repository ein GitHub-Token mit Leserecht eintragen.

Manuell: Archiv über die Installation entpacken (`.env` und `storage` behalten), danach auf der Update-Seite
«Datenbank aktualisieren» wählen oder `php artisan migrate --force` ausführen.

## Auf 3.0

3.0 kennt keine Organisationen und Projekte mehr. **Vorher die Datenbank sichern, der Schritt lässt sich nicht rückgängig machen.**

- Umfragen, Antworten, Einladungen, Abmeldungen und API-Token bleiben.
- Jeder aktive Benutzer sieht und bearbeitet alle Umfragen, auch wer vorher nur Ergebnisse ansehen durfte.
- Konten ohne bisherigen Zugriff auf Umfragen werden gesperrt. Entsperren unter Verwaltung → Benutzer.
- Administratoren sind die bisherigen Superadministratoren.
- Absendername, Antwortadresse, Logo, Farbe und Sprache werden aus dem ersten Projekt mit Umfragen in die Konfiguration übernommen.
- Die API-Adresse ändert sich von `/api/v1/projects/{projekt}/surveys` zu `/api/v1/surveys`. Anbindungen anpassen.
- Webhooks liefern kein Feld `project` mehr. Gab es mehrere Projekte, werden sie deaktiviert.

## Von 1.x auf 2.0

2.0 enthält nur noch die Umfragen. **Feedback, Roadmap, Changelog, Anhänge, Widgets und GitHub-Anbindung werden beim Update
samt Daten gelöscht.** Vorher die Datenbank sichern (der Updater legt bei MySQL/MariaDB selbst eine Kopie in `storage/app/backups` ab;
Anhänge aus `storage/app/private/attachments` bei Bedarf von Hand kopieren).

- Umfragen, Antworten, Einladungen, Benutzer, Organisationen, Projekte und API-Token bleiben.
- Moderatoren und Entwickler erhalten die Rolle «Auswertung ansehen»; Community-Mitglieder und Leser verlieren den Zugriff.
- Angepasste Rechte je Rolle werden zurückgesetzt.
- Webhooks werden auf `survey.response` umgestellt und deaktiviert. Ziel prüfen und wieder einschalten.

## Release-Ablauf

Branches: `canary` (Entwicklung) → `beta` → `main`. Alle Workflows werden von Hand gestartet (GitHub → Actions).

| Workflow | Wirkung |
|---|---|
| Beta-Release | führt `canary` in `beta` zusammen und veröffentlicht `X.Y.Z-beta.N` |
| Stable-Release | führt `beta` in `main` zusammen und veröffentlicht `X.Y.Z` |
| Beta-Bypass | führt `canary` direkt in `main` zusammen und veröffentlicht `X.Y.Z` |

Die Datei `VERSION` auf `canary` enthält die nächste Version ohne Zusatz. Nach einem Stable-Release muss sie erhöht werden,
sonst brechen die Workflows ab. Archiv lokal bauen: `scripts/build-release.sh 1.0.0-beta.1`.

## Migrationen

Schemaänderungen erfolgen nur über neue Dateien in `database/migrations`. Veröffentlichte Migrationen nicht ändern.
