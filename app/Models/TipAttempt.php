<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipAttempt extends Model
{
    protected $fillable = [
        'user_id',
        'tip_id',
        'selected_option',
        'is_correct',
        'duration_seconds',
        'idempotency_key',
        'submitted_at',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
        'submitted_at' => 'datetime',
    ];
}
