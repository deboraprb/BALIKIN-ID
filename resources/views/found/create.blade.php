@extends('layouts.lost')

@section('title', 'Lapor Barang Temuan — Balikin.ID')
@section('description', 'Isi formulir laporan barang temuan di Balikin.ID.')

@push('styles')
    @vite('resources/css/pages/report-form.css')
@endpush

@section('header-action')
    <a class="lost-text-link" href="{{ route('found.index') }}">&larr; Kembali ke Daftar</a>
@endsection

@section('content')
    <x-report-form-shell
        eyebrow="FORM BARANG TEMUAN"
        title="Lapor Barang Temuan"
        description="Isi informasi umum barang agar mudah dicocokkan. Detail rahasia hanya dipakai saat verifikasi klaim."
        :action="route('found.store')"
        :cancel-url="route('found.index')"
        submit-label="Simpan Laporan Temuan"
        :disabled="$categories->isEmpty()"
    >
        <div class="lost-field">
            <label for="nama-barang">Nama / Judul Barang <span aria-hidden="true">*</span></label>
            <input
                class="lost-control"
                id="nama-barang"
                type="text"
                name="title"
                value="{{ old('title', request('title')) }}"
                maxlength="160"
                placeholder="Contoh: Dompet kulit hitam atau tumbler stainless"
                required
                aria-describedby="judul-bantuan"
            >
            <span class="lost-field__hint" id="judul-bantuan">Gunakan nama singkat yang mudah dikenali.</span>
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
                        <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @if ($categories->isEmpty())
                    <span class="lost-field__error">Kategori belum tersedia. Laporan belum dapat dikirim.</span>
                @endif
                @error('category_id')
                    <span class="lost-field__error">{{ $message }}</span>
                @enderror
            </div>

            <div class="lost-field">
                <label for="lokasi-ditemukan">Lokasi Area Ditemukan <span aria-hidden="true">*</span></label>
                <input
                    class="lost-control"
                    id="lokasi-ditemukan"
                    type="text"
                    name="location_area"
                    value="{{ old('location_area') }}"
                    maxlength="255"
                    placeholder="Contoh: Gedung Teknik lantai 2 atau kantin pusat"
                    required
                >
                @error('location_area')
                    <span class="lost-field__error">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="lost-field-grid">
            <div class="lost-field">
                <label for="waktu-ditemukan">Waktu Ditemukan</label>
                <input
                    class="lost-control"
                    id="waktu-ditemukan"
                    type="datetime-local"
                    name="event_at"
                    value="{{ old('event_at') }}"
                >
                <span class="lost-field__hint">Boleh dikosongkan jika waktunya tidak diketahui.</span>
                @error('event_at')
                    <span class="lost-field__error">{{ $message }}</span>
                @enderror
            </div>

            <x-report-color-field />
        </div>

        <div class="lost-field">
            <label for="deskripsi-barang">Deskripsi Umum Barang <span aria-hidden="true">*</span></label>
            <textarea
                class="lost-control lost-control--textarea"
                id="deskripsi-barang"
                name="description"
                rows="3"
                placeholder="Jelaskan warna, ukuran, merek, atau ciri umum yang aman dilihat publik"
                required
            >{{ old('description') }}</textarea>
            @error('description')
                <span class="lost-field__error">{{ $message }}</span>
            @enderror
        </div>

        <x-report-photo-map-fields
            photo-label="Foto Barang (Maks. 10 MB)"
            map-title="Titik Lokasi di Peta"
            map-instructions="Klik pada peta atau geser pin untuk menandai titik lokasi barang ditemukan."
            coordinates-label="Koordinat:"
        />

        <section class="lost-private-panel" aria-labelledby="judul-detail-rahasia">
            <h2 id="judul-detail-rahasia">DETAIL RAHASIA (TIDAK DITAMPILKAN KE PUBLIK)</h2>

            <div class="lost-field">
                <label for="titik-lokasi-spesifik">Detail Titik Lokasi Spesifik</label>
                <input
                    class="lost-control"
                    id="titik-lokasi-spesifik"
                    type="text"
                    name="private_location_details"
                    value="{{ old('private_location_details') }}"
                    placeholder="Contoh: Di bawah kursi baris ke-3 pojok kanan"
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
                    placeholder="Contoh: isi kartu di dalam slot, stiker, atau goresan khusus"
                >{{ old('private_identification_details') }}</textarea>
                <span class="lost-field__hint">Informasi ini hanya dipakai untuk memverifikasi klaim pemilik barang.</span>
                @error('private_identification_details')
                    <span class="lost-field__error">{{ $message }}</span>
                @enderror
            </div>
        </section>
    </x-report-form-shell>

@endsection