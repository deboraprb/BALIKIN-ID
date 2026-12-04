@extends('layouts.lost')

@section('title', 'Lapor Barang Temuan — Balikin.ID')
@section('description', 'Isi formulir laporan barang temuan di Balikin.ID.')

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
            <label for="foto-barang">Foto Barang (Maks. 10 MB)</label>
            <input
                class="lost-control"
                id="foto-barang"
                type="file"
                name="photo"
                accept="image/jpeg,image/png,image/jpg,image/webp"
                aria-describedby="foto-bantuan"
            >
            <span class="lost-field__hint" id="foto-bantuan">Format JPG, JPEG, PNG, atau WEBP. Ukuran maksimal 10 MB.</span>
            <span class="lost-field__error" id="foto-error-client" style="display: none;"></span>
            @error('photo')
                <span class="lost-field__error">{{ $message }}</span>
            @enderror
            <img
                id="foto-preview"
                src="#"
                alt="Preview foto barang"
                style="display: none; margin-top: 10px; max-height: 200px; border-radius: 10px; object-fit: cover; border: 1px solid #e5e7eb;"
            >
        </div>

        <div class="lost-field">
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
                <label for="peta-lokasi" style="margin-bottom: 0;">Titik Lokasi di Peta</label>
                <button
                    type="button"
                    id="btn-lokasi-saya"
                    class="lost-text-link"
                    style="background: transparent; border: 1px solid currentColor; border-radius: 8px; padding: 4px 10px; cursor: pointer; font-size: 0.85rem;"
                >
                    Gunakan Lokasi Saya
                </button>
            </div>
            <span class="lost-field__hint">Klik pada peta atau geser pin untuk menandai titik lokasi barang ditemukan.</span>

            <div
                id="peta-lokasi"
                style="width: 100%; height: 260px; margin-top: 8px; border-radius: 12px; overflow: hidden; border: 1px solid #d1d5db; z-index: 1;"
            ></div>

            <input type="hidden" name="latitude" id="latitude" value="{{ old('latitude') }}">
            <input type="hidden" name="longitude" id="longitude" value="{{ old('longitude') }}">

            <span class="lost-field__hint" id="koordinat-info" style="margin-top: 6px;">
                Koordinat: <strong id="koordinat-teks">{{ old('latitude') && old('longitude') ? old('latitude') . ', ' . old('longitude') : 'Belum dipilih' }}</strong>
            </span>
            @error('latitude')
                <span class="lost-field__error">{{ $message }}</span>
            @enderror
            @error('longitude')
                <span class="lost-field__error">{{ $message }}</span>
            @enderror
        </div>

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

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const photoInput = document.getElementById('foto-barang');
            const photoErrorClient = document.getElementById('foto-error-client');
            const photoPreview = document.getElementById('foto-preview');
            const maxSizeBytes = 10 * 1024 * 1024;

            if (photoInput) {
                photoInput.addEventListener('change', function () {
                    const file = this.files[0];
                    photoErrorClient.style.display = 'none';
                    photoErrorClient.textContent = '';

                    if (!file) {
                        photoPreview.style.display = 'none';
                        photoPreview.src = '#';
                        return;
                    }

                    if (file.size > maxSizeBytes) {
                        photoErrorClient.textContent = 'Ukuran foto maksimal 10 MB. Silakan pilih file yang lebih kecil.';
                        photoErrorClient.style.display = 'block';
                        photoPreview.style.display = 'none';
                        photoPreview.src = '#';
                        this.value = '';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = function (e) {
                        photoPreview.src = e.target.result;
                        photoPreview.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                });
            }

            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const coordText = document.getElementById('koordinat-teks');
            const btnLokasiSaya = document.getElementById('btn-lokasi-saya');

            const initialLat = parseFloat(latInput.value) || -7.2575;
            const initialLng = parseFloat(lngInput.value) || 112.7521;
            const hasSavedCoords = Boolean(latInput.value && lngInput.value);

            const map = L.map('peta-lokasi').setView([initialLat, initialLng], 15);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            let marker = null;

            function updatePin(lat, lng, zoomToPin = false) {
                const latFixed = Number(lat).toFixed(8);
                const lngFixed = Number(lng).toFixed(8);

                if (marker) {
                    marker.setLatLng([latFixed, lngFixed]);
                } else {
                    marker = L.marker([latFixed, lngFixed], { draggable: true }).addTo(map);
                    marker.on('dragend', function (event) {
                        const pos = event.target.getLatLng();
                        updatePin(pos.lat, pos.lng, false);
                    });
                }

                latInput.value = latFixed;
                lngInput.value = lngFixed;
                coordText.textContent = `${latFixed}, ${lngFixed}`;

                if (zoomToPin) {
                    map.setView([latFixed, lngFixed], 17);
                }
            }

            if (hasSavedCoords) {
                updatePin(initialLat, initialLng, false);
            }

            map.on('click', function (event) {
                updatePin(event.latlng.lat, event.latlng.lng, false);
            });

            if (btnLokasiSaya) {
                btnLokasiSaya.addEventListener('click', function () {
                    if (!navigator.geolocation) {
                        alert('Browser tidak mendukung geolokasi.');
                        return;
                    }

                    const originalLabel = btnLokasiSaya.textContent;
                    btnLokasiSaya.textContent = 'Mengambil lokasi...';
                    btnLokasiSaya.disabled = true;

                    navigator.geolocation.getCurrentPosition(
                        function (position) {
                            updatePin(position.coords.latitude, position.coords.longitude, true);
                            btnLokasiSaya.textContent = originalLabel;
                            btnLokasiSaya.disabled = false;
                        },
                        function () {
                            alert('Tidak dapat mengambil lokasi otomatis. Klik langsung pada peta.');
                            btnLokasiSaya.textContent = originalLabel;
                            btnLokasiSaya.disabled = false;
                        }
                    );
                });
            }
        });
    </script>
@endsection