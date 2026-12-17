# Installation

## 1. Dateien bereitstellen

1. Unter «Releases» das Archiv `vylaris-feedback-<version>.zip` herunterladen (nicht den Quellcode-Download).
2. Auf dem Server entpacken. Das Archiv enthält `vendor` und die gebauten Assets.
3. Den Dokumentstamm der Domain auf den Unterordner `public` setzen.
   Ist das nicht möglich, leitet die `.htaccess` im Hauptordner auf `public` um (nur Apache).
4. `storage` und `bootstrap/cache` müssen für PHP beschreibbar sein.

## 2. Datenbank

Eine leere MySQL- oder MariaDB-Datenbank mit eigenem Benutzer anlegen.

## 3. Installer

`https://deine-domain/setup.php` aufrufen. Der Installer prüft die Voraussetzungen, schreibt `.env`, legt die Tabellen,
das Administratorkonto, die erste Organisation und auf Wunsch das erste Projekt an. Danach ist er gesperrt
(`storage/installed.lock`).

## 4. Cron

Ohne Cron werden keine E-Mails und Webhooks verarbeitet und geplante Einträge nicht veröffentlicht.
Die fertigen Zeilen stehen unter Verwaltung → System → Status.

- Befehl, jede Minute: `php /pfad/zur/app/artisan schedule:run`
- oder URL, jede Minute: `https://deine-domain/cron/<token>`

## 5. E-Mail

Unter Verwaltung → System → Konfiguration SMTP eintragen und eine Testnachricht senden.
Die Anmeldung per E-Mail-Link funktioniert nur mit funktionierendem Versand.

## Plesk

1. Domain anlegen, PHP 8.3 wählen, Dokumentstamm auf `<ordner>/public` setzen.
2. Archiv im Dateimanager hochladen und entpacken.
3. Datenbank unter «Datenbanken» anlegen, SSL-Zertifikat (Let's Encrypt) aktivieren.
4. `/setup.php` aufrufen.
5. «Geplante Aufgaben» → Typ «URL abrufen», Intervall jede Minute, Cron-URL aus dem Systemstatus.

## Anmeldung mit VylarisAuth (optional)

Unter Konfiguration Issuer, Client-ID und Client-Secret eintragen und die angezeigte Redirect-URI beim Anbieter hinterlegen.
Jeder Anbieter mit OpenID Connect (Authorization Code mit PKCE) ist verwendbar.

## GitHub (optional)

Je Projekt unter «Integrationen» Repository und Token eintragen und den angezeigten Webhook in GitHub hinterlegen.

## Sicherung

Zu sichern sind die Datenbank, `.env` (enthält `APP_KEY`; ohne ihn sind gespeicherte Geheimnisse nicht lesbar) und `storage/app`.
