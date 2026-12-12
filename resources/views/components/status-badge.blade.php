@props(['status' => 'found', 'label' => null])

@php
    $statusValue = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $statusKey = strtolower($statusValue);
    $statusLabels = [
        'lost' => 'Hilang',
        'found' => 'Ditemukan',
        'draft' => 'Menunggu Verifikasi',
        'published' => 'Aktif',
        'resolved' => 'Dikembalikan',
        'closed' => 'Ditutup',
        'rejected' => 'Ditolak',
        'pending' => 'Menunggu',
        'more_info_requested' => 'Butuh Info Tambahan',
        'approved' => 'Disetujui',
        'withdrawn' => 'Dibatalkan',
        'completed' => 'Selesai',
        'proposed' => 'Kemungkinan Cocok',
        'matched' => 'Cocok',
        'accepted' => 'Diterima',
        'expired' => 'Kedaluwarsa',
        'active' => 'Aktif',
        'suspended' => 'Dinonaktifkan',
        'open' => 'Perlu Tinjauan',
        'dismissed' => 'Diabaikan (Aman)',
    ];
    $statusLabel = $label ?? ($statusLabels[$statusKey] ?? ucfirst(str_replace('_', ' ', $statusKey)));
@endphp

<span {{ $attributes->class(['status-badge', 'status-badge--'.$statusKey]) }} aria-label="Status: {{ $statusLabel }}">
    <span class="status-badge__dot" aria-hidden="true"></span>
    {{ $statusLabel }}
</span>
