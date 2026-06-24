<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estende gli inviti ai pazienti.
 *
 * Un invito per un medico punta a un account `users` (user_id); un invito per
 * un paziente punta a un record `patients` (patient_id). Il campo `role`
 * discrimina i due casi; `invited_by` resta il medico/admin che ha invitato.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->foreignId('patient_id')
                ->nullable()
                ->after('user_id')
                ->constrained()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invitations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('patient_id');
        });
    }
};
