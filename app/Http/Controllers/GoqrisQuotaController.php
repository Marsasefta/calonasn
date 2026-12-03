<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class GoqrisQuotaController extends Controller
{
    public function index(): View
    {
        $key = config('goqris-trial.key');
        if (!$key) {
            return $this->error('API key GoQRIS belum dikonfigurasi.');
        }

        try {
            $response = Http::acceptJson()->connectTimeout(3)->timeout(8)
                ->post('https://api.goqris.web.id/profile', ['apikey' => $key]);
        } catch (ConnectionException) {
            return $this->error('Koneksi ke GoQRIS gagal. Silakan muat ulang.');
        }

        if (!$response->successful()) {
            return $this->error('Gagal membaca kuota GoQRIS (HTTP ' . $response->status() . ').');
        }

        $profile = $response->json('data');
        $validator = validator(is_array($profile) ? $profile : [], [
            'usage' => ['required', 'integer', 'min:0'],
            'limit' => ['required', 'integer', 'min:0'],
            'plan' => ['nullable', 'string'],
            'reset_at' => ['nullable', 'date'],
        ]);
        if ($validator->fails()) {
            return $this->error('Respons GoQRIS tidak memuat data kuota yang valid.');
        }

        $data = $validator->validated();
        $usage = (int) $data['usage'];
        $limit = (int) $data['limit'];
        $quota = [
            'usage' => $usage,
            'limit' => $limit,
            'remaining' => max(0, $limit - $usage),
            'plan' => $data['plan'] ?? '—',
            'reset' => isset($data['reset_at'])
                ? Carbon::parse($data['reset_at'], 'Asia/Jakarta')->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB'
                : '—',
        ];

        return view('admin.goqris-quota', compact('quota'));
    }

    private function error(string $message): View
    {
        return view('admin.goqris-quota', ['quota' => null, 'quotaError' => $message]);
    }
}
