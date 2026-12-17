<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyResponse extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'low' => 'boolean', 'created_at' => 'datetime'];
    }

    public function invitation()
    {
        return $this->belongsTo(SurveyInvitation::class, 'invitation_id');
    }
}
