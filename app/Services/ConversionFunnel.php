<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ConversionFunnel
{
    private const STAGES = [
        'registered' => 'Daftar',
        'demo_started' => 'Mulai demo',
        'demo_finished' => 'Selesai demo',
        'packages_viewed' => 'Lihat paket',
        'invoice_created' => 'Tagihan dibuat',
        'proof_uploaded' => 'Bukti diunggah',
        'payment_succeeded' => 'Pembayaran berhasil',
    ];

    public static function report(): array
    {
        $cohort = DB::table('conversion_events')
            ->where('stage', 'registered')
            ->where('occurred_at', '<=', now()->subDays(7));

        $total = (clone $cohort)->count();
        $counts = DB::query()->fromSub($cohort, 'registrations')
            ->join('conversion_events as events', 'events.user_id', '=', 'registrations.user_id')
            ->whereColumn('events.occurred_at', '>=', 'registrations.occurred_at')
            ->whereRaw('events.occurred_at < DATE_ADD(registrations.occurred_at, INTERVAL 7 DAY)')
            ->selectRaw('events.stage, COUNT(DISTINCT events.user_id) as users')
            ->groupBy('events.stage')
            ->pluck('users', 'events.stage');

        $rows = [];
        foreach (self::STAGES as $stage => $label) {
            $count = $counts->get($stage, 0);
            $rows[] = [$label, $count, $total ? number_format(100 * $count / $total, 1) . '%' : '—'];
        }

        return ['total' => $total, 'rows' => $rows];
    }

    public static function record(string $stage, int $userId, int $referenceId = 0): void
    {
        try {
            DB::table('conversion_events')->insertOrIgnore([
                'user_id' => $userId,
                'stage' => $stage,
                'reference_id' => $referenceId,
                'occurred_at' => now(),
            ]);
        } catch (\Illuminate\Database\QueryException $exception) {
            report($exception);
        }
    }
}
