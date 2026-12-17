<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['secret' => 'encrypted', 'events' => 'array', 'active' => 'boolean'];
    }

    protected $hidden = ['secret'];

    public function deliveries()
    {
        return $this->hasMany(WebhookDelivery::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
