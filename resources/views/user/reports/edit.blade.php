@extends('layouts.lost')

@php
    $isFound = $report->type === \App\Enums\ReportType::FOUND;
@endphp

@section('title', 'Edit Laporan — ' . $report->title . ' — Balikin.ID')
@section('description', 'Perbarui informasi laporan barang Anda di Balikin.ID.')

@push('styles')
    @vite('resources/css/pages/report-form.css')
@endpush

@section('header-action')
    <a class="lost-text-link" href="{{ route('user.reports.index') }}">← Kembali ke Laporan Saya</a>
@endsection

@section('content')
    <x-report-form-shell
        :eyebrow="$isFound ? 'EDIT BARANG TEMUAN' : 'EDIT BARANG HILANG'"
        :title="'Edit Laporan: ' . $report->title"
        description="Perbarui informasi laporan barang Anda agar data pencarian dan verifikasi tetap akurat."
        :action="route('user.reports.update', $report)"
        method="PUT"
        :cancel-url="route('user.reports.index')"
        submit-label="Simpan Perubahan"
        :disabled="$categories->isEmpty()"
    >
        <div class="lost-field">
            <label for="nama-barang">Nama / Judul Barang <span aria-hidden="true">*</span></label>
            <input
                class="lost-control"
                id="nama-barang"
                type="text"
                name="title"
                value="{{ old('title', $report->title) }}"
                maxlength="160"
                required
            >
            @error('title')
                <span class="lost-field__error">{{ $message }}</span>
            @enderror
        </div>

        <div class="lost-field-grid">
            <div class="lost-field">
                <label for="kategori-barang">Kategori <span aria-hidden="true">*</span></label>
                <select class="lost-control" id="kategori-barang" name="category_id" required @disabled($categories->isEmpty())>
                    <option value="">Pilih Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $report->category_id) == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <span class="lost-field__error">{{ $message }}</span>
                @enderror
            </div>

            <div class="lost-field">
                <label for="lokasi-kejadian">{{ $isFound ? 'Lokasi Area Ditemukan' : 'Lokasi Kehilangan' }} <span aria-hidden="true">*</span></label>
                <input
                    class="lost-control"
                    id="lokasi-kejadian"
                    type="text"
                    name="location_area"
                    value="{{ old('location_area', $report->location_area) }}"
                    maxlength="255"
                    required
                >
                @error('location_area')
                    <span class="lost-field__error">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="lost-field-grid">
            <div class="lost-field">
                <label for="waktu-kejadian">{{ $isFound ? 'Waktu Ditemukan' : 'Waktu Kehilangan' }}</label>
                <input
                    class="lost-control"
                    id="waktu-kejadian"
                    type="datetime-local"
                    name="event_at"
                    value="{{ old('event_at', $report->event_at ? $report->event_at->format('Y-m-d\TH:i') : '') }}"
                >
                <span class="lost-field__hint">Boleh dikosongkan jika waktunya tidak diketahui.</span>
                @error('event_at')
                    <span class="lost-field__error">{{ $message }}</span>
                @enderror
            </div>

            <x-report-color-field :value="$report->color" />
        </div>

        <div class="lost-field">
            <label for="deskripsi-barang">Deskripsi Umum Barang <span aria-hidden="true">*</span></label>
            <textarea
                class="lost-control lost-control--textarea"
                id="deskripsi-barang"
                name="description"
                rows="3"
                required
            >{{ old('description', $report->description) }}</textarea>
            @error('description')
                <span class="lost-field__error">{{ $message }}</span>
            @enderror
        </div>

        @if (! $isFound)
            <div class="lost-field">
                <label for="informasi-tambahan">Informasi Tambahan</label>
                <textarea
                    class="lost-control lost-control--textarea"
                    id="informasi-tambahan"
                    name="additional_info"
                    rows="2"
                    maxlength="1000"
                >{{ old('additional_info', $report->additional_info) }}</textarea>
                @error('additional_info')
                    <span class="lost-field__error">{{ $message }}</span>
                @enderror
            </div>
        @endif

        <x-report-photo-map-fields
            :photo-label="$isFound ? 'Ganti Foto Barang (Opsional, Maks. 10 MB)' : 'Ganti Foto Barang Hilang (Opsional, Maks. 10 MB)'"
            :map-title="$isFound ? 'Titik Lokasi di Peta' : 'Titik Lokasi Perkiraan Barang Hilang'"
            :map-instructions="$isFound ? 'Klik pada peta atau geser pin untuk memperbarui titik lokasi barang ditemukan.' : 'Klik pada peta atau geser pin untuk memperbarui perkiraan lokasi barang hilang.'"
            coordinates-label="Koordinat lokasi:"
            :existing-photo="$report->photo"
            :latitude="$report->latitude"
            :longitude="$report->longitude"
        />

        @if ($isFound)
            <section class="lost-private-panel" aria-labelledby="judul-detail-rahasia">
                <h2 id="judul-detail-rahasia">DETAIL RAHASIA (TIDAK DITAMPILKAN KE PUBLIK)</h2>

                <div class="lost-field">
                    <label for="titik-lokasi-spesifik">Detail Titik Lokasi Spesifik</label>
                    <input
                        class="lost-control"
                        id="titik-lokasi-spesifik"
                        type="text"
                        name="private_location_details"
                        value="{{ old('private_location_details', $privateLocation) }}"
                    >
                    @error('private_location_details')
                        <span class="lost-field__error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="lost-field">
                    <label for="bukti-identifikasi">Ciri Khusus / Bukti Identifikasi</label>
                    <textarea
                        class="lost-control lost-control--textarea"
                        id="bukti-identifikasi"
                        name="private_identification_details"
                        rows="2"
                    >{{ old('private_identification_details', $privateIdentification) }}</textarea>
                    @error('private_identification_details')
                        <span class="lost-field__error">{{ $message }}</span>
                    @enderror
                </div>
            </section>
        @endif
    </x-report-form-shell>
@endsection
