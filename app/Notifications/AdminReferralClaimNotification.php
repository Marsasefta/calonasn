<?php

namespace App\Notifications;

use App\Models\ReferralClaim;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AdminReferralClaimNotification extends Notification
{
    use Queueable;

    public function __construct(protected ReferralClaim $claim)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $userName = $this->claim->user->name ?? 'Peserta';
        $userEmail = $this->claim->user->email ?? '-';
        $amount = number_format((int) $this->claim->amount, 0, ',', '.');
        $method = strtoupper((string) ($this->claim->payout_method ?? 'pulsa'));

        return (new MailMessage)
            ->subject("[Klaim Referral] Pengajuan Bonus Rp {$amount} oleh {$userName}")
            ->greeting('Halo Admin CalonASN.id,')
            ->line("Peserta **{$userName}** ({$userEmail}) baru saja mengajukan klaim bonus referral.")
            ->line('Detail pengajuan:')
            ->line('• Nominal Bonus: Rp ' . $amount)
            ->line('• Metode Pencairan: ' . $method)
            ->line('• Nomor Tujuan: ' . $this->claim->phone)
            ->line('• Jumlah Referral: ' . $this->claim->referral_count . ' pembeli')
            ->action('Kelola Klaim Referral', route('admin.referral.index'))
            ->line('Mohon segera diproses di panel admin.');
    }
}
