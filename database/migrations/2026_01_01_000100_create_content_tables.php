<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('number');
            $t->foreignId('board_id')->constrained()->restrictOnDelete();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('status_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 20)->default('feature');
            $t->string('title', 160);
            $t->text('body');
            $t->string('priority', 10)->nullable();
            $t->unsignedInteger('votes_count')->default(0);
            $t->unsignedInteger('comments_count')->default(0);
            $t->foreignId('merged_into_id')->nullable()->constrained('feedback')->nullOnDelete();
            $t->boolean('approved')->default(true);
            $t->timestamp('archived_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('last_activity_at')->nullable();
            $t->string('github_url')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['project_id', 'number']);
            $t->index(['project_id', 'status_id']);
            $t->index(['project_id', 'votes_count']);
            $t->index(['project_id', 'created_at']);
            $t->index(['project_id', 'last_activity_at']);
        });
        Schema::create('feedback_tag', function (Blueprint $t) {
            $t->foreignId('feedback_id')->constrained('feedback')->cascadeOnDelete();
            $t->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $t->primary(['feedback_id', 'tag_id']);
        });
        Schema::create('feedback_votes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('feedback_id')->constrained('feedback')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $t->char('voter_hash', 64)->nullable();
            $t->timestamps();
            $t->unique(['feedback_id', 'user_id']);
            $t->unique(['feedback_id', 'voter_hash']);
        });
        Schema::create('feedback_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('feedback_id')->constrained('feedback')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('field', 30);
            $t->text('old_value')->nullable();
            $t->text('new_value')->nullable();
            $t->string('reason', 500)->nullable();
            $t->boolean('public')->default(false);
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('feedback_id')->constrained('feedback')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('comments')->cascadeOnDelete();
            $t->text('body');
            $t->boolean('is_official')->default(false);
            $t->boolean('is_internal')->default(false);
            $t->timestamp('hidden_at')->nullable();
            $t->timestamp('edited_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['feedback_id', 'created_at']);
        });
        Schema::create('comment_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('feedback_id')->constrained('feedback')->cascadeOnDelete();
            $t->foreignId('comment_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reason', 500);
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });
        Schema::create('roadmap_columns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('color', 7)->default('#64748b');
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });
        Schema::create('roadmap_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('roadmap_column_id')->constrained()->restrictOnDelete();
            $t->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title', 160);
            $t->text('description')->nullable();
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->string('visibility', 10)->default('public');
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('roadmap_feedback', function (Blueprint $t) {
            $t->foreignId('roadmap_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('feedback_id')->constrained('feedback')->cascadeOnDelete();
            $t->primary(['roadmap_item_id', 'feedback_id']);
        });
        Schema::create('changelog_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title', 160);
            $t->text('body');
            $t->string('version', 40)->nullable();
            $t->string('category', 20)->default('feature');
            $t->string('status', 12)->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->timestamp('announced_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['project_id', 'status', 'published_at']);
        });
        Schema::create('changelog_feedback', function (Blueprint $t) {
            $t->foreignId('changelog_entry_id')->constrained()->cascadeOnDelete();
            $t->foreignId('feedback_id')->constrained('feedback')->cascadeOnDelete();
            $t->primary(['changelog_entry_id', 'feedback_id']);
        });
        Schema::create('changelog_roadmap', function (Blueprint $t) {
            $t->foreignId('changelog_entry_id')->constrained()->cascadeOnDelete();
            $t->foreignId('roadmap_item_id')->constrained()->cascadeOnDelete();
            $t->primary(['changelog_entry_id', 'roadmap_item_id']);
        });
        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('feedback_id')->nullable()->constrained('feedback')->cascadeOnDelete();
            $t->foreignId('changelog_entry_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('path');
            $t->string('name', 190);
            $t->string('mime', 100);
            $t->unsignedBigInteger('size');
            $t->timestamps();
        });
        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('feedback_id')->nullable()->constrained('feedback')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['project_id', 'feedback_id', 'user_id']);
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('webhooks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('url', 500);
            $t->text('secret');
            $t->json('events');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('webhook_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('webhook_id')->constrained()->cascadeOnDelete();
            $t->uuid('uuid')->unique();
            $t->string('event', 60);
            $t->text('payload');
            $t->string('status', 10)->default('pending');
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->unsignedSmallInteger('response_code')->nullable();
            $t->string('response', 1000)->nullable();
            $t->timestamp('next_attempt_at')->nullable();
            $t->timestamps();
            $t->index(['status', 'next_attempt_at']);
        });
        Schema::create('integrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30);
            $t->text('config');
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['project_id', 'type']);
        });
        Schema::create('api_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->char('token_hash', 64)->unique();
            $t->boolean('can_write')->default(false);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 60);
            $t->string('subject', 190)->nullable();
            $t->json('meta')->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'api_tokens', 'integrations', 'webhook_deliveries', 'webhooks', 'notifications', 'subscriptions', 'attachments', 'changelog_roadmap', 'changelog_feedback', 'changelog_entries', 'roadmap_feedback', 'roadmap_items', 'roadmap_columns', 'reports', 'comment_revisions', 'comments', 'feedback_history', 'feedback_votes', 'feedback_tag', 'feedback'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
