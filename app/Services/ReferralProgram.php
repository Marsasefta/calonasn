<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ReferralProgram
{
    public const PURCHASES_PER_REWARD = 5;
    public const REWARD_AMOUNT = 50000;

    public static function paidPackages(Builder $query): Builder
    {
        return $query->whereIn('tryout_id', [1, 2, 3])
            ->whereRaw('LOWER(status) = ?', ['success'])
            ->where('amount', '>', 0)
            ->where('total_amount', '>', 0)
            ->where(function (Builder $query) {
                $query->whereNull('payment_method')->orWhere('payment_method', '!=', 'free');
            });
    }

    public static function canRefer(User $user): bool
    {
        return !$user->isAdmin();
    }

    public static function resolveReferrer(?string $code): ?User
    {
        if (!$code || !preg_match('/\A(?:[a-z0-9]{5}|[a-f0-9]{16})\z/i', $code)) {
            return null;
        }

        $column = strlen($code) === 5 ? 'short_referral_code' : 'referral_code';

        return User::where($column, strtolower($code))
            ->where('role', '!=', 'admin')
            ->first();
    }

    public static function referrals(User $user): Builder
    {
        return User::where('referred_by', $user->id)->where('role', '!=', 'admin');
    }

    public static function paidReferrals(User $user): Builder
    {
        return static::referrals($user)->whereHas('transactions', self::paidPackages(...));
    }
}
