@extends('layouts.lost')

@section('title', 'Lapor Barang Hilang — Balikin.ID')
@section('description', 'Isi formulir laporan barang hilang di Balikin.ID.')

@section('header-action')
    <a class="lost-text-link" href="{{ route('lost.index') }}">← Kembali ke Daftar</a>
@endsection

@section('content')
    <section class="lost-form-card" aria-labelledby="judul-formulir">
        <span class="lost-eyebrow">FORM BARANG HILANG</span>
        <h1 id="judul-formulir">Lapor Barang Hilang</h1>
        <p class="lost-page-intro">Isi informasi barang yang hilang agar dapat membantu proses pencarian dan pencocokan laporan.</p>

        @if ($errors->any())
            <div class="lost-alert lost-alert--error" role="alert">
                <p class="lost-alert__title">Periksa kembali informasi yang Anda isi.</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="lost-report-form" action="{{ route('lost.store') }}" method="POST">
            @csrf

            <div class="lost-field">
                <label for="nama-barang">Nama / Judul Barang <span aria-hidden="true">*</span></label>
                <input
                    class="lost-control"
                    id="nama-barang"
                    type="text"
                    name="title"
                    value="{{ old('title') }}"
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
                                {{ $category->display_name }}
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

            <section class="lost-private-panel" aria-labelledby="judul-detail-rahasia">
                <h2 id="judul-detail-rahasia">DETAIL RAHASIA (TIDAK DITAMPILKAN KE PUBLIK)</h2>
                <div class="lost-field">
                    <label for="bukti-kepemilikan">Ciri Khusus / Bukti Kepemilikan</label>
                    <textarea
                        class="lost-control lost-control--textarea"
                        id="bukti-kepemilikan"
                        name="private_identification_details"
                        rows="2"
                        placeholder="Contoh: isi dompet, nomor seri, tanda khusus, atau goresan tertentu"
                    >{{ old('private_identification_details') }}</textarea>
                    <span class="lost-field__hint">Informasi ini hanya untuk membantu verifikasi kepemilikan barang.</span>
                    @error('private_identification_details')
                        <span class="lost-field__error">{{ $message }}</span>
                    @enderror
                </div>
            </section>

            <div class="lost-form-actions">
                <a class="lost-button lost-button--light" href="{{ route('lost.index') }}">Batal</a>
                <button class="lost-button lost-button--primary" type="submit" @disabled($categories->isEmpty())>
                    Simpan Laporan Kehilangan
                </button>
            </div>
        </form>
    </section>
@endsection
