<?php

namespace App\Models;

use App\Enums\ReportFlagStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['report_id', 'reason', 'details'])]
class ReportFlag extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => ReportFlagStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Daftar alasan pelaporan mencurigakan.
     *
     * @return array<string, string>
     */
    public static function reasonOptions(): array
    {
        return [
            'fake_info' => 'Informasi palsu atau menyesatkan',
            'suspected_fraud' => 'Indikasi penipuan / penyalahgunaan',
            'spam' => 'Spam atau laporan duplikat',
            'inappropriate' => 'Konten atau foto tidak pantas',
            'other' => 'Alasan mencurigakan lainnya',
        ];
    }

    public function reasonLabel(): string
    {
        return self::reasonOptions()[$this->reason] ?? ucfirst(str_replace('_', ' ', $this->reason));
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class)->withTrashed();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
