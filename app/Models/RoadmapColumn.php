<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoadmapColumn extends Model
{
    protected $guarded = ['id'];

    public function items()
    {
        return $this->hasMany(RoadmapItem::class);
    }
}
