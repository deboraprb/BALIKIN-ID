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

        <x-report-claim-section :report="$report" :existing-claim="$userClaim ?? null" />

        <div class="lost-form-actions mt-4">
            <a class="lost-button lost-button--light" href="{{ route('lost.index') }}">← Kembali ke Daftar</a>
        </div>
    </article>
@endsection
