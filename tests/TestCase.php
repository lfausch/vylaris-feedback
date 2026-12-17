<?php

namespace Tests;

use App\Models\Feedback;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use App\Services\FeedbackService;
use App\Services\Projects;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        $this->withoutVite();
    }

    protected function user(array $attributes = []): User
    {
        $super = $attributes['is_superadmin'] ?? false;
        unset($attributes['is_superadmin']);
        $name = 'User'.Str::random(6);
        $user = User::create($attributes + ['name' => $name, 'email' => strtolower($name).'@example.test']);
        $user->forceFill(['is_superadmin' => $super])->save();

        return $user;
    }

    protected function project(string $visibility = 'public', array $settings = [], ?Organization $organization = null): Project
    {
        $organization ??= Organization::create(['name' => 'Org '.Str::random(5), 'slug' => strtolower(Str::random(8))]);

        return Projects::create($organization, ['name' => 'P '.Str::random(5), 'slug' => strtolower(Str::random(8)), 'visibility' => $visibility, 'settings' => $settings]);
    }

    protected function member(Project $project, string $role = 'admin'): User
    {
        $user = $this->user();
        $project->members()->create(['user_id' => $user->id, 'role' => $role]);

        return $user;
    }

    protected function feedback(Project $project, ?User $user = null, array $data = []): Feedback
    {
        $user ??= $this->user();

        return FeedbackService::create($project, $user, $data + ['title' => 'Dunkler Modus', 'body' => 'Bitte einen dunklen Modus einbauen.', 'board_id' => $project->boards()->first()->id]);
    }
}
