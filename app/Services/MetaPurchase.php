<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MetaPurchase
{
    public function checkoutContext(Request $request): array
    {
        if (!config('services.meta.capi_token') || !$request->userAgent()) {
            return [];
        }

        $context = [
            'client_user_agent' => substr($request->userAgent(), 0, 512),
            'event_source_url' => route('checkout', $request->integer('tryout_id')),
        ];
        // Pixel cookies are written by JavaScript and are not Laravel-encrypted cookies.
        $cookies = (string) $request->header('Cookie');
        foreach (['fbp', 'fbc'] as $name) {
            if (preg_match('/(?:^|;\s*)_' . $name . '=(fb\.\d+\.\d+\.[A-Za-z0-9_-]{1,256})(?:;|$)/', $cookies, $parts)) {
                $context[$name] = $parts[1];
            }
        }

        return $context;
    }

    public function send(Transaction $purchase, array $context): void
    {
        $token = config('services.meta.capi_token');
        $pixelId = (string) config('services.meta.pixel_id');
        if (!$token || !ctype_digit($pixelId) || !$context
            || $purchase->status !== 'success' || $purchase->verified_by !== 'goqris' || $purchase->total_amount <= 0) {
            return;
        }

        $sourceUrl = $context['event_source_url'];
        unset($context['event_source_url']);
        $email = strtolower(trim((string) $purchase->user?->email));
        if ($email !== '') {
            $context['em'] = [hash('sha256', $email)];
        }

        $payload = ['data' => [[
            'event_name' => 'Purchase',
            'event_time' => $purchase->verified_at->timestamp,
            'event_id' => $purchase->invoice_number,
            'action_source' => 'website',
            'event_source_url' => $sourceUrl,
            'user_data' => $context,
            'custom_data' => [
                'currency' => 'IDR',
                'value' => (int) $purchase->total_amount,
                'content_type' => 'product',
                'content_ids' => [(string) $purchase->tryout_id],
            ],
        ]]];
        if ($testCode = config('services.meta.test_event_code')) {
            $payload['test_event_code'] = $testCode;
        }

        try {
            $response = Http::withToken($token)->acceptJson()->connectTimeout(2)->timeout(5)
                ->post("https://graph.facebook.com/v25.0/$pixelId/events", $payload);
            if (!$response->successful() || (int) $response->json('events_received') < 1) {
                logger()->warning('Meta Purchase was not accepted', ['invoice' => $purchase->invoice_number, 'http_status' => $response->status()]);
            }
        } catch (ConnectionException) {
            logger()->warning('Meta Purchase connection failed', ['invoice' => $purchase->invoice_number]);
        }
    }
}
