<?php

namespace Tests;

use App\Models\User;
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

    protected function admin(): User
    {
        return $this->user(['is_superadmin' => true]);
    }
}
