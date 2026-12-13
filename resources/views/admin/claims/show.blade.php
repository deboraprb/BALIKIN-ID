@extends('layouts.admin')

@section('title', 'Detail Verifikasi Klaim — Admin Balikin.ID')

@push('styles')
    @vite('resources/css/pages/admin-detail.css')
@endpush

@section('content')
    @php
        $report = $claim->report;
        $claimStatusValue = $claim->status instanceof \BackedEnum ? $claim->status->value : (string) $claim->status;
        $isPending = in_array($claimStatusValue, ['pending', 'more_info_requested'], true);
        $isFound = $report && strtolower($report->type?->value ?? $report->type) === 'found';
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('admin.claims.index') }}" class="small text-decoration-underline">← Kembali ke Daftar Klaim</a>
            <h1 class="h3 fw-bold mt-2 mb-0">
                Verifikasi Klaim #{{ $claim->id }}
                @if ($report)
                    — {{ $report->title }}
                @endif
            </h1>
        </div>
        <x-status-badge :status="$claim->status ?? 'pending'" />
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="admin-card p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Bukti dari Pengklaim</h2>
                <dl class="row admin-detail-dl mb-3">
                    <dt class="col-sm-4 text-muted">Nama Pengklaim</dt>
                    <dd class="col-sm-8 fw-semibold">{{ $claim->claimant?->name ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Email</dt>
                    <dd class="col-sm-8">{{ $claim->claimant?->email ?? '-' }}</dd>

                    <dt class="col-sm-4 text-muted">Nomor Telepon</dt>
                    <dd class="col-sm-8">{{ $claim->claimant?->phone ?: 'Tidak dicantumkan' }}</dd>

                    <dt class="col-sm-4 text-muted">Tanggal Pengajuan</dt>
                    <dd class="col-sm-8">{{ $claim->created_at->translatedFormat('d M Y, H:i') }} WIB</dd>

                    <dt class="col-sm-4 text-muted">Bukti Kepemilikan / Ciri Khusus</dt>
                    <dd class="col-sm-8">{{ $ownershipProof ?: 'Tidak dicantumkan' }}</dd>

                    <dt class="col-sm-4 text-muted">Keterangan Tambahan</dt>
                    <dd class="col-sm-8 mb-0">{{ $claim->claimant_message ?: 'Tidak ada keterangan tambahan' }}</dd>
                </dl>

                <div class="border-top pt-3">
                    <h3 class="h6 fw-bold mb-2">Foto Bukti Pendukung Klaim</h3>
                    @if ($claim->evidence_path)
                        <div class="admin-media-frame admin-media-frame--claim mb-2">
                            <img
                                src="{{ asset('storage/' . $claim->evidence_path) }}"
                                alt="Foto bukti klaim oleh {{ $claim->claimant?->name ?? 'pengklaim' }}"
                                class="img-fluid w-100"
                                style="max-height: 360px; object-fit: cover;"
                            >
                        </div>
                        <a href="{{ asset('storage/' . $claim->evidence_path) }}" target="_blank" rel="noopener noreferrer" class="small fw-semibold text-decoration-underline">
                            Buka ukuran penuh ↗
                        </a>
                    @else
                        <p class="small text-muted mb-0">Pengklaim tidak mengunggah foto bukti pendukung.</p>
                    @endif
                </div>
            </div>

            @if ($report)
                <div class="admin-card p-4 mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 fw-bold mb-0">Data Laporan Terkait</h2>
                        <div class="d-flex align-items-center gap-2">
                            <x-status-badge :status="$report->status" />
                            <a href="{{ route('admin.reports.show', $report) }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                Lihat Detail Laporan
                            </a>
                        </div>
                    </div>

                    <dl class="row admin-detail-dl mb-3">
                        <dt class="col-sm-4 text-muted">Judul Barang</dt>
                        <dd class="col-sm-8 fw-semibold">{{ $report->title }}</dd>

                        <dt class="col-sm-4 text-muted">Jenis Laporan</dt>
                        <dd class="col-sm-8">{{ $isFound ? 'Barang Temuan' : 'Barang Hilang' }}</dd>

                        <dt class="col-sm-4 text-muted">Pembuat Laporan</dt>
                        <dd class="col-sm-8">{{ $report->user?->name ?? '-' }} ({{ $report->user?->email ?? '-' }})</dd>

                        <dt class="col-sm-4 text-muted">Deskripsi Laporan</dt>
                        <dd class="col-sm-8 mb-0">{{ $report->description }}</dd>
                    </dl>

                    <div class="admin-private-box p-3 mb-3">
                        <h3 class="admin-private-box__title mb-2">Data Rahasia Pembuat Laporan (Pembanding)</h3>
                        <dl class="row admin-detail-dl mb-0 small">
                            <dt class="col-sm-4 text-muted">Titik Lokasi Spesifik</dt>
                            <dd class="col-sm-8">{{ $privateLocation ?: 'Tidak dicantumkan' }}</dd>

                            <dt class="col-sm-4 text-muted">Ciri Khusus / Bukti</dt>
                            <dd class="col-sm-8 mb-0">{{ $privateIdentification ?: 'Tidak dicantumkan' }}</dd>
                        </dl>
                    </div>

                    @if ($report->photo)
                        <div class="mb-3">
                            <h3 class="h6 fw-bold mb-2">Foto Barang dari Pembuat Laporan</h3>
                            <div class="admin-media-frame admin-media-frame--claim">
                                <img
                                    src="{{ asset('storage/' . $report->photo) }}"
                                    alt="{{ $report->title }}"
                                    class="img-fluid w-100"
                                    style="max-height: 300px; object-fit: cover;"
                                >
                            </div>
                        </div>
                    @endif

                    <div class="border-top pt-3">
                        <h3 class="h6 fw-bold mb-2">Lokasi Perkiraan Barang</h3>
                        <x-admin-report-map :report="$report" map-id="admin-claim-report-map" />
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="admin-card p-4">
                <h2 class="h5 fw-bold mb-3">Keputusan Verifikasi Admin</h2>

                @if ($isPending)
                    <p class="small text-muted mb-3">
                        Cocokkan deskripsi bukti pengklaim dan foto bukti dengan detail laporan di samping. Jika disetujui, status laporan akan otomatis diperbarui menjadi selesai dan notifikasi dikirim ke kedua pengguna.
                    </p>

                    <form method="POST" action="{{ route('admin.claims.approve', $claim) }}" class="mb-3">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label for="approve-notes" class="form-label">Catatan Verifikasi (Opsional)</label>
                            <textarea
                                id="approve-notes"
                                name="review_notes"
                                rows="3"
                                class="form-control"
                                placeholder="Contoh: Ciri khusus dan foto bukti cocok dengan laporan."
                            >{{ old('review_notes') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-success rounded-pill w-100 fw-semibold">
                            Setujui Klaim &amp; Nyatakan Cocok
                        </button>
                    </form>

                    <hr class="my-3">

                    <form method="POST" action="{{ route('admin.claims.reject', $claim) }}" onsubmit="return confirm('Yakin ingin menolak klaim ini?');">
                        @csrf
                        @method('PATCH')
                        <div class="mb-3">
                            <label for="reject-notes" class="form-label">Alasan Penolakan (Opsional)</label>
                            <textarea
                                id="reject-notes"
                                name="review_notes"
                                rows="2"
                                class="form-control"
                                placeholder="Jelaskan singkat mengapa bukti belum cocok..."
                            ></textarea>
                        </div>
                        <button type="submit" class="btn btn-outline-danger rounded-pill w-100 fw-semibold">
                            Tolak Klaim
                        </button>
                    </form>
                @else
                    <dl class="row admin-detail-dl mb-0">
                        <dt class="col-sm-5 text-muted">Status Akhir</dt>
                        <dd class="col-sm-7"><x-status-badge :status="$claim->status" /></dd>

                        <dt class="col-sm-5 text-muted">Diverifikasi Oleh</dt>
                        <dd class="col-sm-7">{{ $claim->reviewer?->name ?? '-' }}</dd>

                        <dt class="col-sm-5 text-muted">Waktu Verifikasi</dt>
                        <dd class="col-sm-7">{{ $claim->reviewed_at ? $claim->reviewed_at->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}</dd>

                        <dt class="col-sm-5 text-muted">Catatan Admin</dt>
                        <dd class="col-sm-7 mb-0">{{ $claim->review_notes ?: '-' }}</dd>
                    </dl>

                    @if ($claimStatusValue === 'approved')
                        <hr class="my-3">
                        <p class="small text-muted mb-3">
                            Setelah proses pengembalian dan serah terima barang selesai dilakukan antara pelapor dan pengklaim, tandai status klaim menjadi <strong>Selesai (Completed)</strong>.
                        </p>
                        <form method="POST" action="{{ route('admin.claims.complete', $claim) }}" onsubmit="return confirm('Konfirmasi barang sudah diterima pemilik dan ubah status menjadi Selesai (Completed)?');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-primary rounded-pill w-100 fw-semibold">
                                Tandai Barang Dikembalikan (Completed)
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection
