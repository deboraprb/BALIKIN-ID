<?php

namespace App\Models;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'type', 'title', 'description', 'event_at', 'location_area'])]
#[Hidden(['user_id', 'private_location_details', 'private_identification_details'])]
class Report extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => ReportType::class,
            'status' => ReportStatus::class,
            'event_at' => 'datetime',
            'published_at' => 'datetime',
            'private_location_details' => 'encrypted',
            'private_identification_details' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function lostMatches(): HasMany
    {
        return $this->hasMany(ReportMatch::class, 'lost_report_id');
    }

    public function foundMatches(): HasMany
    {
        return $this->hasMany(ReportMatch::class, 'found_report_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }
}
