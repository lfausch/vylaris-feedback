<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyQuestion extends Model
{
    public const TYPES = ['stars', 'nps', 'single', 'multi', 'yesno', 'text', 'textarea'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['options' => 'array', 'required' => 'boolean'];
    }

    public static function typeLabels(): array
    {
        return [
            'stars' => __('Sterne (1 bis 5)'), 'nps' => __('Skala 0 bis 10'), 'single' => __('Einfachauswahl'), 'multi' => __('Mehrfachauswahl'),
            'yesno' => __('Ja oder Nein'), 'text' => __('Kurzer Text'), 'textarea' => __('Langer Text'),
        ];
    }

    /** Mögliche Antworten als Wert => Beschriftung; leer bei Freitext. */
    public function choices(): array
    {
        return match ($this->type) {
            'stars' => array_combine(range(1, 5), range(1, 5)),
            'nps' => array_combine(range(0, 10), range(0, 10)),
            'yesno' => ['yes' => __('Ja'), 'no' => __('Nein')],
            'single', 'multi' => array_combine($this->options ?? [], $this->options ?? []),
            default => [],
        };
    }
}
