<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Integration extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['config' => 'encrypted:array', 'active' => 'boolean'];
    }

    protected $hidden = ['config'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
