<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class AgendaException extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id',
        'date',
        'is_closed',
        'custom_ranges',
        'note',
    ];

    protected $casts = [
        'date'          => 'date',
        'is_closed'     => 'boolean',
        'custom_ranges' => 'array',
    ];
}
