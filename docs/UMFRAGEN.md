# Umfragen

Die Startseite zeigt alle **Umfragen**. Verwalten dürfen Projektadministratoren und Projektmanager (Recht «Umfragen verwalten»);
die Rolle «Auswertung ansehen» sieht und exportiert nur Ergebnisse.

## Ablauf

1. Auf der Startseite Titel eingeben und anlegen, am einfachsten mit der Vorlage «Kundenzufriedenheit».
2. **Formular:** Fragen direkt bearbeiten, Änderungen werden automatisch gespeichert. Mit «Vorschau» prüfen.
3. **Versenden:** Adressen eingeben und verschicken, eine Testmail an dich selbst senden oder den öffentlichen Link teilen.
4. **Auswertung:** ansehen oder als Excel und CSV herunterladen.

Absendername und Antwortadresse stehen unter Verwaltung → Firma & Absender.

## Versand

Der SMTP-Server wird unter Verwaltung → Konfiguration eingetragen. Bis zu zehn Einladungen gehen direkt beim Klick raus,
grössere Mengen unmittelbar danach. Geplante Einladungen und Wiederholungen übernimmt der Cronjob; läuft er nicht,
werden sie erst nach dem nächsten Seitenaufruf verschickt. Nach drei Fehlversuchen steht «Versand fehlgeschlagen» mit dem Grund.
Landen Mails im Spam, braucht die Absenderdomain SPF, DKIM und DMARC.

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
