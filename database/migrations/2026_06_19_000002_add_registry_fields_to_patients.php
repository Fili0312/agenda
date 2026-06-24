<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campi aggiuntivi dell'anagrafica importata da Excel:
 *  - sex                 sesso (M/F);
 *  - address             indirizzo / residenza;
 *  - health_card_expiry  scadenza tessera sanitaria.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->char('sex', 1)->nullable()->after('last_name');
            $table->string('address')->nullable()->after('email');
            $table->date('health_card_expiry')->nullable()->after('birth_date');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['sex', 'address', 'health_card_expiry']);
        });
    }
};
