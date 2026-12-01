<?php

namespace App\Providers;

use App\Models\Transaction;
use App\Models\User;
use App\Services\ConversionFunnel;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        User::created(function (User $user) {
            if ($user->role === 'user' || $user->role === null) {
                ConversionFunnel::record('registered', $user->id);
            }
        });

        Transaction::saved(function (Transaction $transaction) {
            if ($transaction->wasRecentlyCreated && $transaction->status === 'pending') {
                ConversionFunnel::record('invoice_created', $transaction->user_id, $transaction->id);
            }

            if ($transaction->wasChanged('payment_proof') && $transaction->payment_proof) {
                ConversionFunnel::record('proof_uploaded', $transaction->user_id, $transaction->id);
            }

            if ($transaction->wasChanged('status') && $transaction->status === 'success' && $transaction->total_amount > 0) {
                ConversionFunnel::record('payment_succeeded', $transaction->user_id, $transaction->id);
            }
        });

        \Opcodes\LogViewer\Facades\LogViewer::auth(function ($request) {
            return $request->user() && $request->user()->isAdmin();
        });
    }
}
