<?php

namespace App\Services;

use App\Enums\MatchSource;
use App\Enums\MatchStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Report;
use App\Models\ReportMatch;
use App\Notifications\SmartMatchFoundNotification;
use Illuminate\Support\Collection;

class SmartMatchService
{
    public const float MIN_CONFIDENCE_SCORE = 0.45;

    /**
     * Kata umum bahasa Indonesia yang diabaikan saat membandingkan teks.
     *
     * @var array<int, string>
     */
    private const array STOPWORDS = [
        'dan', 'yang', 'di', 'ke', 'dari', 'dengan', 'untuk', 'pada',
        'ini', 'itu', 'ada', 'atau', 'juga', 'sudah', 'saya', 'milik',
        'barang', 'hilang', 'ditemukan', 'temuan', 'sebuah', 'warna',
        'dekat', 'sekitar', 'area', 'gedung',
    ];

    /**
     * Jalankan SmartMatch untuk satu laporan berstatus PUBLISHED.
     *
     * @return Collection<int, ReportMatch>
     */
    public function matchForReport(Report $report, bool $notify = true): Collection
    {
        if ($report->status !== ReportStatus::PUBLISHED) {
            return collect();
        }

        $report->loadMissing(['category', 'user']);

        $isLost = $report->type === ReportType::LOST;
        $oppositeType = $isLost ? ReportType::FOUND : ReportType::LOST;

        $candidates = Report::query()
            ->with(['category', 'user'])
            ->publishedOfType($oppositeType)
            ->where('user_id', '!=', $report->user_id)
            ->get();

        $matched = collect();

        foreach ($candidates as $candidate) {
            $lostReport = $isLost ? $report : $candidate;
            $foundReport = $isLost ? $candidate : $report;

            $score = $this->calculateScore($lostReport, $foundReport);

            $existing = ReportMatch::query()
                ->where('lost_report_id', $lostReport->id)
                ->where('found_report_id', $foundReport->id)
                ->first();

            if ($score < self::MIN_CONFIDENCE_SCORE) {
                continue;
            }

            if ($existing) {
                if ($existing->status === MatchStatus::PROPOSED) {
                    $existing->confidence_score = number_format($score, 4, '.', '');
                    $existing->save();
                    $matched->push($existing);
                }

                continue;
            }

            $match = new ReportMatch;
            $match->lost_report_id = $lostReport->id;
            $match->found_report_id = $foundReport->id;
            $match->status = MatchStatus::PROPOSED;
            $match->confidence_score = number_format($score, 4, '.', '');
            $match->source = MatchSource::SYSTEM;
            $match->save();

            $match->setRelation('lostReport', $lostReport);
            $match->setRelation('foundReport', $foundReport);

            if ($notify) {
                $this->notifyUsers($match);
            }

            $matched->push($match);
        }

        return $matched;
    }

    /**
     * Pindai seluruh laporan PUBLISHED (hilang vs temuan) dan buat kecocokan baru.
     */
    public function scanAllPublished(bool $notify = true): int
    {
        $lostReports = Report::query()
            ->with(['category', 'user'])
            ->publishedOfType(ReportType::LOST)
            ->get();

        $createdCount = 0;

        foreach ($lostReports as $lostReport) {
            $beforeIds = ReportMatch::query()
                ->where('lost_report_id', $lostReport->id)
                ->pluck('id')
                ->all();

            $results = $this->matchForReport($lostReport, $notify);

            foreach ($results as $match) {
                if (! in_array($match->id, $beforeIds, true)) {
                    $createdCount++;
                }
            }
        }

        return $createdCount;
    }

    /**
     * Tandai semua rekomendasi proposed terkait laporan ini menjadi kedaluwarsa.
     */
    public function expireForReport(Report $report): int
    {
        return ReportMatch::query()
            ->where('status', MatchStatus::PROPOSED->value)
            ->where(function ($query) use ($report): void {
                $query->where('lost_report_id', $report->id)
                    ->orWhere('found_report_id', $report->id);
            })
            ->update([
                'status' => MatchStatus::EXPIRED->value,
                'updated_at' => now(),
            ]);
    }

