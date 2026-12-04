<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class GoqrisCheckout
{
    public function issue(Transaction $transaction): void
    {
        $baseAmount = max(1, $transaction->amount - $transaction->discount_amount);
        try {
            $response = Http::acceptJson()->timeout(10)->post('https://api.goqris.web.id/order', [
                'apikey' => config('goqris-trial.key'),
                'nama_project' => $transaction->goqris_project,
                'ref_id' => $transaction->invoice_number,
                'amount' => $baseAmount,
                'expired' => 60,
            ]);
        } catch (ConnectionException) {
            return;
        }

        $data = $response->json('data');
        $qr = data_get($data, 'payment_detail.qr_string');
        $expiry = data_get($data, 'expires_at');
        $total = data_get($data, 'total_amount');
        $trxId = data_get($data, 'trx_id');

        if ($response->successful() && data_get($data, 'ref_id') === $transaction->invoice_number
            && data_get($data, 'amount') === $baseAmount && data_get($data, 'payment_status') === 'pending'
            && is_string($trxId) && $trxId !== '' && strlen($trxId) <= 191
            && is_string($qr) && $qr !== '' && strlen($qr) <= 1000
            && is_int($total) && $total > 0 && is_string($expiry)) {
            try {
                $expiresAt = Carbon::parse($expiry)->setTimezone(config('app.timezone'));
            } catch (\Carbon\Exceptions\InvalidFormatException) {
                return;
            }

            Transaction::whereKey($transaction->id)->where('payment_method', 'goqris')
                ->whereNull('goqris_trx_id')->update([
                'goqris_trx_id' => $trxId, 'goqris_qr' => $qr,
                'total_amount' => $total, 'unique_code' => $total - $baseAmount,
                'expired_at' => $expiresAt,
            ]);

            return;
        }

        // Explicit rejection confirms no GoQRIS invoice was issued.
        $errorCode = strtoupper((string) $response->json('error_code'));
        $message = (string) $response->json('message');
        $quotaRejected = in_array($response->status(), [403, 429], true)
            && (str_contains($errorCode, 'QUOTA') || str_contains($errorCode, 'DAILY_LIMIT')
                || preg_match('/(?:kuota|quota|daily (?:request )?limit)/i', $message));
        if ($quotaRejected || ($response->status() === 428 && $errorCode === 'WEBHOOK_REQUIRED')) {
            Transaction::whereKey($transaction->id)->where('payment_method', 'goqris')
                ->whereNull('goqris_trx_id')->update([
                    'goqris_project' => null,
                    'payment_method' => Transaction::GOQRIS_MANUAL_FALLBACK,
                ]);
        }
    }
}
