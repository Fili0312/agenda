<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Eccezioni dell'agenda per singola data: chiusura (festivo/ferie) oppure
 * orari speciali diversi da quelli settimanali. Hanno priorità sui turni.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_exceptions', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->boolean('is_closed')->default(false);
            // Orari speciali per quel giorno: [["08:00","12:00"], ...] oppure null.
            $table->json('custom_ranges')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_exceptions');
    }
};
