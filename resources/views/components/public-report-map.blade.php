@props([
    'report',
    'mode' => 'marker',
    'mapId' => 'public-report-map',
])

@php
    $hasCoords = filled($report->latitude) && filled($report->longitude);
    $isAreaMode = $mode === 'area';
    $latFormatted = $hasCoords ? number_format((float) $report->latitude, 6, '.', '') : null;
    $lngFormatted = $hasCoords ? number_format((float) $report->longitude, 6, '.', '') : null;
@endphp

<section class="lost-map-panel" aria-labelledby="judul-peta-{{ $mapId }}">
    <div class="lost-map-panel__header">
        <div>
            <h2 id="judul-peta-{{ $mapId }}">
                {{ $isAreaMode ? 'Peta Area Perkiraan Penemuan' : 'Peta Perkiraan Lokasi Kehilangan' }}
            </h2>
            <p class="lost-page-intro mb-0">
                @if (! $hasCoords)
                    Pelapor belum menandai titik koordinat peta. Area lokasi: <strong>{{ $report->location_area }}</strong>.
                @elseif ($isAreaMode)
                    Menampilkan radius area perkiraan di sekitar <strong>{{ $report->location_area }}</strong>. Titik spesifik tetap dirahasiakan untuk verifikasi klaim.
                @else
                    Menampilkan perkiraan titik lokasi kehilangan di area <strong>{{ $report->location_area }}</strong>
                    ({{ $latFormatted }}, {{ $lngFormatted }}).
                @endif
            </p>
        </div>
    </div>

    @if ($hasCoords)
        <div
            id="{{ $mapId }}"
            class="lost-map-panel__canvas"
            style="width: 100%; height: 300px; margin-top: 12px; border-radius: 14px; overflow: hidden; border: 1px solid #e4decb; background: #f6f3e8; position: relative; z-index: 1;"
        ></div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
            <span class="lost-field__hint">Geser atau perbesar peta untuk melihat area sekitar.</span>
            @if (! $isAreaMode)
                <a
                    href="https://www.openstreetmap.org/?mlat={{ $latFormatted }}&mlon={{ $lngFormatted }}#map=16/{{ $latFormatted }}/{{ $lngFormatted }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="lost-text-link"
                >
                    Buka di OpenStreetMap ↗
                </a>
            @else
                <a
                    href="https://www.openstreetmap.org/search?query={{ urlencode($report->location_area) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="lost-text-link"
                >
                    Lihat area di OpenStreetMap ↗
                </a>
            @endif
        </div>
    @else
        <div class="lost-detail-notice mt-3 mb-0">
            Titik koordinat peta belum tersedia untuk laporan ini.
            <a
                href="https://www.openstreetmap.org/search?query={{ urlencode($report->location_area) }}"
                target="_blank"
                rel="noopener noreferrer"
                class="text-decoration-underline fw-semibold ms-1"
            >
                Cari area "{{ $report->location_area }}" di OpenStreetMap ↗
            </a>
        </div>
    @endif
</section>

@if ($hasCoords)
    @once
        @push('styles')
            <link
                rel="stylesheet"
                href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
                onerror="this.onerror=null;this.href='https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css';"
            >
        @endpush
    @endonce

    <script>
        (function () {
            const mapId = @json($mapId);
            const lat = {{ (float) $report->latitude }};
            const lng = {{ (float) $report->longitude }};
            const isAreaMode = @json($isAreaMode);
            const popupText = @json($isAreaMode ? 'Area perkiraan: ' . $report->location_area : $report->title . ' — ' . $report->location_area);

            function renderMap() {
                const container = document.getElementById(mapId);
                if (!container || container.dataset.mapInitialized === '1' || typeof window.L === 'undefined') {
                    return;
                }

                container.dataset.mapInitialized = '1';

                const map = window.L.map(container, { scrollWheelZoom: false }).setView([lat, lng], isAreaMode ? 15 : 16);
                window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                if (isAreaMode) {
                    const areaCircle = window.L.circle([lat, lng], {
                        color: '#d99a00',
                        weight: 2,
                        fillColor: '#ffd43b',
                        fillOpacity: 0.28,
                        radius: 180
                    }).addTo(map);

                    areaCircle.bindPopup(popupText).openPopup();
                    map.fitBounds(areaCircle.getBounds(), { padding: [24, 24], maxZoom: 16 });
                } else {
                    window.L.marker([lat, lng]).addTo(map)
                        .bindPopup(popupText)
                        .openPopup();
                }

                window.setTimeout(function () {
                    map.invalidateSize();
                }, 250);
            }

            function ensureLeafletAndRender() {
                if (typeof window.L !== 'undefined') {
                    renderMap();
                    return;
                }

                if (window.__balikinLeafletLoading) {
                    window.addEventListener('balikin:leaflet-ready', renderMap, { once: true });
                    return;
                }

                window.__balikinLeafletLoading = true;
                const script = document.createElement('script');
                script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                script.onload = function () {
                    window.dispatchEvent(new Event('balikin:leaflet-ready'));
                    renderMap();
                };
                script.onerror = function () {
                    const fallback = document.createElement('script');
                    fallback.src = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js';
                    fallback.onload = function () {
                        window.dispatchEvent(new Event('balikin:leaflet-ready'));
                        renderMap();
                    };
                    document.head.appendChild(fallback);
                };
                document.head.appendChild(script);
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', ensureLeafletAndRender);
            } else {
                ensureLeafletAndRender();
            }

            window.addEventListener('load', renderMap);
        })();
    </script>
@endif
