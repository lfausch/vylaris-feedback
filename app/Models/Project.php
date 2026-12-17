<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $guarded = ['id'];

    public const DEFAULT_SETTINGS = [
        'login_required_to_view' => false,
        'anonymous_voting' => false,
        'voting_enabled' => true,
        'voting_closed_locked' => true,
        'comments_enabled' => true,
        'moderate_feedback' => false,
        'guest_feedback' => false,
        'attachments_enabled' => true,
        'allowed_domains' => [],
        'notify_team_new_feedback' => true,
        'show_vylaris_branding' => true,
    ];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function setting(string $key): mixed
    {
        return $this->settings[$key] ?? self::DEFAULT_SETTINGS[$key] ?? null;
    }

    public function isPublic(): bool
    {
        return $this->visibility === 'public';
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class);
    }

    public function members()
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function rolePermissions()
    {
        return $this->hasMany(RolePermission::class);
    }

    public function boards()
    {
        return $this->hasMany(Board::class)->orderBy('position')->orderBy('id');
    }

    public function categories()
    {
        return $this->hasMany(Category::class)->orderBy('position')->orderBy('id');
    }

    public function statuses()
    {
        return $this->hasMany(Status::class)->orderBy('position')->orderBy('id');
    }

    public function tags()
    {
        return $this->hasMany(Tag::class)->orderBy('name');
    }

    public function feedback()
    {
        return $this->hasMany(Feedback::class);
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function roadmapColumns()
    {
        return $this->hasMany(RoadmapColumn::class)->orderBy('position')->orderBy('id');
    }

    public function roadmapItems()
    {
        return $this->hasMany(RoadmapItem::class);
    }

    public function changelogEntries()
    {
        return $this->hasMany(ChangelogEntry::class);
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }

    public function webhooks()
    {
        return $this->hasMany(Webhook::class);
    }

    public function integrations()
    {
        return $this->hasMany(Integration::class);
    }

    public function apiTokens()
    {
        return $this->hasMany(ApiToken::class);
    }

    public function integration(string $type): ?Integration
    {
        return $this->integrations()->where('type', $type)->where('active', true)->first();
    }
}
