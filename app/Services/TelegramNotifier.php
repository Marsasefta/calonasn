<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramNotifier
{
    public static function notifyNewUser(User $user, string $source = 'Manual'): void
    {
        $token = (string) config('services.telegram.bot_token', '');
        $chatId = (string) config('services.telegram.chat_id', '');

        if ($token === '' || $chatId === '') {
            return;
        }

        try {
            $totalUsers = User::where('role', '!=', 'admin')->count();
            $text = "👤 <b>Peserta Baru Mendaftar!</b>\n\n"
                . "• <b>Nama:</b> " . e($user->name) . "\n"
                . "• <b>Email:</b> " . e($user->email) . "\n"
                . "• <b>Metode:</b> " . e($source) . "\n"
                . "• <b>Waktu:</b> " . now()->setTimezone('Asia/Jakarta')->format('d M Y H:i') . " WIB\n"
                . "• <b>Total Peserta:</b> " . number_format($totalUsers, 0, ',', '.');

            $response = Http::timeout(10)->retry(2, 500, throw: false)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
            ]);

            if ($response->failed()) {
                Log::warning('Respons gagal dari Telegram peserta baru', [
                    'user_id' => $user->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi Telegram peserta baru', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public static function notifyReferralClaim(\App\Models\ReferralClaim $claim): void
    {
        $token = (string) config('services.telegram.bot_token', '');
        $chatId = (string) config('services.telegram.chat_id', '');

        if ($token === '' || $chatId === '') {
            return;
        }

        try {
            $userName = $claim->user->name ?? 'Peserta';
            $userEmail = $claim->user->email ?? '-';
            $amount = number_format((int) $claim->amount, 0, ',', '.');
            $method = strtoupper((string) ($claim->payout_method ?? 'pulsa'));

            $text = "🎁 <b>Klaim Bonus Referral Baru!</b>\n\n"
                . "• <b>Peserta:</b> " . e($userName) . " (" . e($userEmail) . ")\n"
                . "• <b>Nominal:</b> Rp {$amount}\n"
                . "• <b>Metode:</b> " . e($method) . "\n"
                . "• <b>Nomor Tujuan:</b> " . e($claim->phone) . "\n"
                . "• <b>Jumlah Referral:</b> {$claim->referral_count} pembeli";

            $response = Http::timeout(10)->retry(2, 500, throw: false)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
            ]);

            if ($response->failed()) {
                Log::warning('Respons gagal dari Telegram peserta baru', [
                    'user_id' => $user->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi Telegram klaim referral', [
                'claim_id' => $claim->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
