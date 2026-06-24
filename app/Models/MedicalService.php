<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicalService extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'name',
        'duration_minutes',
        'color',
    ];

    protected $casts = [
        'duration_minutes' => 'integer',
    ];

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