    /**
     * Hitung skor kecocokan antara laporan hilang dan laporan temuan (0.0000 - 1.0000).
     */
    public function calculateScore(Report $lost, Report $found): float
    {
        $categoryScore = $this->scoreCategory($lost, $found);
        $textScore = $this->scoreText($lost, $found);
        $colorScore = $this->scoreColor($lost, $found);
        $locationScore = $this->scoreLocation($lost, $found);
        $dateScore = $this->scoreDate($lost, $found);

        $total = ($categoryScore * 0.25)
            + ($textScore * 0.30)
            + ($colorScore * 0.15)
            + ($locationScore * 0.20)
            + ($dateScore * 0.10);

        return round(min(1.0, max(0.0, $total)), 4);
    }

    /**
     * Daftar alasan mengapa dua laporan dinilai memiliki kemungkinan cocok.
     *
     * @return array<int, string>
     */
    public function explainMatch(Report $lost, Report $found): array
    {
        $reasons = [];

        if ($this->scoreCategory($lost, $found) >= 1.0) {
            $reasons[] = 'Kategori sama ('.($lost->category?->name ?? 'sama').')';
        }

        if ($this->scoreText($lost, $found) >= 0.45) {
            $reasons[] = 'Nama atau ciri barang mirip';
        }

        if ($this->scoreColor($lost, $found) >= 0.7) {
            $reasons[] = 'Warna barang cocok';
        }

        if ($this->scoreLocation($lost, $found) >= 0.5) {
            $reasons[] = 'Lokasi berdekatan';
        }

        if ($this->scoreDate($lost, $found) >= 0.5) {
            $reasons[] = 'Waktu kejadian berdekatan';
        }

        if ($reasons === []) {
            $reasons[] = 'Memiliki kemiripan karakteristik umum';
        }

        return $reasons;
    }

    private function scoreCategory(Report $lost, Report $found): float
    {
        return (int) $lost->category_id === (int) $found->category_id ? 1.0 : 0.0;
    }

    private function scoreText(Report $lost, Report $found): float
    {
        $lostTitle = $this->normalizeText((string) $lost->title);
        $foundTitle = $this->normalizeText((string) $found->title);

        if ($lostTitle === '' || $foundTitle === '') {
            return 0.0;
        }

        if ($lostTitle === $foundTitle) {
            return 1.0;
        }

        $titlePercent = 0.0;
        similar_text($lostTitle, $foundTitle, $titlePercent);
        $titleCharScore = $titlePercent / 100.0;

        $lostTitleTokens = $this->tokenize($lostTitle);
        $foundTitleTokens = $this->tokenize($foundTitle);
        $titleTokenScore = $this->tokenOverlapScore($lostTitleTokens, $foundTitleTokens);

        $lostFullTokens = $this->tokenize($lostTitle.' '.$this->normalizeText((string) $lost->description));
        $foundFullTokens = $this->tokenize($foundTitle.' '.$this->normalizeText((string) $found->description));
        $fullTokenScore = $this->tokenOverlapScore($lostFullTokens, $foundFullTokens);

        $titleCombined = max($titleCharScore, $titleTokenScore);

        return min(1.0, ($titleCombined * 0.75) + ($fullTokenScore * 0.25));
    }

    private function scoreColor(Report $lost, Report $found): float
    {
        $lostColor = $this->normalizeText((string) ($lost->color ?? ''));
        $foundColor = $this->normalizeText((string) ($found->color ?? ''));

        if ($lostColor !== '' && $foundColor !== '') {
            if ($lostColor === $foundColor) {
                return 1.0;
            }

            if (str_contains($lostColor, $foundColor) || str_contains($foundColor, $lostColor)) {
                return 0.85;
            }

            $percent = 0.0;
            similar_text($lostColor, $foundColor, $percent);

            return $percent >= 75.0 ? 0.75 : 0.0;
        }

        // Jika salah satu laporan tidak mengisi kolom warna, cek apakah warnanya disebut di judul/deskripsi pasangan.
        if ($lostColor !== '') {
            $foundText = $this->normalizeText($found->title.' '.$found->description);

            return str_contains($foundText, $lostColor) ? 0.75 : 0.0;
        }

        if ($foundColor !== '') {
            $lostText = $this->normalizeText($lost->title.' '.$lost->description);

            return str_contains($lostText, $foundColor) ? 0.75 : 0.0;
        }

        return 0.0;
    }

