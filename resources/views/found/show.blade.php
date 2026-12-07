@extends('layouts.lost')

@section('title', $item->title . ' — Barang Temuan — Balikin.ID')
@section('description', 'Detail laporan barang temuan di Balikin.ID.')

@section('header-action')
    <a class="lost-text-link" href="{{ route('found.index') }}">← Kembali ke Daftar</a>
    <a class="lost-button lost-button--primary lost-button--small" href="{{ route('found.create') }}">
        Lapor Barang Temuan
    </a>
@endsection

@section('content')
    <article class="lost-detail-card">
        <div class="lost-detail-card__header">
            <span class="lost-eyebrow">DETAIL BARANG TEMUAN</span>
            <x-status-badge :status="$item->status ?? 'published'" />
        </div>

        <h1>{{ $item->title }}</h1>

        @if ($item->photo)
            <div style="margin: 16px 0; border-radius: 12px; overflow: hidden;">
                <img src="{{ asset('storage/' . $item->photo) }}" alt="{{ $item->title }}" style="display: block; width: 100%; max-height: 360px; object-fit: cover;">
            </div>
        @endif

        <div class="lost-detail-meta">
            <div class="lost-detail-meta__item">
                <span class="lost-detail-meta__label">Kategori</span>
                <span class="lost-detail-meta__value">{{ $item->category?->name ?? 'Lainnya' }}</span>
            </div>
            <div class="lost-detail-meta__item">
                <span class="lost-detail-meta__label">Lokasi Area Ditemukan</span>
                <span class="lost-detail-meta__value">{{ $item->location_area }}</span>
            </div>
            <div class="lost-detail-meta__item">
                <span class="lost-detail-meta__label">Waktu Ditemukan</span>
                <span class="lost-detail-meta__value">
                    {{ $item->event_at ? $item->event_at->translatedFormat('d M Y, H:i') . ' WIB' : 'Tidak dicantumkan' }}
                </span>
            </div>
        </div>

        <p class="lost-detail-description">{{ $item->description }}</p>

        <div class="lost-detail-notice">
            <strong>Perlindungan Privasi:</strong> Detail titik lokasi spesifik dan ciri khusus kepemilikan disimpan secara rahasia oleh sistem dan hanya diperiksa saat proses verifikasi klaim.
        </div>

        <x-report-claim-section :report="$item" :existing-claim="$userClaim ?? null" />

        <div class="lost-form-actions mt-4">
            <a class="lost-button lost-button--light" href="{{ route('found.index') }}">← Kembali ke Daftar</a>
        </div>
    </article>
@endsection
