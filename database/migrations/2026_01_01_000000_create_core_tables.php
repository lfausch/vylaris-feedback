<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('username', 40)->unique();
            $t->string('email', 190)->unique();
            $t->string('password')->nullable();
            $t->string('avatar_path')->nullable();
            $t->string('locale', 5)->nullable();
            $t->boolean('is_superadmin')->default(false);
            $t->string('oidc_sub', 190)->nullable()->unique();
            $t->json('notification_prefs')->nullable();
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamp('blocked_at')->nullable();
            $t->timestamp('anonymized_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('login_tokens', function (Blueprint $t) {
            $t->id();
            $t->string('email', 190)->index();
            $t->string('name', 100)->nullable();
            $t->char('token_hash', 64)->unique();
            $t->char('code_hash', 64);
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamps();
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        Schema::create('cache', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->mediumText('value');
            $t->bigInteger('expiration')->index();
        });
        Schema::create('cache_locks', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->string('owner');
            $t->bigInteger('expiration')->index();
        });
        Schema::create('jobs', function (Blueprint $t) {
            $t->id();
            $t->string('queue')->index();
            $t->longText('payload');
            $t->unsignedSmallInteger('attempts');
            $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at');
            $t->unsignedInteger('created_at');
        });
        Schema::create('failed_jobs', function (Blueprint $t) {
            $t->id();
            $t->string('uuid')->unique();
            $t->string('connection');
            $t->string('queue');
            $t->longText('payload');
            $t->longText('exception');
            $t->timestamp('failed_at')->useCurrent();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 100)->primary();
            $t->text('value')->nullable();
        });
        Schema::create('organizations', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('slug', 60)->unique();
            $t->string('description', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('organization_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 20)->default('member');
            $t->timestamps();
            $t->unique(['organization_id', 'user_id']);
        });
        Schema::create('projects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->string('name', 120);
            $t->string('slug', 60)->unique();
            $t->string('description', 1000)->nullable();
            $t->string('logo_path')->nullable();
            $t->string('accent', 7)->default('#6366f1');
            $t->string('visibility', 10)->default('public');
            $t->string('locale', 5)->default('de');
            $t->json('settings')->nullable();
            $t->unsignedInteger('feedback_sequence')->default(0);
            $t->timestamps();
        });
        Schema::create('project_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 20)->default('member');
            $t->timestamps();
            $t->unique(['project_id', 'user_id']);
        });
        Schema::create('role_permissions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('role', 20);
            $t->string('permission', 40);
            $t->boolean('allowed');
            $t->unique(['project_id', 'role', 'permission']);
        });
        Schema::create('boards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('slug', 60);
            $t->string('description', 500)->nullable();
            $t->string('visibility', 10)->default('public');
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
            $t->unique(['project_id', 'slug']);
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('color', 7)->default('#64748b');
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });
        Schema::create('statuses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('color', 7)->default('#64748b');
            $t->unsignedInteger('position')->default(0);
            $t->boolean('is_default')->default(false);
            $t->boolean('is_closed')->default(false);
            $t->boolean('is_done')->default(false);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('tags', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name', 40);
            $t->unique(['project_id', 'name']);
        });
    }

    public function down(): void
    {
        foreach (['tags', 'statuses', 'categories', 'boards', 'role_permissions', 'project_members', 'projects', 'organization_members', 'organizations', 'settings', 'failed_jobs', 'jobs', 'cache_locks', 'cache', 'sessions', 'login_tokens', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
