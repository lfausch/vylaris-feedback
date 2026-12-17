<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'is_closed' => 'boolean', 'is_done' => 'boolean', 'active' => 'boolean'];
    }

    public function feedback()
    {
        return $this->hasMany(Feedback::class);
    }
}
