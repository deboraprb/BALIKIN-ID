<?php

namespace App\Notifications;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReportStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Report $report,
        public ReportStatus $newStatus,
        public ?string $note = null,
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
        $isFound = $this->report->type === ReportType::FOUND;
        $detailUrl = $isFound
            ? route('found.show', $this->report->id)
            : route('lost.show', $this->report->id);

        if ($this->newStatus === ReportStatus::PUBLISHED) {
            $title = 'Laporan Anda Berhasil Dipublikasikan';
            $message = "Laporan \"{$this->report->title}\" telah diverifikasi admin dan kini tayang untuk publik.";
            $url = $detailUrl;
        } elseif ($this->newStatus === ReportStatus::REJECTED) {
            $title = 'Laporan Anda Ditolak Admin';
            $message = "Laporan \"{$this->report->title}\" ditolak oleh admin."
                .($this->note ? " Catatan: {$this->note}" : '');
            $url = route('user.reports.index');
        } else {
            $title = 'Status Laporan Diperbarui';
            $message = "Status laporan \"{$this->report->title}\" telah diperbarui oleh admin.";
            $url = route('user.reports.index');
        }

        return [
            'title' => $title,
            'message' => $message,
            'report_id' => $this->report->id,
            'report_title' => $this->report->title,
            'status' => $this->newStatus->value,
            'url' => $url,
        ];
    }
}