    private function scoreLocation(Report $lost, Report $found): float
    {
        $textScore = 0.0;
        $lostLoc = $this->normalizeText((string) $lost->location_area);
        $foundLoc = $this->normalizeText((string) $found->location_area);

        if ($lostLoc !== '' && $foundLoc !== '') {
            if ($lostLoc === $foundLoc) {
                $textScore = 1.0;
            } elseif (str_contains($lostLoc, $foundLoc) || str_contains($foundLoc, $lostLoc)) {
                $textScore = 0.85;
            } else {
                $tokenScore = $this->tokenOverlapScore($this->tokenize($lostLoc), $this->tokenize($foundLoc));
                $percent = 0.0;
                similar_text($lostLoc, $foundLoc, $percent);
                $textScore = max($tokenScore, ($percent / 100.0) * 0.8);
            }
        }

        $geoScore = 0.0;
        if (
            filled($lost->latitude) && filled($lost->longitude)
            && filled($found->latitude) && filled($found->longitude)
        ) {
            $distanceKm = $this->haversineKm(
                (float) $lost->latitude,
                (float) $lost->longitude,
                (float) $found->latitude,
                (float) $found->longitude,
            );

            $geoScore = match (true) {
                $distanceKm <= 0.5 => 1.0,
                $distanceKm <= 1.5 => 0.85,
                $distanceKm <= 3.0 => 0.65,
                $distanceKm <= 7.0 => 0.4,
                default => 0.0,
            };
        }

        return max($textScore, $geoScore);
    }

    private function scoreDate(Report $lost, Report $found): float
    {
        $lostDate = $lost->event_at ?? $lost->published_at ?? $lost->created_at;
        $foundDate = $found->event_at ?? $found->published_at ?? $found->created_at;

        if (! $lostDate || ! $foundDate) {
            return 0.5;
        }

        $diffDays = (int) abs($lostDate->diffInDays($foundDate, false));

        return match (true) {
            $diffDays <= 1 => 1.0,
            $diffDays <= 3 => 0.85,
            $diffDays <= 7 => 0.65,
            $diffDays <= 14 => 0.4,
            $diffDays <= 30 => 0.2,
            default => 0.0,
        };
    }

    private function normalizeText(string $value): string
    {
        $clean = mb_strtolower(trim($value));
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $clean) ?? $clean;

        return trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);
    }

    /**
     * @return array<int, string>
     */
    private function tokenize(string $normalized): array
    {
        if ($normalized === '') {
            return [];
        }

        $parts = explode(' ', $normalized);
        $filtered = array_filter($parts, function (string $word): bool {
            return mb_strlen($word) >= 2 && ! in_array($word, self::STOPWORDS, true);
        });

        return array_values(array_unique($filtered));
    }

    /**
     * @param  array<int, string>  $tokensA
     * @param  array<int, string>  $tokensB
     */
    private function tokenOverlapScore(array $tokensA, array $tokensB): float
    {
        if ($tokensA === [] || $tokensB === []) {
            return 0.0;
        }

        $intersection = array_intersect($tokensA, $tokensB);
        $dice = (2.0 * count($intersection)) / (count($tokensA) + count($tokensB));

        return min(1.0, $dice);
    }

    private function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLng / 2) ** 2);

        return $earthRadiusKm * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function notifyUsers(ReportMatch $match): void
    {
        $lostOwner = $match->lostReport?->user;
        $foundOwner = $match->foundReport?->user;

        if ($lostOwner) {
            $lostOwner->notify(new SmartMatchFoundNotification($match, 'lost_owner'));
        }

        if ($foundOwner && (int) $foundOwner->id !== (int) $lostOwner?->id) {
            $foundOwner->notify(new SmartMatchFoundNotification($match, 'found_owner'));
        }
    }
}
