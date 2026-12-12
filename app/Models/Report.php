<?php

namespace App\Models;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['category_id', 'type', 'title', 'description', 'color', 'additional_info', 'event_at', 'location_area'])]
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

    public function flags(): HasMany
    {
        return $this->hasMany(ReportFlag::class);
    }

    /**
     * Daftar warna umum yang disarankan pada formulir dan filter pencarian.
     *
     * @return array<int, string>
     */
    public static function colorSuggestions(): array
    {
        return [
            'Hitam', 'Putih', 'Abu-abu', 'Merah', 'Biru', 'Hijau', 'Kuning',
            'Cokelat', 'Oranye', 'Ungu', 'Merah Muda', 'Perak', 'Emas',
        ];
    }

    public function scopePublishedOfType(Builder $query, ?ReportType $type = null): Builder
    {
        $query->where('status', ReportStatus::PUBLISHED->value);

        if ($type !== null) {
            $query->whereRaw('LOWER(type) = ?', [strtolower($type->value)]);
        }

        return $query;
    }

    /**
     * Terapkan filter pencarian: kata kunci (nama, deskripsi, lokasi, warna),
     * kategori, lokasi, warna, serta rentang tanggal kejadian.
     *
     * @param  array{q?: ?string, category?: mixed, location?: ?string, color?: ?string, date_from?: ?string, date_to?: ?string}  $filters
     */
    public function scopeFilterBy(Builder $query, array $filters): Builder
    {
        $keyword = trim((string) ($filters['q'] ?? ''));
        $location = trim((string) ($filters['location'] ?? ''));
        $color = trim((string) ($filters['color'] ?? ''));
        $dateFrom = self::validDate($filters['date_from'] ?? null);
        $dateTo = self::validDate($filters['date_to'] ?? null);

        return $query
            ->when($keyword !== '', function (Builder $query) use ($keyword) {
                $like = '%'.$keyword.'%';
                $query->where(function (Builder $sub) use ($like) {
                    $sub->where('title', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhere('location_area', 'like', $like)
                        ->orWhere('color', 'like', $like);
                });
            })
            ->when(filled($filters['category'] ?? null), fn (Builder $query) => $query->where('category_id', (int) $filters['category']))
            ->when($location !== '', fn (Builder $query) => $query->where('location_area', 'like', '%'.$location.'%'))
            ->when($color !== '', fn (Builder $query) => $query->where('color', 'like', '%'.$color.'%'))
            ->when($dateFrom !== null, fn (Builder $query) => $query->whereDate('event_at', '>=', $dateFrom))
            ->when($dateTo !== null, fn (Builder $query) => $query->whereDate('event_at', '<=', $dateTo));
    }

    private static function validDate(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $value : null;
    }
}
