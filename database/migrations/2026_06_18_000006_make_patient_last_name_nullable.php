<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Il cognome diventa opzionale: per le prenotazioni veloci basta un nome
 * (es. "Giulia"). Nell'anagrafica completa resta comunque consigliato.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('last_name')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('last_name')->nullable(false)->change();
        });
    }
};
