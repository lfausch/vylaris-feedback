<?php

namespace App\Models;

use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;

class Survey extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['anonymous' => 'boolean', 'public_link' => 'boolean'];
    }

    public function questions()
    {
        return $this->hasMany(SurveyQuestion::class)->orderBy('position')->orderBy('id');
    }

    public function invitations()
    {
        return $this->hasMany(SurveyInvitation::class);
    }

    public function responses()
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** Absendername in Mail und Formular. */
    public function company(): string
    {
        return Settings::get('company.name') ?: Settings::get('app.name');
    }
}
