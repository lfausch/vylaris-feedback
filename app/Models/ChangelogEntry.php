<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChangelogEntry extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'announced_at' => 'datetime'];
    }

    /** Nur veröffentlichte Einträge, deren Zeitpunkt erreicht ist. */
    public function scopeLive($query)
    {
        return $query->whereIn('status', ['published', 'scheduled'])->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return in_array($this->status, ['published', 'scheduled'], true) && $this->published_at && $this->published_at->lte(now());
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function feedback()
    {
        return $this->belongsToMany(Feedback::class, 'changelog_feedback');
    }

    public function roadmapItems()
    {
        return $this->belongsToMany(RoadmapItem::class, 'changelog_roadmap');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }
}
