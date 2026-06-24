<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'patient_id',
        'medical_service_id',
        'location_id',
        'appointment_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'notes',
        'status',
        'source',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'duration_minutes' => 'integer',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function medicalService(): BelongsTo
    {
        return $this->belongsTo(MedicalService::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Appuntamenti "attivi" di un certo giorno: esclude quelli annullati dal
     * paziente/studio ('cancelled') e quelli rifiutati dal medico ('rejected'),
     * così non occupano l'agenda né bloccano la disponibilità.
     */
    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('appointment_date', $date)
            ->whereNotIn('status', ['cancelled', 'rejected']);
    }
}
