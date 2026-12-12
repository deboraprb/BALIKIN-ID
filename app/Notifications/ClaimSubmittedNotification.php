<?php

namespace App\Notifications;

use App\Enums\ReportType;
use App\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ClaimSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Claim $claim,
        public string $recipientRole,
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
        $report = $this->claim->report;
        $reportTitle = $report?->title ?? 'Laporan #'.$this->claim->report_id;
        $isFound = $report?->type === ReportType::FOUND;

        if ($this->recipientRole === 'claimant') {
            $title = $isFound ? 'Klaim Kepemilikan Sedang Diperiksa' : 'Klaim Penemuan Sedang Diperiksa';
            $message = "Pengajuan klaim Anda untuk laporan \"{$reportTitle}\" telah diterima dan sedang diperiksa oleh admin.";
            $url = route('user.claims.index');
        } else {
            $title = 'Ada Pengajuan Klaim Baru pada Laporan Anda';
            $message = "Seseorang mengajukan klaim pada laporan \"{$reportTitle}\". Admin sedang memverifikasi kecocokan bukti terlebih dahulu.";
            $url = route('user.reports.index');
        }

        return [
            'title' => $title,
            'message' => $message,
            'claim_id' => $this->claim->id,
            'report_id' => $this->claim->report_id,
            'report_title' => $reportTitle,
            'recipient_role' => $this->recipientRole,
            'url' => $url,
        ];
    }
}
