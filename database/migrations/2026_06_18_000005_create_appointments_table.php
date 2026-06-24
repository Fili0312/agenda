<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Appuntamenti/prenotazioni.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('medical_service_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->date('appointment_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('duration_minutes');
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('booked'); // booked | done | cancelled
            $table->timestamps();

            // Indice per le query giornaliere e il controllo sovrapposizioni.
            $table->index(['appointment_date', 'start_time']);
            // Impedisce a livello DB due appuntamenti che iniziano allo stesso
            // istante nello stesso giorno (difesa contro click simultanei).
            $table->unique(['appointment_date', 'start_time'], 'appointments_date_start_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
