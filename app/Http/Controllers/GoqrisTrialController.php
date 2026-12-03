<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoqrisTrialController extends Controller
{
    public function show(Request $request)
    {
        $trial = $request->filled('invoice') ? $this->owned($request->string('invoice')->toString()) : null;

        return view('goqris-trial', compact('trial'));
    }

    public function create(Request $request)
    {
        $validated = $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:100000']]);
        $amount = (int) $validated['amount'];
        $config = config('goqris-trial');
        abort_unless($config['key'] && $config['secret'] && $config['project'], 503,
            'Konfigurasi GoQRIS belum lengkap.');

        $id = (string) Str::uuid();
        $row = DB::table('goqris_trials')->where('id', $id);
        DB::table('goqris_trials')->insert([
            'id' => $id, 'user_id' => auth()->id(), 'project' => $config['project'],
            'amount' => $amount, 'status' => 'unknown',
        ]);

        try {
            $response = Http::acceptJson()->timeout(10)->post('https://api.goqris.web.id/order', [
                'apikey' => $config['key'], 'nama_project' => $config['project'],
                'ref_id' => $id, 'amount' => $amount, 'expired' => 5,
            ]);
        } catch (ConnectionException) {
            return redirect()->route('goqris-trial.show', ['invoice' => $id]);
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
        }

        return redirect()->route('goqris-trial.show', ['invoice' => $id])
            ->with('goqris_http', $response->status());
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

        DB::transaction(function () use ($event, $id) {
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

            if ($trial->status === 'pending') {
                $row->update(['status' => 'paid']);
            }
        });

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
