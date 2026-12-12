<?php

namespace App\Models;

use App\Enums\MatchSource;
use App\Enums\MatchStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['lost_report_id', 'found_report_id', 'confidence_score', 'source'])]
#[Hidden(['reviewed_by'])]
class ReportMatch extends Model
{
    use HasFactory;

    protected $table = 'matches';

    protected function casts(): array
    {
        return [
            'status' => MatchStatus::class,
            'source' => MatchSource::class,
            'confidence_score' => 'decimal:4',
            'reviewed_at' => 'datetime',
        ];
    }

    public function lostReport(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'lost_report_id');
    }

    public function foundReport(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'found_report_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scorePercentage(): int
    {
        return (int) round(((float) $this->confidence_score) * 100);
    }
}
