@extends('layouts.lost')

@section('title', 'Cari Barang — Balikin.ID')
@section('description', 'Cari laporan barang hilang dan barang temuan berdasarkan nama, kategori, warna, lokasi, dan tanggal.')

@section('header-action')
    <a class="lost-text-link" href="{{ url('/') }}">Beranda</a>
    <a class="lost-button lost-button--primary lost-button--small" href="{{ route('lost.create') }}">
        Buat Laporan
    </a>
@endsection

@section('content')
    <section class="lost-list-panel" aria-labelledby="judul-cari">
        <span class="lost-eyebrow">PENCARIAN BARANG</span>
        <h1 id="judul-cari">Cari Barang Hilang &amp; Temuan</h1>
        <p class="lost-page-intro">Cari berdasarkan nama barang, kategori, warna, lokasi, tanggal, dan jenis laporan.</p>

        <x-report-filter-form
            :action="route('search.index')"
            :categories="$categories"
            :show-type="true"
            :selected-type="$selectedType"
            search-placeholder="Cari nama barang, ciri, warna, atau lokasi"
        />
    </section>

    <p class="lost-page-intro" role="status" style="margin-bottom: 16px;">
        Ditemukan <strong>{{ $reports->count() }}</strong> laporan yang sesuai.
    </p>

    @if ($reports->isEmpty())
        <div class="lost-empty-state" role="status">
            <p class="lost-empty-state__title">Tidak ada laporan yang sesuai dengan pencarian Anda.</p>
            <p>Coba kurangi filter atau gunakan kata kunci yang lebih umum.</p>
        </div>
    @else
        <section class="lost-report-grid" aria-label="Hasil pencarian laporan barang">
            @foreach ($reports as $report)
                @php
                    $isFound = $report->type === \App\Enums\ReportType::FOUND;
                    $detailUrl = $isFound ? route('found.show', $report->id) : route('lost.show', $report->id);
                @endphp
                <article class="lost-report-card">
                    @if ($report->photo)
                        <div style="margin-bottom: 10px; border-radius: 8px; overflow: hidden;">
                            <img src="{{ asset('storage/' . $report->photo) }}" alt="{{ $report->title }}" style="width: 100%; height: 160px; object-fit: cover; display: block;">
                        </div>
                    @endif
                    <div class="lost-report-card__top">
                        <span class="lost-status {{ $isFound ? 'lost-status--found' : '' }}">
                            {{ $isFound ? 'Barang Temuan' : 'Barang Hilang' }}
                        </span>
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
                        <a class="lost-report-card__detail-link" href="{{ $detailUrl }}">Lihat Detail →</a>
                    </div>
                </article>
            @endforeach
        </section>
    @endif
@endsection
