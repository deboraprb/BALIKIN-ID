<?php

namespace App\Notifications;

use App\Enums\ReportType;
use App\Models\Claim;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ClaimMatchedNotification extends Notification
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
        $claimantName = $this->claim->claimant?->name ?? 'Pengguna';
        $isFoundReport = ($report?->type instanceof ReportType ? $report->type : ReportType::tryFrom(strtoupper((string) $report?->type))) === ReportType::FOUND;

        if ($this->recipientRole === 'claimant') {
            $title = $isFoundReport ? 'Klaim Kepemilikan Disetujui!' : 'Klaim Penemuan Disetujui!';
            $message = $isFoundReport
                ? "Klaim kepemilikan Anda untuk laporan barang temuan \"{$reportTitle}\" telah diverifikasi cocok oleh admin. Status laporan kini telah selesai."
                : "Klaim penemuan Anda untuk laporan barang hilang \"{$reportTitle}\" telah diverifikasi cocok oleh admin. Status laporan kini telah selesai.";
        } else {
            $title = 'Klaim Barang Dinyatakan Cocok!';
            $message = $isFoundReport
                ? "Klaim kepemilikan dari {$claimantName} pada laporan barang temuan \"{$reportTitle}\" telah disetujui admin. Status laporan diperbarui menjadi selesai."
                : "Kabar baik! Klaim penemuan dari {$claimantName} untuk laporan barang hilang \"{$reportTitle}\" dinyatakan cocok oleh admin. Status laporan diperbarui menjadi selesai.";
        }

        return [
            'title' => $title,
            'message' => $message,
            'claim_id' => $this->claim->id,
            'report_id' => $this->claim->report_id,
            'report_title' => $reportTitle,
            'recipient_role' => $this->recipientRole,
            'url' => route('user.dashboard'),
        ];
    }
}
