<?php

namespace App\Support;

class Labels
{
    /** Protokollschlüssel wie «survey.updated» als lesbarer Text. */
    public static function audit(string $action): string
    {
        [$subject, $verb] = array_pad(explode('.', $action, 2), 2, '');
        $subjects = ['settings' => __('Einstellungen'),
            'token' => __('API-Schlüssel'), 'update' => __('Update'), 'user' => __('Benutzer'), 'webhook' => __('Webhook'), 'survey' => __('Umfrage')];
        $verbs = ['created' => __('erstellt'), 'updated' => __('geändert'), 'saved' => __('gespeichert'), 'deleted' => __('gelöscht'),
            'started' => __('gestartet'), 'exported' => __('exportiert'), 'invited' => __('Einladungen verschickt')];

        return isset($subjects[$subject], $verbs[$verb]) ? $subjects[$subject].': '.$verbs[$verb] : $action;
    }
}
