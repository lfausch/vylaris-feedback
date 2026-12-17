<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Survey extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['anonymous' => 'boolean', 'public_link' => 'boolean'];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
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

    /** Firmenname in Mail und Formular. */
    public function company(): string
    {
        $organization = $this->project->organization;

        return $organization->survey_sender_name ?: $organization->name;
    }
}
