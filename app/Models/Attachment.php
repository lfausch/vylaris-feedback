<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    protected $guarded = ['id'];

    public function feedback()
    {
        return $this->belongsTo(Feedback::class);
    }

    public function changelogEntry()
    {
        return $this->belongsTo(ChangelogEntry::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function isImage(): bool
    {
        return in_array($this->mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true);
    }
}
