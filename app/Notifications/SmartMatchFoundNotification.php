<?php

namespace App\Notifications;

use App\Models\ReportMatch;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SmartMatchFoundNotification extends Notification
{
    use Queueable;

    public function __construct(
        public ReportMatch $match,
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
        $lostTitle = $this->match->lostReport?->title ?? 'Laporan Hilang';
        $foundTitle = $this->match->foundReport?->title ?? 'Barang Temuan';
        $percent = $this->match->scorePercentage();

        if ($this->recipientRole === 'lost_owner') {
            $title = "SmartMatch: Kemungkinan Kecocokan ({$percent}%)";
            $message = "Ditemukan barang \"{$foundTitle}\" yang memiliki kemungkinan kecocokan {$percent}% dengan laporan kehilangan \"{$lostTitle}\" Anda.";
        } else {
            $title = "SmartMatch: Kemungkinan Kecocokan ({$percent}%)";
            $message = "Laporan barang hilang \"{$lostTitle}\" memiliki kemungkinan kecocokan {$percent}% dengan barang temuan \"{$foundTitle}\" yang Anda laporkan.";
        }

        return [
            'title' => $title,
            'message' => $message,
            'match_id' => $this->match->id,
            'lost_report_id' => $this->match->lost_report_id,
            'found_report_id' => $this->match->found_report_id,
            'confidence_score' => (float) $this->match->confidence_score,
            'recipient_role' => $this->recipientRole,
            'url' => route('user.matches.index'),
        ];
    }
}
