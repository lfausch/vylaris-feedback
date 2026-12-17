<?php

namespace App\Support;

class Labels
{
    /** Protokollschlüssel wie «survey.updated» als lesbarer Text. */
    public static function audit(string $action): string
    {
        [$subject, $verb] = array_pad(explode('.', $action, 2), 2, '');
        $subjects = ['member' => __('Mitglied'), 'organization' => __('Organisation'), 'permissions' => __('Rechte'), 'project' => __('Projekt'), 'settings' => __('Einstellungen'),
            'token' => __('API-Schlüssel'), 'update' => __('Update'), 'user' => __('Benutzer'), 'webhook' => __('Webhook'), 'survey' => __('Umfrage')];
        $verbs = ['created' => __('erstellt'), 'updated' => __('geändert'), 'saved' => __('gespeichert'), 'deleted' => __('gelöscht'), 'removed' => __('entfernt'),
            'started' => __('gestartet'), 'exported' => __('exportiert'), 'member_added' => __('Mitglied hinzugefügt'), 'member_removed' => __('Mitglied entfernt'), 'invited' => __('Einladungen verschickt')];

        return isset($subjects[$subject], $verbs[$verb]) ? $subjects[$subject].': '.$verbs[$verb] : $action;
    }
}
