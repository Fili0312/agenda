<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Le sovrapposizioni di appuntamenti sono ora consentite (vengono solo
 * segnalate lato client). Rimuoviamo quindi il vincolo univoco che impediva
 * due appuntamenti con la stessa ora di inizio nello stesso giorno.
 *
 * L'indice non-univoco (appointment_date, start_time) creato a parte resta
 * intatto per le query giornaliere.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique('appointments_date_start_unique');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->unique(['appointment_date', 'start_time'], 'appointments_date_start_unique');
        });
    }
};
