<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Feedback extends Model
{
    use SoftDeletes;

    protected $table = 'feedback';

    protected $guarded = ['id'];

    public const TYPES = ['feature', 'bug', 'improvement', 'general', 'question', 'other'];

    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    protected function casts(): array
    {
        return ['approved' => 'boolean', 'archived_at' => 'datetime', 'completed_at' => 'datetime', 'last_activity_at' => 'datetime'];
    }

    public static function typeLabels(): array
    {
        return [
            'feature' => __('Feature Request'), 'bug' => __('Fehlerbericht'), 'improvement' => __('Verbesserungsvorschlag'),
            'general' => __('Allgemeines Feedback'), 'question' => __('Frage'), 'other' => __('Sonstiges'),
        ];
    }

    public static function priorityLabels(): array
    {
        return ['low' => __('Niedrig'), 'medium' => __('Mittel'), 'high' => __('Hoch'), 'urgent' => __('Dringend')];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function board()
    {
        return $this->belongsTo(Board::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function status()
    {
        return $this->belongsTo(Status::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'feedback_tag');
    }

    public function votes()
    {
        return $this->hasMany(FeedbackVote::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function history()
    {
        return $this->hasMany(FeedbackHistory::class)->orderByDesc('id');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }

    public function mergedInto()
    {
        return $this->belongsTo(Feedback::class, 'merged_into_id');
    }

    public function roadmapItems()
    {
        return $this->belongsToMany(RoadmapItem::class, 'roadmap_feedback');
    }

    public function changelogEntries()
    {
        return $this->belongsToMany(ChangelogEntry::class, 'changelog_feedback');
    }
}
