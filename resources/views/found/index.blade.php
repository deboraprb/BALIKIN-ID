@extends('layouts.lost')

@section('title', 'Daftar Barang Temuan â€” Balikin.ID')
@section('description', 'Temukan barang yang berhasil diamankan dan cocokkan dengan laporan kehilangan di Balikin.ID.')

@section('header-action')
    <a class="lost-text-link" href="{{ url('/') }}">Beranda</a>
    <a class="lost-button lost-button--primary lost-button--small" href="{{ route('found.create') }}">
        Lapor Barang Temuan
    </a>
@endsection

@section('content')
    <section class="lost-list-panel" aria-labelledby="judul-daftar">
        <span class="lost-eyebrow">MODUL BARANG TEMUAN</span>
        <h1 id="judul-daftar">Daftar Barang Temuan</h1>
        <p class="lost-page-intro">Temukan barang yang berhasil diamankan dan cocokkan dengan laporan kehilangan.</p>

        <form class="lost-filter-form" action="{{ route('found.index') }}" method="GET">
            <label class="lost-visually-hidden" for="filter-kategori">Pilih kategori</label>
            <select class="lost-control" id="filter-kategori" name="category">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category') == $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>

            <label class="lost-visually-hidden" for="filter-lokasi">Cari berdasarkan lokasi</label>
            <input
                class="lost-control"
                id="filter-lokasi"
                type="search"
                name="location"
                value="{{ request('location') }}"
                placeholder="Cari lokasi, misalnya Gedung A atau kantin"
            >

            <button class="lost-button lost-button--navy" type="submit">Terapkan Filter</button>
            <a class="lost-button lost-button--light" href="{{ route('found.index') }}">Atur Ulang</a>
        </form>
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
            <p class="lost-empty-state__title">Belum ada laporan barang temuan.</p>
            <p>Jika Anda menemukan barang, buat laporan agar pemiliknya dapat segera menemukannya.</p>
        </div>
    @else
        <section class="lost-report-grid" aria-label="Daftar laporan barang temuan">
            @foreach ($items as $item)
                <article class="lost-report-card">
                    @if (!empty($item->photo))
                        <div style="margin-bottom: 10px; border-radius: 8px; overflow: hidden;"><img src="{{ asset('storage/' . $item->photo) }}" alt="{{ $item->title }}" style="width: 100%; height: 160px; object-fit: cover; display: block;"></div>
                    @endif
                    <div class="lost-report-card__top">
                        <span class="lost-status lost-status--found">Barang Temuan</span>
                        <span class="lost-report-card__category">{{ $item->category_name ?? 'Lainnya' }}</span>
                    </div>
                    <h2>{{ $item->title }}</h2>
                    <p class="lost-report-card__description">{{ $item->description }}</p>
                    <div class="lost-report-card__meta">
                        <span>{{ $item->location_area ?? 'Lokasi belum diisi' }}</span>
                        @if ($item->event_at)
                            <time datetime="{{ \Illuminate\Support\Carbon::parse($item->event_at)->toIso8601String() }}">
                                {{ \Illuminate\Support\Carbon::parse($item->event_at)->translatedFormat('d/m/Y H:i') }}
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
