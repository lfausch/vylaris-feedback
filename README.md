# VylarisFeedback

Selbst hostbare Plattform für Produktfeedback, Feature Requests, Fehlerberichte, Roadmap und Changelog.
Lizenz: [AGPL-3.0](LICENSE).

## Funktionen

- Mehrere Organisationen mit strikter Datentrennung, beliebig viele Projekte je Organisation
- Feedback mit Boards, Kategorien, eigenen Status, Stimmen, Kommentaren, Anhängen und internen Notizen
- Duplikatvorschläge beim Schreiben, Zusammenführen, Moderation und Meldungen
- Öffentliche oder private Projekte, Rollen und Rechte je Projekt
- Roadmap (Kanban, Liste, Zeitachse) und Changelog mit Entwürfen, Planung und RSS
- Umfragen mit Einladungen per Mail und API, Auswertung und Export
- Widgets für fremde Seiten, API mit Zugriffstoken, signierte Webhooks
- Anmeldung per E-Mail-Link, Passwort oder OpenID Connect (VylarisAuth)
- GitHub-Anbindung, Statistiken, globale Suche, Audit-Log
- Deutsch, Englisch, Französisch, Italienisch; helles und dunkles Design; White Label
- Web-Installer und Updater, lauffähig auf gewöhnlichem PHP-Hosting

## Voraussetzungen

PHP 8.3 oder neuer (mit `pdo_mysql`, `mbstring`, `intl`, `zip`, `curl`, `fileinfo`, `openssl`), MySQL 8 oder MariaDB 10.6+.
Node, Docker oder dauerhaft laufende Prozesse sind auf dem Server nicht nötig.

## Dokumentation

- [Installation](docs/INSTALL.md)
- [Updates und Releases](docs/UPDATE.md)
- [Umfragen](docs/UMFRAGEN.md)
- [Widgets](docs/WIDGETS.md)
- [API und Webhooks](docs/API.md)
- [Architektur](docs/ARCHITECTURE.md)

## Entwicklung

```bash
composer install && npm ci && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan serve
php artisan test
```

Für ein erstes Administratorkonto lokal `/setup.php` mit einer MySQL-Datenbank verwenden.
