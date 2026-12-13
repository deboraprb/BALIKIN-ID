@extends('layouts.lost')

@section('title', 'Lapor Barang Hilang — Balikin.ID')
@section('description', 'Isi formulir laporan barang hilang di Balikin.ID.')

@push('styles')
    @vite('resources/css/pages/report-form.css')
@endpush

@section('header-action')
    <a class="lost-text-link" href="{{ route('lost.index') }}">← Kembali ke Daftar</a>
@endsection

@section('content')
    <x-report-form-shell
        eyebrow="FORM BARANG HILANG"
        title="Lapor Barang Hilang"
        description="Isi informasi barang yang hilang agar dapat membantu proses pencarian dan pencocokan laporan."
        :action="route('lost.store')"
        :cancel-url="route('lost.index')"
        submit-label="Simpan Laporan Kehilangan"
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
                placeholder="Contoh: Dompet kulit hitam atau tas punggung biru"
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
                <label for="lokasi-kehilangan">Lokasi Kehilangan <span aria-hidden="true">*</span></label>
                <input
                    class="lost-control"
                    id="lokasi-kehilangan"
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
                <label for="waktu-kehilangan">Waktu Kehilangan</label>
                <input
                    class="lost-control"
                    id="waktu-kehilangan"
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

        <div class="lost-field">
            <label for="informasi-tambahan">Informasi Tambahan</label>
            <textarea
                class="lost-control lost-control--textarea"
                id="informasi-tambahan"
                name="additional_info"
                rows="2"
                maxlength="1000"
                placeholder="Contoh: ada stiker di bagian belakang, barang terakhir terlihat setelah kuliah sore"
            >{{ old('additional_info') }}</textarea>
            <span class="lost-field__hint">Opsional. Informasi ini akan tampil di detail laporan.</span>
            @error('additional_info')
                <span class="lost-field__error">{{ $message }}</span>
            @enderror
        </div>

        <x-report-photo-map-fields
            photo-label="Foto Barang Hilang (Maks. 10 MB)"
            map-title="Titik Lokasi Perkiraan Barang Hilang"
            map-instructions="Klik pada peta atau geser pin untuk menandai perkiraan lokasi barang hilang."
            coordinates-label="Koordinat lokasi perkiraan barang hilang:"
        />
    </x-report-form-shell>
@endsection
