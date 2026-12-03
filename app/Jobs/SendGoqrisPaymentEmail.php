<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Notifications\AdminPaymentNotification;
use App\Notifications\PaymentSuccessNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class SendGoqrisPaymentEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public array $backoff = [60, 300, 900];

    public function __construct(public int $transactionId, public bool $forAdmin)
    {
    }

    public function handle(): void
    {
        $transaction = Transaction::with(['user', 'tryout'])->find($this->transactionId);
        if (!$transaction || $transaction->status !== 'success' || $transaction->verified_by !== 'goqris') {
            return;
        }

        if (!$this->forAdmin) {
            $transaction->user?->notify(new PaymentSuccessNotification($transaction));
            return;
        }

        $adminEmails = ['fenthalari@gmail.com'];
        if (app()->environment('production')) {
            $adminEmails[] = 'marsasefta02@gmail.com';
        }

        Notification::route('mail', $adminEmails)->notify(new AdminPaymentNotification($transaction));
    }
}
