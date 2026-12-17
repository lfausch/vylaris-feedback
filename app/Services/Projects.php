<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Projects
{
    public static function create(Organization $organization, array $data, ?User $owner = null): Project
    {
        return DB::transaction(function () use ($organization, $data, $owner) {
            $project = Project::create($data + ['organization_id' => $organization->id]);
            if ($owner) {
                $project->members()->create(['user_id' => $owner->id, 'role' => 'admin']);
            }

            return $project;
        });
    }
}
