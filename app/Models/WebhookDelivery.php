<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookDelivery extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['next_attempt_at' => 'datetime'];
    }

    public function webhook()
    {
        return $this->belongsTo(Webhook::class);
    }
}
