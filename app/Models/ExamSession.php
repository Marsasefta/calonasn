<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'tryout_id',
        'start_time',
        'end_time',
        'score_twk', 
        'score_tiu', 
        'score_tkp', 
        'total_score',
        'certificate_token',
        'is_hidden',
    ];

    protected static function booted()
    {
        static::creating(function ($session) {
            if (empty($session->certificate_token)) {
                $session->certificate_token = strtolower(\Illuminate\Support\Str::random(10));
            }
        });
    }

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'is_hidden' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tryout()
    {
        return $this->belongsTo(Tryout::class);
    }

    public function answers()
    {
        return $this->hasMany(ExamAnswer::class);
    }
}
