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

                    <dt class="col-sm-4 text-muted">Warna Barang</dt>
                    <dd class="col-sm-8">{{ $report->color ?: '-' }}</dd>

                    @if ($report->additional_info)
                        <dt class="col-sm-4 text-muted">Informasi Tambahan</dt>
                        <dd class="col-sm-8">{{ $report->additional_info }}</dd>
                    @endif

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

            <div class="admin-card p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Foto Barang dari Pelapor</h2>
                @if ($report->photo)
                    <div class="rounded-4 overflow-hidden border mb-2" style="max-width: 560px;">
                        <img
                            src="{{ asset('storage/' . $report->photo) }}"
                            alt="{{ $report->title }}"
                            class="img-fluid w-100"
                            style="max-height: 360px; object-fit: cover;"
                        >
                    </div>
                    <a href="{{ asset('storage/' . $report->photo) }}" target="_blank" rel="noopener noreferrer" class="small fw-semibold text-decoration-underline">
                        Buka foto ukuran penuh ↗
                    </a>
                @else
                    <p class="small text-muted mb-0">Pelapor tidak mengunggah gambar barang.</p>
                @endif
            </div>

            <div class="admin-card p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Titik Lokasi Perkiraan Barang</h2>
                <x-admin-report-map :report="$report" map-id="admin-report-detail-map" />
            </div>

            <div class="admin-card p-4 mb-4" style="background: #fffdf3; border-color: #ffdf80;">
                <h2 class="h6 fw-bold text-uppercase mb-3" style="color: #87421b;">Detail Rahasia Verifikasi (Hanya Admin)</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-4 text-muted">Titik Lokasi Spesifik</dt>
                    <dd class="col-sm-8">{{ $privateLocation ?: 'Tidak dicantumkan' }}</dd>

                    <dt class="col-sm-4 text-muted">Ciri Khusus / Bukti</dt>
                    <dd class="col-sm-8 mb-0">{{ $privateIdentification ?: 'Tidak dicantumkan' }}</dd>
                </dl>
            </div>

            <div class="admin-card p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h5 fw-bold mb-0">Pengajuan Klaim &amp; Bukti Pendukung ({{ $report->claims->count() }})</h2>
                    <a href="{{ route('admin.claims.index', ['q' => $report->title]) }}" class="small fw-semibold text-decoration-underline">
                        Buka di Manajemen Klaim
                    </a>
                </div>

                @forelse ($report->claims as $claim)
                    @php
                        $claimStatusValue = $claim->status instanceof \BackedEnum ? $claim->status->value : (string) $claim->status;
                        $isClaimPending = in_array($claimStatusValue, ['pending', 'more_info_requested'], true);
                    @endphp
                    <div class="border rounded-4 p-3 mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="fw-semibold">{{ $claim->claimant?->name ?? 'Pengguna' }}</div>
                                <div class="small text-muted">
                                    {{ $claim->claimant?->email ?? '-' }} • {{ $claim->created_at->translatedFormat('d M Y, H:i') }} WIB
                                </div>
                            </div>
                            <x-status-badge :status="$claim->status" />
                        </div>

                        <div class="small mb-2">
                            <strong>Bukti Kepemilikan / Ciri Khusus:</strong>
                            <div>{{ ($decryptedClaimProofs[$claim->id] ?? null) ?: '-' }}</div>
                        </div>

                        @if ($claim->claimant_message)
                            <div class="small mb-2">
                                <strong>Keterangan Tambahan:</strong>
                                <div>{{ $claim->claimant_message }}</div>
                            </div>
                        @endif

                        @if ($claim->evidence_path)
                            <div class="mt-2 mb-3">
                                <div class="small fw-semibold mb-1">Gambar Bukti Klaim:</div>
                                <div class="rounded-3 overflow-hidden border mb-1" style="max-width: 320px;">
                                    <img
                                        src="{{ asset('storage/' . $claim->evidence_path) }}"
                                        alt="Bukti klaim oleh {{ $claim->claimant?->name ?? 'pengklaim' }}"
                                        class="img-fluid w-100"
                                        style="max-height: 220px; object-fit: cover;"
                                    >
                                </div>
                                <a href="{{ asset('storage/' . $claim->evidence_path) }}" target="_blank" rel="noopener noreferrer" class="small text-decoration-underline">
                                    Lihat gambar bukti penuh ↗
                                </a>
                            </div>
                        @else
                            <div class="small text-muted mb-2">Tidak ada gambar bukti klaim yang diunggah.</div>
                        @endif

                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <a href="{{ route('admin.claims.show', $claim) }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                Lihat Detail Klaim
                            </a>
                            @if ($isClaimPending)
                                <form method="POST" action="{{ route('admin.claims.approve', $claim) }}" onsubmit="return confirm('Setujui klaim ini dan nyatakan cocok?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Setujui Klaim</button>
                                </form>
                                <form method="POST" action="{{ route('admin.claims.reject', $claim) }}" onsubmit="return confirm('Tolak klaim ini?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Tolak Klaim</button>
                                </form>
                            @elseif ($claimStatusValue === 'approved')
                                <form method="POST" action="{{ route('admin.claims.complete', $claim) }}" onsubmit="return confirm('Tandai serah terima barang selesai (Completed)?');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3">Tandai Selesai (Completed)</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="small text-muted mb-0">Belum ada pengajuan klaim untuk laporan ini.</p>
                @endforelse
            </div>

            @if ($report->flags->isNotEmpty())
                <div class="admin-card p-4 mt-4 border-danger-subtle">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 fw-bold text-danger mb-0">Laporan Mencurigakan ({{ $report->flags->count() }})</h2>
                        <a href="{{ route('admin.flags.index') }}" class="small fw-semibold text-decoration-underline">Kelola semua flag</a>
                    </div>
                    @foreach ($report->flags as $flag)
                        <div class="border rounded-4 p-3 mb-2">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                <strong class="small">{{ $flag->reasonLabel() }}</strong>
                                <x-status-badge :status="$flag->status" />
                            </div>
                            <div class="small text-muted">
                                Dilaporkan oleh {{ $flag->reporter?->name ?? '-' }} • {{ $flag->created_at->translatedFormat('d M Y, H:i') }} WIB
                            </div>
                            @if ($flag->details)
                                <div class="small mt-1">{{ $flag->details }}</div>
                            @endif
                            @if ($flag->status === \App\Enums\ReportFlagStatus::OPEN)
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <form method="POST" action="{{ route('admin.flags.resolve', $flag) }}" onsubmit="return confirm('Tolak laporan ini sebagai mencurigakan?');">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3">Tolak Laporan</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.flags.dismiss', $flag) }}" onsubmit="return confirm('Tandai aman?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Tandai Aman</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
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
