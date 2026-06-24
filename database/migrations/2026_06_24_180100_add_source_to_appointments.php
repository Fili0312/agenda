<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Origine della prenotazione:
 *  - 'staff'   creata dal medico/segreteria nell'agenda web (default);
 *  - 'patient' creata dal paziente via app (nasce con status 'pending' e va
 *              confermata dallo studio — vedi Fase 5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('source', 20)->default('staff')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
