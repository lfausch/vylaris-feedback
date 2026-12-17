# Umfragen

Verwaltung → Projekt → **Umfragen**. Verwalten dürfen Projektadministratoren und Projektmanager (Recht «Umfragen verwalten»);
die Rolle «Auswertung ansehen» sieht und exportiert nur Ergebnisse.

## Ablauf

1. Umfrage anlegen, am einfachsten mit der Vorlage «Kundenzufriedenheit».
2. Fragen anpassen: Sterne, Skala 0 bis 10, Einfach- und Mehrfachauswahl, Ja/Nein, kurzer und langer Text.
   Eine Frage kann abhängig von einer früheren Antwort erscheinen.
3. Status auf **Aktiv** setzen.
4. Einladen: Adressen eingeben (sofort oder geplant), per API, oder den öffentlichen Link teilen.

Absendername und Antwortadresse stehen unter Verwaltung → Organisationen. Der Versand nutzt den
SMTP-Server der Installation und läuft über den Cronjob.

## API

    POST /api/v1/projects/{projekt}/surveys/{id}/invitations
    Authorization: Bearer TOKEN

    {"email":"anna@example.com","name":"Anna Muster","reference":"T-1001","delay_hours":24}

`GET /api/v1/projects/{projekt}/surveys` liefert die IDs, Ergebnisse lassen sich ebenfalls abrufen ([API](API.md)). Nötig ist ein Token mit Schreibrecht.
Antwort 201 bei neuer Einladung, sonst 200 mit `reason`: `recent` (Sperrfrist), `optout`, `invalid`.

## Datenschutz

- Anonyme Umfragen speichern bei der Antwort keine Verknüpfung zur Person und nur das Datum.
  Bei sehr wenigen Antworten sind Rückschlüsse trotzdem möglich.
- Jede Einladung enthält einen Abmeldelink. Er gilt für alle Umfragen der Organisation.
- Einladungen und Antworten lassen sich einzeln oder mit der ganzen Umfrage löschen. Es gibt keine automatische Löschfrist.
- Ob du Kunden anschreiben darfst, klärst du vorab, und du erwähnst die Umfragen in der Datenschutzerklärung.
