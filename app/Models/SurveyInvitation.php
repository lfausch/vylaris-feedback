<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyInvitation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['send_at' => 'datetime', 'sent_at' => 'datetime', 'failed_at' => 'datetime', 'responded_at' => 'datetime'];
    }

    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }
}
