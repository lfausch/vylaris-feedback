<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $t) {
            $t->string('survey_sender_name', 120)->nullable();
            $t->string('survey_reply_to', 190)->nullable();
        });
        Schema::create('surveys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->string('title', 160);
            $t->text('description')->nullable();
            $t->text('thanks')->nullable();
            $t->string('status', 10)->default('draft');
            $t->boolean('anonymous')->default(false);
            $t->boolean('public_link')->default(false);
            $t->string('token', 40)->unique();
            $t->string('mail_subject', 160);
            $t->text('mail_body');
            $t->unsignedSmallInteger('cooldown_days')->default(30);
            $t->string('alert_email', 190)->nullable();
            $t->unsignedTinyInteger('alert_stars')->default(2);
            $t->unsignedTinyInteger('alert_nps')->default(6);
            $t->timestamps();
        });
        Schema::create('survey_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10);
            $t->string('label', 255);
            $t->string('help', 500)->nullable();
            $t->json('options')->nullable();
            $t->boolean('required')->default(false);
            $t->unsignedSmallInteger('position')->default(0);
            $t->unsignedBigInteger('condition_question_id')->nullable();
            $t->string('condition_op', 3)->nullable();
            $t->string('condition_value', 255)->nullable();
            $t->timestamps();
        });
        Schema::create('survey_invitations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $t->string('email', 190);
            $t->string('name', 120)->nullable();
            $t->string('reference', 120)->nullable();
            $t->string('token', 40)->unique();
            $t->timestamp('send_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('failed_at')->nullable();
            $t->timestamp('responded_at')->nullable();
            $t->timestamps();
            $t->index(['survey_id', 'email']);
        });
        Schema::create('survey_responses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $t->foreignId('invitation_id')->nullable()->constrained('survey_invitations')->nullOnDelete();
            $t->json('answers');
            $t->boolean('low')->default(false);
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('survey_optouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $t->char('email_hash', 64);
            $t->timestamp('created_at')->nullable();
            $t->unique(['organization_id', 'email_hash']);
        });
    }

    public function down(): void
    {
        foreach (['survey_optouts', 'survey_responses', 'survey_invitations', 'survey_questions', 'surveys'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('organizations', fn (Blueprint $t) => $t->dropColumn(['survey_sender_name', 'survey_reply_to']));
    }
};
