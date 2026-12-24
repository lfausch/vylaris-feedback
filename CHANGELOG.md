# Änderungen

## 3.1.0

Überarbeitete Oberfläche. Funktionen, API, Datenbank und Rechte bleiben unverändert.

- Rückmeldungen als Toasts (oben rechts, Fehler bleiben stehen, pausieren beim Darüberfahren).
- Eigener, per Tastatur bedienbarer Bestätigungsdialog statt des Browserdialogs.
- Befehlspalette mit Strg/Cmd + K: Umfragen, Auswertungen und Verwaltungsseiten direkt öffnen.
- Fehler stehen direkt am Feld, das erste fehlerhafte Feld wird fokussiert.
- Startseite mit Suche und Statusfilter, relative Zeitangaben (genaues Datum beim Darüberfahren).
- Eigene Fehlerseiten (403, 404, 419, 429, 500, 503), Hinweis bei fehlender Verbindung, Fortschrittsbalken beim Seitenwechsel.
- Buttons zeigen beim Absenden einen Ladezustand; Kopieren-Schaltflächen für Cron-Befehl und Schlüssel.
- Brotkrumen-Navigation, Sprunglink zum Inhalt, Tastaturbedienung für Menüs, Menü für Mobilgeräte.
- Animationen sind dezent und entfallen bei «Bewegung reduzieren».

## 3.0.0

**Achtung: Organisationen und Projekte entfallen. Vor dem Update die Datenbank sichern.** Details in [docs/UPDATE.md](docs/UPDATE.md).

- Es gibt nur noch Benutzer und Umfragen. Jeder Benutzer verwaltet alle Umfragen; Administratoren zusätzlich die Installation.
- Benutzer werden unter Verwaltung → Benutzer angelegt.
- Absendername, Antwortadresse, Logo und Farbe stehen in der Konfiguration.
- API-Adresse neu `/api/v1/surveys`.
- Konten ohne bisherigen Zugriff auf Umfragen werden beim Update gesperrt.
- Die Anmeldung über VylarisAuth legt keine Konten mehr an.

## 2.1.0

- Einladungen gehen sofort beim Verschicken raus, auch ohne Cronjob; Fehler des Mailservers werden angezeigt. Noch nicht verschickte Einladungen aus früheren Versionen werden nicht automatisch nachgesendet.
- Neue Einladungsmail mit Logo, Farbe und Button, dazu Vorschau und Testmail.
- Formular-Editor auf einer Seite mit automatischem Speichern; Vorschau des Formulars.
- Die Startseite zeigt alle Umfragen; die restliche Verwaltung ist eingeklappt.
- Kompaktere Auswertung mit Rücklaufquote.

## 2.0.0


**Achtung: Beim Update werden Feedback, Roadmap, Changelog und Anhänge samt Daten gelöscht.** Details in [docs/UPDATE.md](docs/UPDATE.md).

- VylarisFeedback ist jetzt ein reines Umfrage-Werkzeug: Formulare, Einladungen, Auswertung, API.
- Entfernt: Feedback-Boards, Stimmen, Kommentare, Moderation, Roadmap, Changelog, Widgets, GitHub-Anbindung, Benachrichtigungen, öffentliches Portal und Selbstregistrierung.
- Neu in der API: Umfragen, Ergebnisse, einzelne Antworten und Einladungsstand abrufen.
- Webhook-Ereignis `survey.response`; die bisherigen Ereignisse entfallen.
- Rollen: Projektadministrator, Projektmanager, Auswertung ansehen.

## 1.1.0

- Neu: Umfragen mit Formular-Editor, bedingten Fragen, Einladungen per Mail und API, öffentlichem Link, Auswertung, Excel- und CSV-Export und Alarm bei schlechten Bewertungen.
- Die Update-Seite erklärt die beiden Update-Kanäle.
- Nach der Anmeldung geht es zurück zur vorherigen Seite.
- Angefangene Beiträge und Kommentare bleiben als Entwurf im Browser erhalten.
- Filter wirken sofort, lassen sich zurücksetzen und stehen auf dem Handy über der Liste.
- Mehrere Beiträge lassen sich in der Verwaltung gemeinsam ändern und archivieren.
- Tastenkürzel: «/» zur Suche, Ctrl+Enter zum Absenden.
- Warnung vor ungespeicherten Änderungen, schliessbare Meldungen, einklappbarer Systembereich, lesbare Aktivitäten.

## 1.0.1

- Die installierte Version steht unten in der Verwaltungsnavigation.

## 1.0.0

Erste Version: Organisationen und Projekte, Feedback mit Abstimmungen und Kommentaren, Moderation, Roadmap, Changelog,
Widgets, API, Webhooks, Anmeldung per E-Mail-Link und OpenID Connect, GitHub-Anbindung, Statistiken, Suche,
vier Sprachen, Installer und Updater.
