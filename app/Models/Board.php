<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Board extends Model
{
    protected $guarded = ['id'];

    public function feedback()
    {
        return $this->hasMany(Feedback::class);
    }
}
