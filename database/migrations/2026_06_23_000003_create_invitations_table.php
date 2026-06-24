<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inviti monouso (sottosistema condiviso).
 *
 * Usati ora per l'onboarding dei medici (admin → medico) e in futuro per i
 * pazienti (medico → paziente). Nel DB salviamo solo l'HASH del token; il
 * token in chiaro viaggia solo nel link via email. L'invito è valido finché
 * non è scaduto (expires_at) e non è stato accettato (accepted_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            // Account a cui l'invito si riferisce (creato in stato "in attesa").
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('email')->index();
            $table->string('role', 20)->default('doctor'); // doctor | patient
            $table->string('name')->nullable();
            // Chi ha inviato (admin per i medici, medico per i pazienti).
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('token', 64)->unique(); // hash sha256 del token in chiaro
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
