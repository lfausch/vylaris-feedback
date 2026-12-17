<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** Version 2.0: Nur noch Umfragen. Entfernt alle Tabellen von Feedback, Roadmap und Changelog. */
return new class extends Migration
{
    private const TABLES = [
        'subscriptions', 'attachments', 'changelog_roadmap', 'changelog_feedback', 'changelog_entries', 'roadmap_feedback', 'roadmap_items',
        'roadmap_columns', 'reports', 'comment_revisions', 'comments', 'feedback_history', 'feedback_votes', 'feedback_tag', 'feedback',
        'tags', 'statuses', 'categories', 'boards', 'integrations', 'notifications',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        // Entwickler und Moderatoren sehen künftig die Auswertungen. Community-Rollen erhalten keinen Zugriff.
        DB::table('project_members')->whereIn('role', ['member', 'reader'])->delete();
        DB::table('project_members')->whereIn('role', ['developer', 'moderator'])->update(['role' => 'viewer']);
        DB::table('role_permissions')->delete();
        // Bisherige Webhook-Ereignisse gibt es nicht mehr; ausgeschaltet, damit niemand unbemerkt neue Daten erhält.
        DB::table('webhook_deliveries')->delete();
        DB::table('webhooks')->update(['events' => json_encode(['survey.response']), 'active' => false]);

        Storage::disk('local')->deleteDirectory('attachments');
        foreach (['widget.js', 'embed-theme.js'] as $file) {
            @unlink(public_path($file));
        }
    }

    public function down(): void
    {
        // Nicht umkehrbar: Die Daten sind gelöscht. Wiederherstellung über die Datenbanksicherung.
    }
};
