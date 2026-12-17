<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeedbackHistory extends Model
{
    protected $table = 'feedback_history';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['public' => 'boolean', 'created_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
