@extends('layouts.admin')

@section('title', 'Detail Laporan — Admin Balikin.ID')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('admin.reports.index') }}" class="small text-decoration-underline">← Kembali ke Daftar Laporan</a>
            <h1 class="h3 fw-bold mt-2 mb-0">{{ $report->title }}</h1>
        </div>
        <x-status-badge :status="$report->status ?? 'draft'" />
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="admin-card p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Informasi Laporan</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted">Jenis Laporan</dt>
                    <dd class="col-sm-8">{{ strtolower($report->type?->value ?? $report->type) === 'found' ? 'Barang Temuan' : 'Barang Hilang' }}</dd>

                    <dt class="col-sm-4 text-muted">Kategori</dt>
                    <dd class="col-sm-8">{{ $report->category?->name ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Lokasi Area</dt>
                    <dd class="col-sm-8">{{ $report->location_area }}</dd>

                    <dt class="col-sm-4 text-muted">Waktu Kejadian</dt>
                    <dd class="col-sm-8">{{ $report->event_at ? $report->event_at->translatedFormat('d M Y, H:i') . ' WIB' : 'Tidak dicantumkan' }}</dd>

                    <dt class="col-sm-4 text-muted">Pelapor</dt>
                    <dd class="col-sm-8">{{ $report->user?->name ?? '-' }} ({{ $report->user?->email ?? '-' }})</dd>

                    <dt class="col-sm-4 text-muted">Deskripsi Umum</dt>
                    <dd class="col-sm-8 mb-0">{{ $report->description }}</dd>
                </dl>
            </div>

            <div class="admin-card p-4" style="background: #fffdf3; border-color: #ffdf80;">
                <h2 class="h6 fw-bold text-uppercase mb-3" style="color: #87421b;">Detail Rahasia Verifikasi (Hanya Admin)</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted">Titik Lokasi Spesifik</dt>
                    <dd class="col-sm-8">{{ $privateLocation ?: 'Tidak dicantumkan' }}</dd>

                    <dt class="col-sm-4 text-muted">Ciri Khusus / Bukti</dt>
                    <dd class="col-sm-8 mb-0">{{ $privateIdentification ?: 'Tidak dicantumkan' }}</dd>
                </dl>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="admin-card p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Perbarui Status Laporan</h2>
                <form method="POST" action="{{ route('admin.reports.updateStatus', $report) }}" class="d-grid gap-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="status" class="form-label">Status Laporan</label>
                        <select id="status" name="status" class="form-select" required>
                            @php
                                $currentStatus = $report->status instanceof \BackedEnum ? $report->status->value : (string) $report->status;
                            @endphp
                            <option value="draft" @selected($currentStatus === 'draft')>Menunggu Verifikasi</option>
                            <option value="published" @selected($currentStatus === 'published')>Aktif (Terbit)</option>
                            <option value="resolved" @selected($currentStatus === 'resolved')>Dikembalikan</option>
                            <option value="closed" @selected($currentStatus === 'closed')>Ditutup</option>
                            <option value="rejected" @selected($currentStatus === 'rejected')>Ditolak</option>
                        </select>
                    </div>
                    <button type="submit" class="btn balikin-btn balikin-btn--primary w-100">Simpan Status</button>
                </form>
            </div>

            <div class="admin-card p-4 border-danger-subtle">
                <h2 class="h6 fw-bold text-danger mb-2">Arsipkan Laporan</h2>
                <p class="small text-muted mb-3">
                    Gunakan tindakan ini jika laporan tidak sesuai ketentuan atau duplikat. Data hanya diarsipkan sementara dan tidak dihapus permanen.
                </p>
                <form method="POST" action="{{ route('admin.reports.destroy', $report) }}" onsubmit="return confirm('Yakin ingin mengarsipkan laporan ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger rounded-pill w-100">Arsipkan Laporan</button>
                </form>
            </div>
        </div>
    </div>
@endsection
