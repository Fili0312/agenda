<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ruoli di piattaforma e stato dell'account.
 *
 *  - role:      'admin' (gestione piattaforma) | 'doctor' (tenant/medico).
 *               Gli account esistenti diventano 'doctor'.
 *  - is_active: account sospendibile dall'admin (un medico sospeso non accede).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('doctor')->after('email');
            $table->boolean('is_active')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
