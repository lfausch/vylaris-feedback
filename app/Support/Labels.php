<?php

namespace App\Support;

class Labels
{
    /** @return array<string, array{0:string,1:string}> */
    public static function changelog(): array
    {
        return [
            'feature' => [__('Neue Funktionen'), '#8b5cf6'], 'improvement' => [__('Verbesserungen'), '#0ea5e9'], 'fix' => [__('Fehlerbehebungen'), '#22c55e'],
            'security' => [__('Sicherheit'), '#ef4444'], 'other' => [__('Sonstiges'), '#64748b'],
        ];
    }

    /** Protokollschlüssel wie «feedback.updated» als lesbarer Text. */
    public static function audit(string $action): string
    {
        [$subject, $verb] = array_pad(explode('.', $action, 2), 2, '');
        $subjects = ['feedback' => __('Feedback'), 'comment' => __('Kommentar'), 'vote' => __('Stimme'), 'roadmap' => __('Roadmap'), 'changelog' => __('Changelog'),
            'file' => __('Datei'), 'github' => __('GitHub'), 'member' => __('Mitglied'), 'organization' => __('Organisation'), 'permissions' => __('Rechte'), 'project' => __('Projekt'),
            'settings' => __('Einstellungen'), 'token' => __('API-Schlüssel'), 'update' => __('Update'), 'user' => __('Benutzer'), 'webhook' => __('Webhook'),
            'category' => __('Kategorie'), 'status' => __('Status'), 'board' => __('Board'), 'column' => __('Spalte'), 'survey' => __('Umfrage')];
        $verbs = ['created' => __('erstellt'), 'updated' => __('geändert'), 'saved' => __('gespeichert'), 'deleted' => __('gelöscht'), 'removed' => __('entfernt'), 'merged' => __('zusammengeführt'),
            'approve' => __('freigegeben'), 'archive' => __('archiviert'), 'restore' => __('wiederhergestellt'), 'bulk' => __('gemeinsam geändert'), 'hidden' => __('ausgeblendet'), 'shown' => __('eingeblendet'),
            'published' => __('veröffentlicht'), 'draft' => __('als Entwurf gespeichert'), 'scheduled' => __('geplant'), 'started' => __('gestartet'), 'exported' => __('exportiert'),
            'member_added' => __('Mitglied hinzugefügt'), 'member_removed' => __('Mitglied entfernt'), 'invited' => __('Einladungen verschickt'), 'github' => __('GitHub-Issue erstellt')];

        return isset($subjects[$subject], $verbs[$verb]) ? $subjects[$subject].': '.$verbs[$verb] : $action;
    }
}
