<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserTipProgress extends Model
{
    protected $table = 'user_tip_progress';

    protected $fillable = [
        'user_id',
        'tip_id',
        'status',
        'first_viewed_at',
        'completed_at',
        'mastered_at',
        'last_activity_at',
    ];

    protected $casts = [
        'first_viewed_at' => 'datetime',
        'completed_at' => 'datetime',
        'mastered_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    public function tip()
    {
        return $this->belongsTo(Tip::class);
    }
}
