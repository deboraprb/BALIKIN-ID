@props([
    'report',
    'matches' => collect(),
])

@if ($matches->isNotEmpty())
    <section class="lost-map-panel" aria-labelledby="judul-smartmatch-terkait">
        <span class="lost-eyebrow">SMARTMATCH OTOMATIS</span>
        <h2 id="judul-smartmatch-terkait" class="mt-2">Kemungkinan Barang yang Cocok ({{ $matches->count() }})</h2>
        <p class="lost-page-intro mb-3">
            Sistem menemukan laporan lain yang memiliki kemiripan kategori, nama, warna, lokasi, atau waktu kejadian.
        </p>

        <div class="d-grid gap-2">
            @foreach ($matches as $match)
                @php
                    $isLostCurrent = $report->type === \App\Enums\ReportType::LOST;
                    $candidate = $isLostCurrent ? $match->foundReport : $match->lostReport;
                    $candidateIsFound = $candidate?->type === \App\Enums\ReportType::FOUND;
                    $candidateUrl = $candidate
                        ? ($candidateIsFound ? route('found.show', $candidate->id) : route('lost.show', $candidate->id))
                        : null;
                    $percent = $match->scorePercentage();
                @endphp
                @if ($candidate && $candidateUrl)
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 rounded-3 bg-white" style="border: 1px solid #f1e8cf;">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge rounded-pill" style="background: #eaf5ee; color: #2f765c;">✦ {{ $percent }}% Cocok</span>
                                <a href="{{ $candidateUrl }}" class="fw-semibold text-decoration-none">{{ $candidate->title }}</a>
                            </div>
                            <div class="lost-field__hint mt-1">
                                {{ $candidate->category?->name ?? 'Lainnya' }}
                                @if ($candidate->color) • {{ $candidate->color }} @endif
                                • {{ $candidate->location_area }}
                            </div>
                        </div>
                        <a href="{{ $candidateUrl }}" class="lost-report-card__detail-link">Lihat Detail →</a>
                    </div>
                @endif
            @endforeach
        </div>
    </section>
@endif
