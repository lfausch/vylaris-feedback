<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Project;

class Audit
{
    public static function log(string $action, ?Project $project = null, ?string $subject = null, array $meta = [], ?int $organizationId = null): void
    {
        AuditLog::create([
            'organization_id' => $project?->organization_id ?? $organizationId,
            'project_id' => $project?->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'subject' => $subject,
            'meta' => $meta ?: null,
        ]);
    }
}
