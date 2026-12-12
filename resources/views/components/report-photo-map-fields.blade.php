@props([
    'photoLabel',
    'mapTitle',
    'mapInstructions',
    'coordinatesLabel',
    'existingPhoto' => null,
    'latitude' => null,
    'longitude' => null,
])

@php
    $latValue = old('latitude', $latitude);
    $lngValue = old('longitude', $longitude);
@endphp

<div class="lost-field">
    <label for="foto-barang">{{ $photoLabel }}</label>
    <input
        class="lost-control"
        id="foto-barang"
        type="file"
        name="photo"
        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
        aria-describedby="foto-bantuan foto-error-client"
    >
    <span class="lost-field__hint" id="foto-bantuan">Format JPG, JPEG, PNG, atau WEBP. Ukuran maksimal 10 MB.</span>
    <span class="lost-field__error" id="foto-error-client" role="alert" style="display: none;"></span>
    @error('photo')
        <span class="lost-field__error">{{ $message }}</span>
    @enderror
    <img
        id="foto-preview"
        src="{{ $existingPhoto ? asset('storage/' . $existingPhoto) : '#' }}"
        alt="Pratinjau foto barang"
        style="display: {{ $existingPhoto ? 'block' : 'none' }}; margin-top: 10px; max-height: 200px; border-radius: 10px; object-fit: cover; border: 1px solid #e5e7eb;"
    >
</div>

<div class="lost-field">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
        <label for="peta-lokasi" style="margin-bottom: 0;">{{ $mapTitle }}</label>
        <button
            type="button"
            id="btn-lokasi-saya"
            class="lost-text-link"
            style="background: transparent; border: 1px solid currentColor; border-radius: 8px; padding: 4px 10px; cursor: pointer; font-size: 0.85rem;"
        >
            Gunakan Lokasi Saya
        </button>
    </div>
    <span class="lost-field__hint">{{ $mapInstructions }}</span>

    <div
        id="peta-lokasi"
        style="width: 100%; height: 260px; margin-top: 8px; border-radius: 12px; overflow: hidden; border: 1px solid #d1d5db; z-index: 1;"
    ></div>

    <input type="hidden" name="latitude" id="latitude" value="{{ $latValue }}">
    <input type="hidden" name="longitude" id="longitude" value="{{ $lngValue }}">

    <span class="lost-field__hint" id="koordinat-info" style="margin-top: 6px;">
        {{ $coordinatesLabel }}
        <strong id="koordinat-teks">{{ filled($latValue) && filled($lngValue) ? $latValue . ', ' . $lngValue : 'Belum dipilih' }}</strong>
    </span>
    @error('latitude')
        <span class="lost-field__error">{{ $message }}</span>
    @enderror
    @error('longitude')
        <span class="lost-field__error">{{ $message }}</span>
    @enderror
</div>

@once
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const photoInput = document.getElementById('foto-barang');
            const photoErrorClient = document.getElementById('foto-error-client');
            const photoPreview = document.getElementById('foto-preview');
            const maxSizeBytes = 10 * 1024 * 1024;
            const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
            const allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp'];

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

                    const fileExtension = file.name.split('.').pop().toLowerCase();
                    const hasAllowedExtension = allowedExtensions.includes(fileExtension);
                    const hasAllowedMimeType = !file.type || allowedMimeTypes.includes(file.type);

                    if (!hasAllowedExtension || !hasAllowedMimeType) {
                        photoErrorClient.textContent = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
                        photoErrorClient.style.display = 'block';
                        photoPreview.style.display = 'none';
                        photoPreview.src = '#';
                        this.value = '';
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
                    reader.onload = function (event) {
                        photoPreview.src = event.target.result;
                        photoPreview.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                });
            }

            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const coordText = document.getElementById('koordinat-teks');
            const btnLokasiSaya = document.getElementById('btn-lokasi-saya');
            const savedLat = Number.parseFloat(latInput.value);
            const savedLng = Number.parseFloat(lngInput.value);
            const hasSavedCoords = Number.isFinite(savedLat) && Number.isFinite(savedLng);
            const initialLat = hasSavedCoords ? savedLat : -7.2575;
            const initialLng = hasSavedCoords ? savedLng : 112.7521;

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
                        const position = event.target.getLatLng();
                        updatePin(position.lat, position.lng, false);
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
                updatePin(initialLat, initialLng);
            }

            map.on('click', function (event) {
                updatePin(event.latlng.lat, event.latlng.lng);
            });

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
        });
    </script>
@endonce
