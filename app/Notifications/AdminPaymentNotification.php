<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminPaymentNotification extends Notification
{
    use Queueable;

    protected $transaction;

    // 1. Tangkap data transaksi dari controller
    public function __construct($transaction)
    {
        $this->transaction = $transaction;
    }

    // 2. Tentukan media pengiriman via Email (Mail)
    public function via($notifiable)
    {
        return ['mail'];
    }

    // 3. Struktur isi email khusus Admin (mendukung Auto-ACC AI maupun Verifikasi Manual)
    public function toMail($notifiable)
    {
        $userName = $this->transaction->user->name ?? 'Peserta';
        $userEmail = $this->transaction->user->email ?? '-';
        $tryoutTitle = $this->transaction->tryout->title ?? 'Paket Tryout';
        $nominal = number_format((int) $this->transaction->total_amount, 0, ',', '.');
        $isAutoApproved = in_array($this->transaction->verified_by, ['ai', 'gopay_notif', 'goqris'], true) && $this->transaction->status === 'success';
        $autoLabel = match ($this->transaction->verified_by) {
            'gopay_notif' => 'Notif GoPay Merchant',
            'goqris' => 'GoQRIS',
            default => 'AI',
        };

        if ($isAutoApproved) {
            $mail = (new MailMessage)
                ->subject("[Auto-ACC {$autoLabel}] Pembayaran Lunas: Invoice #" . $this->transaction->invoice_number)
                ->greeting('Halo Admin CalonASN.id,')
                ->line($this->transaction->verified_by === 'goqris'
                    ? "Pembayaran peserta **{$userName}** ({$userEmail}) telah diverifikasi otomatis oleh GoQRIS. Paket **{$tryoutTitle}** sudah aktif."
                    : "Peserta **{$userName}** ({$userEmail}) telah melakukan pembayaran dan **sudah dikonfirmasi otomatis (Auto-ACC) oleh {$autoLabel}** sehingga status akunnya kini sudah **Premium**.")
                ->line('Detail transaksi:')
                ->line('• No. Invoice: ' . $this->transaction->invoice_number)
                ->line('• Paket: ' . $tryoutTitle)
                ->line('• Total Pembayaran: Rp ' . $nominal);

            if (!empty($this->transaction->ai_notes)) {
                $mail->line('• Hasil Analisis AI: ' . $this->transaction->ai_notes);
            }

            return $mail
                ->action('Lihat Data Transaksi', route('admin.transactions.index'))
                ->line('Email ini dikirim sebagai pemberitahuan otomatis agar admin tetap memantau transaksi yang masuk.');
        }

        $mail = (new MailMessage)
            ->subject('[Perlu Verifikasi] Konfirmasi Pembayaran Baru: Invoice #' . $this->transaction->invoice_number)
            ->greeting('Halo Admin CalonASN.id,')
            ->line("Peserta **{$userName}** ({$userEmail}) telah mengunggah bukti pembayaran dan **membutuhkan verifikasi manual Admin**.")
            ->line('Berikut adalah detail transaksinya:')
            ->line('• No. Invoice: ' . $this->transaction->invoice_number)
            ->line('• Paket: ' . $tryoutTitle)
            ->line('• Total Pembayaran: Rp ' . $nominal);

        if (!empty($this->transaction->ai_notes)) {
            $mail->line('• Catatan AI: ' . $this->transaction->ai_notes);
        }

        return $mail
            ->action('Verifikasi Pembayaran', route('admin.transactions.index'))
            ->line('Mohon segera lakukan pengecekan pada mutasi rekening/QRIS untuk mengaktifkan akses ujian user.');
    }
}
