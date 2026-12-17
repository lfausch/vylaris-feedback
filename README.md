# VylarisFeedback

Selbst hostbare Umfrage- und Feedback-Formulare mit Einladungen, Auswertung und API.
Lizenz: [AGPL-3.0](LICENSE).

## Funktionen

- Formular-Editor mit mehreren Fragetypen und bedingten Fragen
- Einladungen per Mail (von Hand oder per API) und öffentlicher Link
- Auswertung mit Excel- und CSV-Export, Alarm bei schlechten Bewertungen, wahlweise anonym
- API mit Zugriffstoken: Umfragen auslösen und Ergebnisse abrufen; signierte Webhooks
- Mehrere Benutzer: alle arbeiten an denselben Umfragen, Administratoren verwalten die Installation
- Anmeldung per E-Mail-Link, Passwort oder OpenID Connect (VylarisAuth), Audit-Log
- Deutsch, Englisch, Französisch, Italienisch; helles und dunkles Design; White Label
- Web-Installer und Updater, lauffähig auf gewöhnlichem PHP-Hosting

## Voraussetzungen

PHP 8.3 oder neuer (mit `pdo_mysql`, `mbstring`, `intl`, `zip`, `curl`, `fileinfo`, `openssl`), MySQL 8 oder MariaDB 10.6+.
Node, Docker oder dauerhaft laufende Prozesse sind auf dem Server nicht nötig.

## Dokumentation

- [Installation](docs/INSTALL.md)
- [Updates und Releases](docs/UPDATE.md)
- [Umfragen](docs/UMFRAGEN.md)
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
