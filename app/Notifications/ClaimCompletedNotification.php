<?php

namespace App\Notifications;

use App\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ClaimCompletedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Claim $claim,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $reportTitle = $this->claim->report?->title ?? 'Laporan #'.$this->claim->report_id;

        return [
            'title' => 'Barang Berhasil Dikembalikan!',
            'message' => "Serah terima barang pada laporan \"{$reportTitle}\" telah dikonfirmasi selesai (Completed). Terima kasih telah menjaga kejujuran bersama Balikin.ID.",
            'claim_id' => $this->claim->id,
            'report_id' => $this->claim->report_id,
            'report_title' => $reportTitle,
            'url' => route('user.dashboard'),
        ];
    }
}
