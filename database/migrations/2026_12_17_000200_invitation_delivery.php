<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Die Einladungstabelle ist jetzt selbst die Versandwarteschlange. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('survey_invitations', function (Blueprint $table) {
            $table->timestamp('claimed_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('send_error', 500)->nullable();
        });

        // Liegengebliebene Einladungen nicht plötzlich verschicken: Sie bleiben sichtbar und lassen sich von Hand senden.
        DB::table('survey_invitations')->whereNull('sent_at')->whereNull('responded_at')->whereNull('failed_at')
            ->where(fn ($q) => $q->whereNull('send_at')->orWhere('send_at', '<=', now()))
            ->update(['failed_at' => now(), 'send_error' => 'Vor dem Update nicht verschickt. Bei Bedarf «Jetzt senden» wählen.']);
    }

    public function down(): void
    {
        Schema::table('survey_invitations', fn (Blueprint $table) => $table->dropColumn(['claimed_at', 'attempts', 'send_error']));
    }
};
