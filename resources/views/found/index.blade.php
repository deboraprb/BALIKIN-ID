@extends('layouts.lost')

@section('title', 'Daftar Barang Temuan — Balikin.ID')
@section('description', 'Temukan barang yang berhasil diamankan dan cocokkan dengan laporan kehilangan di Balikin.ID.')

@push('styles')
    @vite('resources/css/pages/reports-list.css')
@endpush

@section('header-action')
    <a class="lost-text-link" href="{{ url('/') }}">Beranda</a>
    <a class="lost-text-link" href="{{ route('search.index') }}">Cari Semua Barang</a>
    <a class="lost-button lost-button--primary lost-button--small" href="{{ route('found.create') }}">
        Lapor Barang Temuan
    </a>
@endsection

@section('content')
    <section class="lost-list-panel" aria-labelledby="judul-daftar">
        <span class="lost-eyebrow">MODUL BARANG TEMUAN</span>
        <h1 id="judul-daftar">Daftar Barang Temuan</h1>
        <p class="lost-page-intro">Temukan barang yang berhasil diamankan dan cocokkan dengan laporan kehilangan.</p>

        <x-report-filter-form :action="route('found.index')" :categories="$categories" />
    </section>

    @if (session('success'))
        <div class="lost-alert lost-alert--success" role="status">{{ session('success') }}</div>
    @endif

    @if ($categories->isEmpty())
        <div class="lost-empty-state" role="status">
            <p class="lost-empty-state__title">Kategori belum tersedia.</p>
            <p>Silakan kembali lagi nanti atau hubungi pengelola Balikin.ID.</p>
        </div>
    @elseif ($items->isEmpty())
        <div class="lost-empty-state" role="status">
            <p class="lost-empty-state__title">Belum ada laporan barang temuan yang sesuai.</p>
            <p>Ubah kata kunci atau filter, atau buat laporan agar pemiliknya dapat segera menemukannya.</p>
        </div>
    @else
        <section class="lost-report-grid" aria-label="Daftar laporan barang temuan">
            @foreach ($items as $item)
                <article class="lost-report-card">
                    @if ($item->photo)
                        <div class="lost-report-card__media">
                            <img src="{{ asset('storage/' . $item->photo) }}" alt="{{ $item->title }}">
                        </div>
                    @endif
                    <div class="lost-report-card__top">
                        <span class="lost-status lost-status--found">Barang Temuan</span>
                        <span class="lost-report-card__category">{{ $item->category?->name ?? 'Lainnya' }}@if ($item->color) • {{ $item->color }}@endif</span>
                    </div>
                    <h2>{{ $item->title }}</h2>
                    <p class="lost-report-card__description">{{ $item->description }}</p>
                    <div class="lost-report-card__meta">
                        <span>{{ $item->location_area ?? 'Lokasi belum diisi' }}</span>
                        @if ($item->event_at)
                            <time datetime="{{ $item->event_at->toIso8601String() }}">
                                {{ $item->event_at->translatedFormat('d/m/Y H:i') }}
                            </time>
                        @endif
                    </div>
                    <div class="lost-report-card__footer">
                        <span class="lost-report-card__category">Status: Aktif</span>
                        <a class="lost-report-card__detail-link" href="{{ route('found.show', $item->id) }}">
                            Lihat Detail &rarr;
                        </a>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
@endsection
