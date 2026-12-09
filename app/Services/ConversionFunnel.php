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
        'checkout_opened' => 'Buka checkout',
        'invoice_created' => 'Tagihan dibuat',
        'payment_succeeded' => 'Pembayaran berhasil',
    ];

    public static function report(string $period = 'cohort_7d'): array
    {
        $validPeriods = ['cohort_7d', 'today', 'last_7d', 'all'];
        if (!in_array($period, $validPeriods, true)) {
            $period = 'cohort_7d';
        }

        $cohort = DB::table('conversion_events')->where('stage', 'registered');

        if ($period === 'cohort_7d') {
            $cohort->where('occurred_at', '<=', now()->subDays(7));
        } elseif ($period === 'today') {
            $cohort->where('occurred_at', '>=', now()->startOfDay());
        } elseif ($period === 'last_7d') {
            $cohort->where('occurred_at', '>=', now()->subDays(7));
        }

        $total = (clone $cohort)->count();

        $eventsQuery = DB::query()->fromSub($cohort, 'registrations')
            ->join('conversion_events as events', 'events.user_id', '=', 'registrations.user_id')
            ->whereColumn('events.occurred_at', '>=', 'registrations.occurred_at');

        if ($period === 'cohort_7d') {
            $eventsQuery->whereRaw('events.occurred_at < DATE_ADD(registrations.occurred_at, INTERVAL 7 DAY)');
        }

        $counts = $eventsQuery
            ->selectRaw('events.stage, COUNT(DISTINCT events.user_id) as users')
            ->groupBy('events.stage')
            ->pluck('users', 'events.stage');

        $rows = [];
        $prevCount = null;
        foreach (self::STAGES as $stage => $label) {
            $count = (int) $counts->get($stage, 0);
            $pctTotal = $total > 0 ? round(100 * $count / $total, 1) : null;
            $pctPrev = ($prevCount !== null && $prevCount > 0) ? round(100 * $count / $prevCount, 1) : null;

            $rows[] = [
                'label' => $label,
                'count' => $count,
                'pct_total' => $pctTotal !== null ? number_format($pctTotal, 1) . '%' : '—',
                'pct_num' => $pctTotal ?? 0,
                'pct_prev' => $pctPrev !== null ? number_format($pctPrev, 1) . '%' : '—',
            ];
            $prevCount = $count;
        }

        $publicDemo = DB::table('conversion_events')
            ->where('user_id', 0)
            ->whereIn('stage', ['public_demo_started', 'public_demo_finished'])
            ->selectRaw('stage, COUNT(*) as sessions')
            ->groupBy('stage')
            ->pluck('sessions', 'stage');

        $publicDemoStarted = (int) $publicDemo->get('public_demo_started', 0);
        $publicDemoFinished = (int) $publicDemo->get('public_demo_finished', 0);
        $publicDemoRate = $publicDemoStarted > 0
            ? number_format(100 * $publicDemoFinished / $publicDemoStarted, 1) . '%'
            : '—';

        return [
            'period' => $period,
            'total' => $total,
            'rows' => $rows,
            'publicDemoStarted' => $publicDemoStarted,
            'publicDemoFinished' => $publicDemoFinished,
            'publicDemoRate' => $publicDemoRate,
        ];
    }

    public static function recordPublicDemo(string $sessionId, bool $finished): void
    {
        // Reserve user ID 0 for anonymous events and store only a session fingerprint.
        $reference = (int) hexdec(substr(hash('sha256', $sessionId), 0, 15));
        self::record('public_demo_started', 0, $reference);
        if ($finished) {
            self::record('public_demo_finished', 0, $reference);
        }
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
