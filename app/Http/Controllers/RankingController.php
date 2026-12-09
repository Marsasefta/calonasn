<?php

namespace App\Http\Controllers;

use App\Models\ExamSession;

class RankingController extends Controller
{
    public function index()
    {
        $period = request('period', 'week');
        if (!in_array($period, ['week', 'month', 'all'], true)) {
            $period = 'week';
        }

        // 1. Ambil sesi ujian yang sudah selesai, diurutkan sesuai Standar BKN:
        // Prioritas: Total Skor DESC -> Skor TKP DESC -> Skor TIU DESC -> Skor TWK DESC
        $sessionsQuery = ExamSession::with('user')
            ->ranked()
            ->where('score_twk', '>', 0)
            ->where('score_tiu', '>', 0)
            ->where('score_tkp', '>', 0);

        if ($period === 'week') {
            $start = now()->startOfWeek();
            $end = now()->endOfWeek();
            $sessionsQuery->where('end_time', '>=', $start);
            $periodLabel = 'Minggu Ini (' . $start->format('d M') . ' – ' . $end->format('d M Y') . ')';
        } elseif ($period === 'month') {
            $sessionsQuery->where('end_time', '>=', now()->startOfMonth());
            $periodLabel = 'Bulan Ini (' . now()->format('F Y') . ')';
        } else {
            $periodLabel = 'Semua Waktu';
        }

        $sessions = $sessionsQuery
            ->orderByDesc('total_score')
            ->orderByDesc('score_tkp')
            ->orderByDesc('score_tiu')
            ->orderByDesc('score_twk')
            ->get();

        // 2. Ambil 1 sesi skor tertinggi per user (Deduplikasi agar 1 orang tidak muncul berulang)
        $uniqueSessions = $sessions->unique('user_id')->values();

        // 3. Mapping data peringkat lengkap dengan kalkulasi Passing Grade (TWK >= 65, TIU >= 80, TKP >= 166)
        $myUserId = auth()->id();
        $rankings = $uniqueSessions->map(function ($session, $index) use ($myUserId) {
            $duration = '-';
            if ($session->start_time && $session->end_time) {
                $seconds = abs($session->end_time->diffInSeconds($session->start_time));
                $minutes = intdiv($seconds, 60);
                $secondsRemaining = $seconds % 60;
                $duration = sprintf('%d Menit %02d Detik', $minutes, $secondsRemaining);
            }

            $twk = $session->score_twk ?? 0;
            $tiu = $session->score_tiu ?? 0;
            $tkp = $session->score_tkp ?? 0;
            $total = $session->total_score ?? 0;

            // Standar Passing Grade SKD Resmi BKN
            $isPassed = ($twk >= 65 && $tiu >= 80 && $tkp >= 166);

            return [
                'rank' => $index + 1,
                'user_id' => $session->user_id,
                'name' => ($myUserId && (int) $session->user_id === (int) $myUserId)
                    ? ($session->user?->name ?? 'Peserta')
                    : ($session->user?->maskedName() ?? 'Peserta'),
                'twk' => $twk,
                'tiu' => $tiu,
                'tkp' => $tkp,
                'total' => $total,
                'time' => $duration,
                'is_passed' => $isPassed,
            ];
        })->toArray();

        // 4. Cari posisi peringkat user yang sedang login
        $myRank = collect($rankings)->firstWhere('user_id', $myUserId);
        $totalParticipants = count($rankings);

        return view('user.rangking.ranking', compact('rankings', 'myRank', 'totalParticipants', 'period', 'periodLabel'));
    }
}
