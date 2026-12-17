<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeedbackVote extends Model
{
    protected $table = 'feedback_votes';

    protected $guarded = ['id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
