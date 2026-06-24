<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-tenancy (modello "un medico = un account").
 *
 * Aggiunge la colonna proprietario `user_id` a tutte le tabelle di dominio:
 * ogni record (paziente, appuntamento, prestazione, sede, turno, eccezione)
 * appartiene al medico che l'ha creato. Il filtro per tenant è applicato
 * automaticamente dal global scope del trait App\Models\Concerns\BelongsToUser.
 */
return new class extends Migration
{
    /** Tabelle a cui aggiungere il proprietario. */
    private array $tables = [
        'patients',
        'medical_services',
        'locations',
        'shifts',
        'appointments',
        'agenda_exceptions',
    ];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('user_id')
                    ->after('id')
                    ->constrained()
                    ->cascadeOnDelete();
            });
        }

        // L'eccezione agenda aveva un unique GLOBALE su `date`: con più medici
        // due studi diversi devono poter avere un'eccezione nello stesso giorno.
        // Diventa quindi unico per (medico, data).
        Schema::table('agenda_exceptions', function (Blueprint $table) {
            $table->dropUnique('agenda_exceptions_date_unique');
            $table->unique(['user_id', 'date'], 'agenda_exceptions_user_date_unique');
        });
    }

    public function down(): void
    {
        Schema::table('agenda_exceptions', function (Blueprint $table) {
            $table->dropUnique('agenda_exceptions_user_date_unique');
            $table->unique('date', 'agenda_exceptions_date_unique');
        });

        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('user_id');
            });
        }
    }
};
