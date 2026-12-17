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
}
