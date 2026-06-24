<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anagrafica pazienti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('fiscal_code', 32)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->date('birth_date')->nullable();
            $table->timestamps();

            // Ricerca veloce per cognome/nome e codice fiscale.
            $table->index(['last_name', 'first_name']);
            $table->index('fiscal_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
