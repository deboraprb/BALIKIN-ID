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
        $claimant = $this->claim->claimant;
        $reporter = $report?->user;
        $claimantName = $claimant?->name ?? 'Pengguna';
        $isFoundReport = ($report?->type instanceof ReportType ? $report->type : ReportType::tryFrom(strtoupper((string) $report?->type))) === ReportType::FOUND;

        if ($this->recipientRole === 'claimant') {
            $counterpart = $reporter;
            $counterpartContact = $this->formatContact($counterpart?->name, $counterpart?->phone, $counterpart?->email);
            $title = $isFoundReport ? 'Klaim Kepemilikan Disetujui!' : 'Klaim Penemuan Disetujui!';
            $message = $isFoundReport
                ? "Klaim kepemilikan Anda untuk laporan barang temuan \"{$reportTitle}\" telah diverifikasi cocok oleh admin. Silakan koordinasikan serah terima dengan pelapor ({$counterpartContact}), lalu konfirmasi selesai setelah barang diterima."
                : "Klaim penemuan Anda untuk laporan barang hilang \"{$reportTitle}\" telah diverifikasi cocok oleh admin. Silakan koordinasikan serah terima dengan pemilik ({$counterpartContact}), lalu konfirmasi selesai setelah barang diserahkan.";
        } else {
            $counterpart = $claimant;
            $counterpartContact = $this->formatContact($counterpart?->name, $counterpart?->phone, $counterpart?->email);
            $title = 'Klaim Barang Dinyatakan Cocok!';
            $message = $isFoundReport
                ? "Klaim kepemilikan dari {$claimantName} pada laporan barang temuan \"{$reportTitle}\" telah disetujui admin. Silakan koordinasikan serah terima dengan pengklaim ({$counterpartContact}), lalu konfirmasi selesai."
                : "Kabar baik! Klaim penemuan dari {$claimantName} untuk laporan barang hilang \"{$reportTitle}\" dinyatakan cocok oleh admin. Silakan koordinasikan serah terima ({$counterpartContact}), lalu konfirmasi selesai setelah barang diterima.";
        }

        return [
            'title' => $title,
            'message' => $message,
            'claim_id' => $this->claim->id,
            'report_id' => $this->claim->report_id,
            'report_title' => $reportTitle,
            'recipient_role' => $this->recipientRole,
            'counterpart_name' => $counterpart?->name,
            'counterpart_phone' => $counterpart?->phone,
            'counterpart_email' => $counterpart?->email,
            'url' => route('user.dashboard'),
        ];
    }

    private function formatContact(?string $name, ?string $phone, ?string $email): string
    {
        $parts = array_filter([
            $name,
            $phone ? 'Telp/WA: '.$phone : null,
            $email,
        ]);

        return $parts !== [] ? implode(' | ', $parts) : 'lihat detail di dasbor';
    }
}
