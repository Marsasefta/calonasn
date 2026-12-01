<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Notifications\AdminPaymentNotification;
use App\Notifications\PaymentSuccessNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class GopayWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $configuredSecret = (string) config('services.gopay_webhook.secret', '');
        $providedSecret = (string) ($request->header('X-Webhook-Secret') ?: $request->input('secret', ''));

        if ($configuredSecret === '' || !hash_equals($configuredSecret, $providedSecret)) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $title = trim((string) $request->input('title', ''));
        $message = trim((string) ($request->input('message') ?? $request->input('text') ?? $request->input('body') ?? ''));
        $combined = trim($title . ' ' . $message);

        if ($combined === '') {
            return response()->json(['status' => 'ignored', 'reason' => 'empty_payload']);
        }

        $lower = strtolower($combined);
        $isGopayQrisNotif = (str_contains($lower, 'qris') || str_contains($lower, 'pembayaran') || str_contains($lower, 'diterima'))
            && str_contains($lower, 'calonasn');

        if (!$isGopayQrisNotif) {
            return response()->json(['status' => 'ignored', 'reason' => 'not_qris_payment_notification']);
        }

        if (!preg_match('/Rp\.?\s*([0-9][0-9\.]*)/i', $combined, $matches)) {
            return response()->json(['status' => 'ignored', 'reason' => 'nominal_not_found']);
        }

        $amount = (int) str_replace('.', '', $matches[1]);
        if ($amount <= 0) {
            return response()->json(['status' => 'ignored', 'reason' => 'invalid_amount']);
        }

        $pendingMatches = Transaction::with(['user', 'tryout'])
            ->where('status', 'pending')
            ->where('total_amount', $amount)
            ->where(function ($query) {
                $query->whereNull('expired_at')->orWhere('expired_at', '>', now());
            })
            ->get();

        if ($pendingMatches->isEmpty()) {
            return response()->json([
                'status' => 'ignored',
                'reason' => 'no_matching_pending_transaction',
                'amount' => $amount,
            ]);
        }

        if ($pendingMatches->count() > 1) {
            Log::warning('GoPay webhook ambiguous: multiple active pending transactions with same amount', [
                'amount' => $amount,
                'invoice_numbers' => $pendingMatches->pluck('invoice_number')->all(),
            ]);

            return response()->json([
                'status' => 'ambiguous',
                'reason' => 'multiple_pending_transactions_same_amount',
                'amount' => $amount,
            ]);
        }

        /** @var Transaction $transaction */
        $transaction = $pendingMatches->first();
        $transaction->update([
            'status' => 'success',
            'verified_by' => 'gopay_notif',
            'ai_verification_status' => 'webhook_approved',
            'ai_notes' => 'Auto-ACC Notif GoPay Merchant: Rp ' . number_format($amount, 0, ',', '.'),
            'verified_at' => now(),
        ]);

        if ($transaction->user) {
            $transaction->user->update(['is_premium' => true]);

            try {
                $transaction->user->notify(new PaymentSuccessNotification($transaction));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email PaymentSuccessNotification setelah GoPay webhook', [
                    'transaction_id' => $transaction->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $adminEmails = ['fenthalari@gmail.com', 'marsasefta02@gmail.com'];
        try {
            Notification::route('mail', $adminEmails)->notify(new AdminPaymentNotification($transaction));
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email AdminPaymentNotification setelah GoPay webhook', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'status' => 'approved',
            'invoice_number' => $transaction->invoice_number,
            'amount' => $amount,
        ]);
    }
}
