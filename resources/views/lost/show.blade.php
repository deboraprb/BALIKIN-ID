@extends('layouts.lost')

@section('title', $report->title . ' — Barang Hilang — Balikin.ID')
@section('description', 'Detail laporan barang hilang di Balikin.ID.')

@section('header-action')
    <a class="lost-text-link" href="{{ route('lost.index') }}">← Kembali ke Daftar</a>
    <a class="lost-button lost-button--primary lost-button--small" href="{{ route('lost.create') }}">
        Lapor Barang Hilang
    </a>
@endsection

@section('content')
    <article class="lost-detail-card">
        <div class="lost-detail-card__header">
            <span class="lost-eyebrow">DETAIL BARANG HILANG</span>
            <x-status-badge :status="$report->status ?? 'published'" />
        </div>

        <h1>{{ $report->title }}</h1>

        @if ($report->status === \App\Enums\ReportStatus::DRAFT)
            <div class="lost-detail-notice mb-3">
                <strong>Menunggu Verifikasi Admin:</strong> Pratinjau ini hanya terlihat oleh Anda. Laporan akan tayang ke publik setelah diverifikasi admin.
            </div>
        @endif

        @if ($report->photo)
            <div style="margin: 16px 0; border-radius: 12px; overflow: hidden;">
                <img src="{{ asset('storage/' . $report->photo) }}" alt="{{ $report->title }}" style="display: block; width: 100%; max-height: 360px; object-fit: cover;">
            </div>
        @endif

        <div class="lost-detail-meta">
            <div class="lost-detail-meta__item">
                <span class="lost-detail-meta__label">Kategori</span>
                <span class="lost-detail-meta__value">{{ $report->category?->name ?? 'Lainnya' }}</span>
            </div>
            <div class="lost-detail-meta__item">
                <span class="lost-detail-meta__label">Warna Barang</span>
                <span class="lost-detail-meta__value">{{ $report->color ?: 'Tidak dicantumkan' }}</span>
            </div>
            <div class="lost-detail-meta__item">
                <span class="lost-detail-meta__label">Lokasi Kehilangan</span>
                <span class="lost-detail-meta__value">{{ $report->location_area }}</span>
            </div>
            <div class="lost-detail-meta__item">
                <span class="lost-detail-meta__label">Waktu Kehilangan</span>
                <span class="lost-detail-meta__value">
                    {{ $report->event_at ? $report->event_at->translatedFormat('d M Y, H:i') . ' WIB' : 'Tidak dicantumkan' }}
                </span>
            </div>
        </div>

        <p class="lost-detail-description">{{ $report->description }}</p>

        @if ($report->additional_info)
            <div class="lost-detail-meta" style="grid-template-columns: 1fr;">
                <div class="lost-detail-meta__item">
                    <span class="lost-detail-meta__label">Informasi Tambahan</span>
                    <span class="lost-detail-meta__value" style="white-space: pre-line;">{{ $report->additional_info }}</span>
                </div>
            </div>
        @endif

        <x-public-report-map :report="$report" mode="marker" map-id="public-lost-map" />

        <x-report-smartmatch-box :report="$report" :matches="$relatedMatches ?? collect()" />

        <x-report-claim-section :report="$report" :existing-claim="$userClaim ?? null" :handover-claim="$handoverClaim ?? null" />

        <x-report-flag-section :report="$report" :user-has-open-flag="$userHasOpenFlag ?? false" />

        <div class="lost-form-actions mt-4">
            <a class="lost-button lost-button--light" href="{{ route('lost.index') }}">← Kembali ke Daftar</a>
            @if (auth()->check() && (int) auth()->id() === (int) $report->user_id)
                @if (! in_array($report->status, [\App\Enums\ReportStatus::RESOLVED, \App\Enums\ReportStatus::CLOSED], true))
                    <a class="lost-button lost-button--navy" href="{{ route('user.reports.edit', $report) }}">Edit Laporan</a>
                @endif
                <form method="POST" action="{{ route('user.reports.destroy', $report) }}" onsubmit="return confirm('Yakin ingin menghapus laporan ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="lost-button lost-button--light" style="border-color: #f0c3bd; color: #8b332c;">Hapus Laporan</button>
                </form>
            @endif
        </div>
    </article>
@endsection
