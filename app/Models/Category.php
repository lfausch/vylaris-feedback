<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $guarded = ['id'];

    public function feedback()
    {
        return $this->hasMany(Feedback::class);
    }
}
