<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoadmapItem extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function column()
    {
        return $this->belongsTo(RoadmapColumn::class, 'roadmap_column_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function feedback()
    {
        return $this->belongsToMany(Feedback::class, 'roadmap_feedback');
    }

    public function changelogEntries()
    {
        return $this->belongsToMany(ChangelogEntry::class, 'changelog_roadmap');
    }
}
