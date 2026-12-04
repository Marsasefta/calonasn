<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\PromoCode;
use App\Models\Tryout;
use App\Jobs\SendGoqrisPaymentEmail;
use App\Services\MetaPurchase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoqrisTrialController extends Controller
{
    private const AUTOMATIC_EXPIRY_MINUTES = 24 * 60;

    public function checkoutPreview(Request $request, string $invoice_number)
    {
        if (Str::isUuid($invoice_number)) {
            $trial = $this->owned($invoice_number);
            if ($trial->status === 'paid') {
                return redirect()->route('payment.qris-trial.success', $trial->id);
            }
            $details = $trial->checkout_purchase
                ? json_decode($trial->checkout_purchase, true)
                : $request->session()->get('goqris_order_details.' . $trial->id, []);
            $transaction = (object) [
                'invoice_number' => $trial->id,
                'total_amount' => $trial->amount,
                'discount_amount' => $details['discount'] ?? 0,
            ];
            $checkoutUrl = route('checkout', $details['tryout_id'] ?? 1);

            return view('user.payment.qris-otomatis', compact('transaction', 'trial', 'checkoutUrl'));
        }

        $transaction = $this->checkoutReference($request, $invoice_number);
        $id = $request->session()->get('goqris_checkout.' . $transaction->id);
        $trial = $id ? $this->owned($id) : null;
        if ($trial?->status === 'paid') {
            return redirect()->route('payment.qris-trial.success', $trial->id);
        }

        return view('user.payment.qris-otomatis', compact('transaction', 'trial'));
    }

    public function automaticSuccess(string $id)
    {
        $trial = $this->owned($id);
        abort_unless($trial->status === 'paid', 404);
        $purchase = $trial->checkout_purchase
            ? Transaction::with('tryout')->where('order_id', $trial->id)->where('user_id', $trial->user_id)->firstOrFail()
            : null;

        return view('user.payment.qris-otomatis-sukses', compact('trial', 'purchase'));
    }

    public function switchToManual(Request $request, string $id, TransactionController $manual)
    {
        $trial = $this->owned($id);
        abort_unless($trial->status === 'rejected' && $trial->checkout_purchase, 404);
        $purchase = json_decode($trial->checkout_purchase, true, 512, JSON_THROW_ON_ERROR);
        $key = $this->automaticCheckoutKey($trial->user_id, $purchase['tryout_id'], $trial->amount, $purchase['promo_id']);
        $latestId = $request->session()->get($key);
        if ($latestId && $latestId !== $id && $this->owned($latestId)->status !== 'rejected') {
            return redirect()->route('payment.qris-trial', $latestId);
        }

        $request->merge([
            'tryout_id' => $purchase['tryout_id'],
            'promo_code_id' => $purchase['promo_id'],
            'quoted_total' => (int) $trial->amount,
        ]);

        return $manual->process($request);
    }

    private function automaticCheckoutKey(int $userId, int $tryoutId, int $amount, ?int $promoId): string
    {
        return "goqris_automatic_purchase.$userId.$tryoutId.$amount.$promoId";
    }

    public function renewAutomaticCheckout(Request $request, string $id)
    {
        $trial = $this->owned($id);
        if (!$this->hasExpired($trial) || !$trial->checkout_purchase) {
            return redirect()->route('payment.qris-trial', $trial->id);
        }

        return $this->refreshExpiredQuote($request, $trial);
    }

    private function hasExpired(object $trial): bool
    {
        return $trial->status === 'pending' && $trial->expires_at !== null
            && Carbon::parse($trial->expires_at, 'UTC')->lessThanOrEqualTo(now());
    }

    private function refreshExpiredQuote(Request $request, object $trial)
    {
        $purchase = json_decode($trial->checkout_purchase, true, 512, JSON_THROW_ON_ERROR);
        $tryoutId = (int) $purchase['tryout_id'];
        $oldCode = (int) $trial->amount - max(0, (int) $purchase['price'] - (int) $purchase['discount']);
        $quoteKey = "checkout.unique_codes.{$trial->user_id}.$tryoutId";
        $currentCode = $request->session()->get($quoteKey);
        if ($currentCode === null || (int) $currentCode === $oldCode) {
            $codes = array_diff(range(1, 199), [$oldCode]);
            $request->session()->put($quoteKey, $codes[array_rand($codes)]);
        }

        return redirect()->route('checkout', $tryoutId)
            ->with('checkout_promo_code', PromoCode::whereKey($purchase['promo_id'])->where('status', 'aktif')->value('code'))
            ->with('checkout_notice', 'Tagihan sebelumnya kedaluwarsa. Periksa nominal terbaru sebelum melanjutkan.');
    }

    public function startAutomaticCheckout(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'tryout_id' => ['required', 'integer', 'in:1,2,3', 'exists:tryouts,id'],
            'promo_code_id' => ['nullable', 'integer'],
            'quoted_total' => ['required', 'integer', 'min:1'],
        ]);
        $tryout = Tryout::findOrFail($data['tryout_id']);
        $promo = isset($data['promo_code_id'])
            ? PromoCode::whereKey($data['promo_code_id'])->where('status', 'aktif')->first()
            : null;
        $discount = (int) ($promo?->discount_amount ?? 0);
        $session = $request->session();
        $code = $session->get("checkout.unique_codes.{$user->id}.{$tryout->id}");
        $price = (int) ($tryout->price ?? 50000);
        $amount = max(0, $price - $discount) + (int) $code;
        $checkout = fn () => redirect()->route('checkout', $tryout->id);

        if ((int) $tryout->id === 3 && !$user->transactions()->where('tryout_id', 1)->where('status', 'success')->exists()) {
            return $checkout()->with('error', 'Paket 3 adalah upgrade untuk pengguna yang sudah memiliki Paket 1.');
        }

        if ($code === null || $amount !== (int) $data['quoted_total'] || $amount < 1 || $amount > 100000) {
            return $checkout()->with('checkout_promo_code', $promo?->code)
                ->with('error', 'Nominal checkout perlu dikonfirmasi ulang sebelum membuat QRIS otomatis.');
        }
        if (!config('goqris-trial.key') || !config('goqris-trial.secret') || !config('goqris-trial.project')) {
            return $checkout()->with('checkout_promo_code', $promo?->code)
                ->with('error', 'Konfigurasi GoQRIS belum lengkap.');
        }

        $key = $this->automaticCheckoutKey($user->id, $tryout->id, $amount, $promo?->id);
        $id = $session->get($key);
        $trial = $id ? $this->owned($id) : null;
        if ($trial && $trial->checkout_purchase && $this->hasExpired($trial)) {
            return $this->refreshExpiredQuote($request, $trial);
        }
        if (!$trial || ($trial->status !== 'unknown' && $trial->status !== 'paid'
            && !($trial->status === 'pending' && Carbon::parse($trial->expires_at, 'UTC')->isFuture()))) {
            $id = $this->openOrder($amount, expiryMinutes: self::AUTOMATIC_EXPIRY_MINUTES, purchase: [
                'tryout_id' => $tryout->id,
                'price' => $price,
                'discount' => $discount,
                'promo_id' => $promo?->id,
                'meta_context' => app(MetaPurchase::class)->checkoutContext($request),
            ]);
            $session->put($key, $id);
        }

        return redirect()->route('payment.qris-trial', $id);
    }

    public function createCheckoutTrial(Request $request, string $invoice_number)
    {
        $transaction = $this->checkoutReference($request, $invoice_number);
        $key = 'goqris_checkout.' . $transaction->id;
        $id = $request->session()->get($key);
        $trial = $id ? $this->owned($id) : null;
        $redirect = fn () => redirect()->route('payment.qris-trial', $invoice_number);

        if ($trial && ($trial->status === 'unknown' || $trial->status === 'paid'
            || ($trial->status === 'pending' && Carbon::parse($trial->expires_at, 'UTC')->isFuture()))) {
            return $redirect();
        }

        $amount = (int) $transaction->total_amount;
        abort_unless($amount >= 1 && $amount <= 100000, 422, 'Nominal di luar batas ujicoba GoQRIS.');
        if (!config('goqris-trial.key') || !config('goqris-trial.secret') || !config('goqris-trial.project')) {
            return $redirect()->with('goqris_error', 'Konfigurasi GoQRIS belum lengkap.');
        }
        $id = $this->openOrder($amount, expiryMinutes: self::AUTOMATIC_EXPIRY_MINUTES);
        $request->session()->put($key, $id);

        return $redirect();
    }

    private function checkoutReference(Request $request, string $invoiceNumber): Transaction
    {
        return Transaction::where('invoice_number', $invoiceNumber)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }

    public function show(Request $request)
    {
        $trial = $request->filled('invoice') ? $this->owned($request->string('invoice')->toString()) : null;

        return view('goqris-trial', compact('trial'));
    }

    public function create(Request $request)
    {
        $validated = $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:100000']]);
        $id = $this->openOrder((int) $validated['amount'], $httpStatus);

        return redirect()->route('goqris-trial.show', ['invoice' => $id])->with('goqris_http', $httpStatus);
    }

    private function openOrder(int $amount, ?int &$httpStatus = null, ?int $expiryMinutes = 5, ?array $purchase = null): string
    {
        $config = config('goqris-trial');
        abort_unless($config['key'] && $config['secret'] && $config['project'], 503,
            'Konfigurasi GoQRIS belum lengkap.');

        $id = (string) Str::uuid();
        $row = DB::table('goqris_trials')->where('id', $id);
        DB::table('goqris_trials')->insert([
            'id' => $id, 'user_id' => auth()->id(), 'project' => $config['project'],
            'amount' => $amount, 'status' => 'unknown',
            'checkout_purchase' => $purchase === null ? null : json_encode($purchase, JSON_THROW_ON_ERROR),
        ]);

        $payload = [
            'apikey' => $config['key'], 'nama_project' => $config['project'],
            'ref_id' => $id, 'amount' => $amount,
        ];
        if ($expiryMinutes !== null) {
            $payload['expired'] = $expiryMinutes;
        }

        try {
            $response = Http::acceptJson()->timeout(10)->post('https://api.goqris.web.id/order', $payload);
        } catch (ConnectionException) {
            return $id;
        }

        $data = $response->json('data');
        $qr = data_get($data, 'payment_detail.qr_string');
        if ($response->successful() && data_get($data, 'ref_id') === $id
            && data_get($data, 'amount') === $amount
            && is_string(data_get($data, 'trx_id')) && data_get($data, 'trx_id') !== ''
            && is_int(data_get($data, 'total_amount')) && $data['total_amount'] > 0
            && is_string($qr) && $qr !== '' && strlen($qr) <= 1000
            && is_string(data_get($data, 'expires_at'))
            && data_get($data, 'payment_status') === 'pending') {
            $row->where('status', 'unknown')->update([
                'status' => 'pending', 'trx_id' => $data['trx_id'], 'total' => $data['total_amount'],
                'qr' => $qr, 'expires_at' => Carbon::parse($data['expires_at'])->utc(),
            ]);
        } elseif ($response->clientError() && !in_array($response->status(), [408, 409], true)) {
            $row->update(['status' => 'rejected']);
            $message = $response->json('message')
                ?? $response->json('error.message')
                ?? $response->json('error')
                ?? $response->json('data.message');
            if (is_string($message) && trim($message) !== '') {
                $message = str_replace([$config['key'], $config['secret']], '[disembunyikan]', $message);
                session()->put('goqris_order_error.' . $id, Str::limit(trim(strip_tags($message)), 400));
            }
            session()->put('goqris_order_http.' . $id, $response->status());
            logger()->warning('GoQRIS order rejected', ['ref_id' => $id, 'http_status' => $response->status()]);
        }

        $httpStatus = $response->status();

        return $id;
    }

    public function status(string $id)
    {
        return response()->json(['status' => $this->owned($id)->status])
            ->header('Cache-Control', 'no-store');
    }

    public function invoice(string $id)
    {
        return view('goqris-trial', ['trial' => $this->owned($id)]);
    }

    public function callback(Request $request)
    {
        $body = $request->getContent();
        abort_unless(strlen($body) <= 131072, 413);
        abort_unless($request->isJson(), 415);
        $secret = config('goqris-trial.secret');
        abort_unless($secret && hash_equals('sha256='.hash_hmac('sha256', $body, $secret),
            (string) $request->header('X-GoQRIS-Signature')), 401);

        $event = json_decode($body, true);
        $delivery = data_get($event, 'id');
        $id = data_get($event, 'data.ref_id');
        abort_unless(data_get($event, 'event') === 'payment.paid'
            && $request->header('X-GoQRIS-Event') === 'payment.paid'
            && data_get($event, 'version') === '1'
            && is_string($delivery) && preg_match('/^[A-Za-z0-9_-]{1,191}$/D', $delivery)
            && $request->header('X-GoQRIS-Delivery') === $delivery
            && is_string($id) && Str::isUuid($id)
            && data_get($event, 'data.payment_status') === 'paid'
            && data_get($event, 'data.currency') === 'IDR', 400);

        [$transactionId, $metaContext] = DB::transaction(function () use ($event, $id) {
            $row = DB::table('goqris_trials')->where('id', $id);
            $trial = $row->lockForUpdate()->first();
            abort_unless($trial, 404);
            // GoQRIS retries non-2xx deliveries. Wait for the /order mapping before ACK.
            abort_if($trial->status === 'unknown', 503);
            $data = $event['data'];
            abort_unless(in_array($trial->status, ['pending', 'paid'], true)
                && ($data['trx_id'] ?? null) === $trial->trx_id
                && ($data['project_name'] ?? null) === $trial->project
                && ($data['amount'] ?? null) === (int) $trial->amount
                && ($data['total_amount'] ?? null) === (int) $trial->total, 422);

            $transactionId = null;
            $metaContext = [];
            if ($trial->status === 'pending') {
                if ($trial->checkout_purchase) {
                    $purchase = json_decode($trial->checkout_purchase, true, 512, JSON_THROW_ON_ERROR);
                    $transaction = Transaction::create([
                        'user_id' => $trial->user_id,
                        'tryout_id' => $purchase['tryout_id'],
                        'order_id' => $trial->id,
                        'invoice_number' => $trial->id,
                        'amount' => $purchase['price'],
                        'promo_code_id' => PromoCode::whereKey($purchase['promo_id'])->value('id'),
                        'discount_amount' => $purchase['discount'],
                        'unique_code' => (int) $trial->total - max(0, $purchase['price'] - $purchase['discount']),
                        'total_amount' => $trial->total,
                        'status' => 'success',
                        'payment_method' => 'goqris',
                        'verified_by' => 'goqris',
                        'verified_at' => now(),
                    ]);
                    $transactionId = $transaction->id;
                    $metaContext = $purchase['meta_context'] ?? [];
                }
                $row->update(['status' => 'paid']);
            }

            return [$transactionId, $metaContext];
        });

        if ($transactionId !== null) {
            dispatch(static function () use ($transactionId, $metaContext) {
                foreach ([false, true] as $forAdmin) {
                    try {
                        (new SendGoqrisPaymentEmail($transactionId, $forAdmin))->handle();
                    } catch (\Throwable $exception) {
                        report($exception);
                    }
                }
                if ($metaContext && ($purchase = Transaction::find($transactionId))) {
                    app(MetaPurchase::class)->send($purchase, $metaContext);
                }
            })->afterResponse();
        }

        return response()->noContent();
    }

    private function owned(string $id): object
    {
        abort_unless(Str::isUuid($id), 404);
        $trial = DB::table('goqris_trials')->where('id', $id)->where('user_id', auth()->id())->first();
        abort_unless($trial, 404);

        return $trial;
    }
}
