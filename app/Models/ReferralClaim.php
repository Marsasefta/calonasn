<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferralClaim extends Model
{
    protected $fillable = ['user_id', 'phone', 'payout_method', 'referral_count', 'amount', 'status'];

    public const PAYOUT_METHODS = [
        'pulsa' => 'Pulsa',
        'dana' => 'DANA',
        'gopay' => 'GoPay',
        'ovo' => 'OVO',
        'shopeepay' => 'ShopeePay',
    ];

    public const LABELS = [
        'pending' => 'Menunggu',
        'processing' => 'Diproses',
        'sent' => 'Sudah Dikirim',
        'cancelled' => 'Dibatalkan',
    ];

    public const TRANSITIONS = [
        'pending' => ['processing', 'cancelled'],
        'processing' => ['sent', 'cancelled'],
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
