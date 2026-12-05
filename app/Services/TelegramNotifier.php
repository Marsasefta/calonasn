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

            Http::timeout(5)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'HTML',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim notifikasi Telegram peserta baru', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
