@extends('layouts.lost')

@section('title', 'Daftar Barang Hilang — Balikin.ID')
@section('description', 'Lihat laporan barang hilang dan bantu pemiliknya menemukan barang tersebut.')

@section('header-action')
    <a class="lost-text-link" href="{{ url('/') }}">Beranda</a>
    <a class="lost-text-link" href="{{ route('search.index') }}">Cari Semua Barang</a>
    <a class="lost-button lost-button--primary lost-button--small" href="{{ route('lost.create') }}">
        Lapor Barang Hilang
    </a>
@endsection

@section('content')
    <section class="lost-list-panel" aria-labelledby="judul-daftar">
        <span class="lost-eyebrow">MODUL BARANG HILANG</span>
        <h1 id="judul-daftar">Daftar Barang Hilang</h1>
        <p class="lost-page-intro">Lihat laporan barang yang sedang dicari dan bantu menghubungkan kembali dengan pemiliknya.</p>

        <x-report-filter-form :action="route('lost.index')" :categories="$categories" />
    </section>

    @if (session('success'))
        <div class="lost-alert lost-alert--success" role="status">{{ session('success') }}</div>
    @endif

    @if ($categories->isEmpty())
        <div class="lost-empty-state" role="status">
            <p class="lost-empty-state__title">Kategori belum tersedia.</p>
            <p>Silakan kembali lagi nanti atau hubungi pengelola Balikin.ID.</p>
        </div>
    @elseif ($reports->isEmpty())
        <div class="lost-empty-state" role="status">
            <p class="lost-empty-state__title">Belum ada laporan barang hilang yang sesuai.</p>
            <p>Ubah kata kunci atau filter, atau buat laporan agar komunitas dapat membantu mencarinya.</p>
        </div>
    @else
        <section class="lost-report-grid" aria-label="Daftar laporan barang hilang">
            @foreach ($reports as $report)
                <article class="lost-report-card">
                    @if ($report->photo)
                        <div style="margin-bottom: 10px; border-radius: 8px; overflow: hidden;">
                            <img src="{{ asset('storage/' . $report->photo) }}" alt="{{ $report->title }}" style="width: 100%; height: 160px; object-fit: cover; display: block;">
                        </div>
                    @endif
                    <div class="lost-report-card__top">
                        <span class="lost-status">Sedang Dicari</span>
                        <span class="lost-report-card__category">{{ $report->category?->name ?? 'Lainnya' }}@if ($report->color) • {{ $report->color }}@endif</span>
                    </div>
                    <h2>{{ $report->title }}</h2>
                    <p class="lost-report-card__description">{{ $report->description }}</p>
                    <div class="lost-report-card__meta">
                        <span>{{ $report->location_area }}</span>
                        @if ($report->event_at)
                            <time datetime="{{ $report->event_at->toIso8601String() }}">
                                {{ $report->event_at->translatedFormat('d/m/Y H:i') }}
                            </time>
                        @endif
                    </div>
                    <div class="lost-report-card__footer">
                        <span class="lost-report-card__category">Status: Aktif</span>
                        <a class="lost-report-card__detail-link" href="{{ route('lost.show', $report->id) }}">
                            Lihat Detail →
                        </a>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
@endsection
