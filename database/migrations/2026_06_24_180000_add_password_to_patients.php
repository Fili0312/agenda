<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Credenziali per l'app del paziente.
 *
 *  - password:       impostata dal paziente all'accettazione dell'invito (Fase 4);
 *                    nullable finché l'account app non è attivato.
 *  - remember_token: richiesto dal contratto Authenticatable.
 *
 * L'associazione paziente↔medico esiste già tramite patients.user_id: il tenant
 * (medico) di un paziente autenticato è il suo user_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('password')->nullable()->after('email');
            $table->rememberToken();
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['password', 'remember_token']);
        });
    }
};
