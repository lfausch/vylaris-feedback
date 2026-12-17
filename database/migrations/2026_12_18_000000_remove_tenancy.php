<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Version 3.0: keine Organisationen und Projekte mehr, nur noch Benutzer und Umfragen. */
return new class extends Migration
{
    // SQLite baut beim Entfernen von Spalten die Tabelle neu auf. Innerhalb einer Transaktion bliebe die
    // Fremdschlüsselprüfung aktiv und würde dabei Fragen, Einladungen und Antworten mitlöschen.
    public $withinTransaction = false;

    public function up(): void
    {
        $this->keepBranding();
        $this->blockAccountsWithoutAccess();

        // Ein Webhook eines Projekts darf nicht unbemerkt die Antworten anderer Projekte erhalten.
        if (DB::table('projects')->count() > 1) {
            DB::table('webhooks')->update(['active' => false]);
        }

        $optouts = DB::table('survey_optouts')->get(['email_hash', 'created_at'])->unique('email_hash');

        foreach (['surveys', 'webhooks', 'api_tokens'] as $name) {
            Schema::table($name, fn (Blueprint $t) => $t->dropForeign(['project_id']));
            Schema::table($name, fn (Blueprint $t) => $t->dropColumn('project_id'));
        }
        Schema::table('audit_logs', function (Blueprint $t) {
            $t->dropForeign(['organization_id']);
            $t->dropForeign(['project_id']);
        });
        Schema::table('audit_logs', fn (Blueprint $t) => $t->dropColumn(['organization_id', 'project_id']));

        Schema::drop('survey_optouts');
        Schema::create('survey_optouts', function (Blueprint $t) {
            $t->id();
            $t->char('email_hash', 64)->unique();
            $t->timestamp('created_at')->nullable();
        });
        foreach ($optouts as $row) {
            DB::table('survey_optouts')->insert((array) $row);
        }

        foreach (['role_permissions', 'project_members', 'projects', 'organization_members', 'organizations'] as $table) {
            Schema::drop($table);
        }
    }

    /** Absender, Logo, Farbe und Sprache werden Einstellungen der Installation. */
    private function keepBranding(): void
    {
        $project = DB::table('projects')->whereIn('id', DB::table('surveys')->select('project_id'))->orderBy('id')->first()
            ?? DB::table('projects')->orderBy('id')->first();
        $organization = $project ? DB::table('organizations')->find($project->organization_id) : DB::table('organizations')->orderBy('id')->first();

        $values = [
            'company.name' => $organization?->survey_sender_name ?: $organization?->name,
            'company.reply_to' => $organization?->survey_reply_to,
            'app.logo' => $project?->logo_path,
            'app.accent' => $project?->accent,
            'app.default_locale' => $project?->locale,
        ];
        foreach ($values as $key => $value) {
            if ($value && ! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert(['key' => $key, 'value' => $value]);
            }
        }
    }

    /** Künftig sieht jedes aktive Konto alle Umfragen. Wer bisher keinen Zugriff hatte, wird gesperrt. */
    private function blockAccountsWithoutAccess(): void
    {
        $allowed = DB::table('project_members')->whereIn('role', ['admin', 'manager', 'viewer'])->pluck('user_id')
            ->merge(DB::table('organization_members')->where('role', 'admin')->pluck('user_id'))->unique()->all();

        DB::table('users')->where('is_superadmin', false)->whereNull('blocked_at')->whereNotIn('id', $allowed)->update(['blocked_at' => now()]);
    }

    public function down(): void
    {
        // Nicht umkehrbar. Wiederherstellung über die Datenbanksicherung.
    }
};
