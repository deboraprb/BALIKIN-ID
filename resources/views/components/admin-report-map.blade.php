@props([
    'report',
    'mapId' => 'admin-report-map',
])

@php
    $hasCoords = filled($report->latitude) && filled($report->longitude);
    $latFormatted = $hasCoords ? number_format((float) $report->latitude, 6, '.', '') : null;
    $lngFormatted = $hasCoords ? number_format((float) $report->longitude, 6, '.', '') : null;
@endphp

<div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <div class="small text-muted">Area Lokasi</div>
            <div class="fw-semibold">{{ $report->location_area }}</div>
        </div>
        @if ($hasCoords)
            <div class="text-sm-end">
                <div class="small text-muted">Titik Koordinat Lokasi</div>
                <div class="fw-semibold font-monospace small">
                    {{ $latFormatted }}, {{ $lngFormatted }}
                </div>
            </div>
        @endif
    </div>

    @if ($hasCoords)
        <div
            id="{{ $mapId }}"
            style="width: 100%; height: 280px; border-radius: 14px; overflow: hidden; border: 1px solid #d1d5db; z-index: 1;"
        ></div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
            <span class="small text-muted">Titik perkiraan lokasi yang ditandai oleh pelapor.</span>
            <a
                href="https://www.openstreetmap.org/?mlat={{ $latFormatted }}&mlon={{ $lngFormatted }}#map=17/{{ $latFormatted }}/{{ $lngFormatted }}"
                target="_blank"
                rel="noopener noreferrer"
                class="small fw-semibold text-decoration-underline"
            >
                Buka di OpenStreetMap ↗
            </a>
        </div>

        @once
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        @endonce

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const container = document.getElementById(@json($mapId));
                if (!container || typeof L === 'undefined') {
                    return;
                }

                const lat = {{ (float) $report->latitude }};
                const lng = {{ (float) $report->longitude }};
                const map = L.map(container).setView([lat, lng], 16);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                const marker = L.marker([lat, lng]).addTo(map);
                marker.bindPopup(@json($report->title . ' — ' . $report->location_area)).openPopup();
            });
        </script>
    @else
        <div class="rounded-4 border p-3 bg-light text-muted small">
            Pelapor tidak menyertakan titik koordinat peta untuk laporan ini.
        </div>
    @endif
</div>
