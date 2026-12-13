@extends('layouts.app')

@section('title', 'Klaim Saya – Balikin.ID')

@push('styles')
    @vite('resources/css/pages/user-pages.css')
@endpush

@section('content')
<section class="user-page-section">
    <div class="container">
        @if (session('success'))
            <div class="alert alert-success mb-4" role="status">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger mb-4" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="user-page-header d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <a href="{{ route('user.dashboard') }}" class="user-back-link">← Kembali ke Dasbor</a>
                <h1 class="mt-2 mb-1">Klaim Saya</h1>
                <p class="text-muted mb-0">Pantau status verifikasi pengajuan klaim barang hilang maupun barang temuan Anda.</p>
            </div>
            <a href="{{ route('search.index') }}" class="btn btn-outline-dark rounded-pill px-4">Jelajahi Barang</a>
        </div>

        <div class="card user-filter-card mb-4">
            <form action="{{ route('user.claims.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label for="filter-claim-status" class="form-label">Status Klaim</label>
                    <select id="filter-claim-status" name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="pending" @selected(request('status') === 'pending')>Menunggu Verifikasi</option>
                        <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
                        <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
                        <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                    </select>
                </div>
                <div class="col-md-6 d-flex flex-wrap justify-content-md-end gap-2">
                    <a href="{{ route('user.claims.index') }}" class="btn btn-outline-secondary rounded-pill">Atur Ulang</a>
                    <button type="submit" class="btn btn-dark rounded-pill">Terapkan Filter</button>
                </div>
            </form>
        </div>

        <div class="card user-list-card">
            @if ($claims->isEmpty())
                <div class="text-center py-5">
                    <p class="fw-semibold mb-1">Belum ada pengajuan klaim.</p>
                    <p class="text-muted small mb-3">Cari barang yang sesuai pada daftar barang hilang atau temuan untuk mengajukan klaim.</p>
                    <a href="{{ route('search.index') }}" class="btn btn-warning fw-semibold rounded-pill px-4">Cari Barang</a>
                </div>
            @else
                <div class="d-grid gap-3">
                    @foreach ($claims as $claim)
                        @php
                            $report = $claim->report;
                            $isFound = $report && $report->type === \App\Enums\ReportType::FOUND;
                            $detailUrl = $report
                                ? ($isFound ? route('found.show', $report->id) : route('lost.show', $report->id))
                                : null;
                            $statusVal = $claim->status instanceof \BackedEnum ? $claim->status->value : (string) $claim->status;
                        @endphp
                        <div class="user-claim-item">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    @if ($detailUrl)
                                        <a href="{{ $detailUrl }}" class="h6 fw-bold text-decoration-none d-inline-block mb-1">{{ $report->title }}</a>
                                    @else
                                        <div class="h6 fw-bold mb-1">Klaim #{{ $claim->id }} (Laporan diarsipkan)</div>
                                    @endif
                                    <div class="small text-muted">
                                        @if ($report)
                                            {{ $isFound ? 'Barang Temuan' : 'Barang Hilang' }}
                                            • {{ $report->category?->name ?? 'Lainnya' }}
                                            • {{ $report->location_area }}
                                            •
                                        @endif
                                        Diajukan {{ $claim->created_at->translatedFormat('d M Y, H:i') }} WIB
                                    </div>
                                </div>
                                <x-status-badge :status="$claim->status ?? 'pending'" />
                            </div>

                            @if ($claim->claimant_message)
                                <p class="small text-muted mb-2"><strong>Keterangan Anda:</strong> {{ $claim->claimant_message }}</p>
                            @endif

                            @if ($claim->review_notes)
                                <p class="small text-muted mb-2"><strong>Catatan Admin:</strong> {{ $claim->review_notes }}</p>
                            @endif

                            @if ($statusVal === 'approved' && $report?->user)
                                <div class="small user-handover-box mb-3">
                                    <strong>Koordinasi Serah Terima — Kontak Pembuat Laporan:</strong><br>
                                    Nama: {{ $report->user->name }} • Email: {{ $report->user->email }} • Telepon/WA: {{ $report->user->phone ?: 'Tidak dicantumkan' }}
                                </div>
                            @endif

                            <div class="d-flex flex-wrap gap-2">
                                @if ($detailUrl)
                                    <a href="{{ $detailUrl }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">Lihat Detail Barang</a>
                                @endif
                                @if ($statusVal === 'approved')
                                    <form method="POST" action="{{ route('claims.complete', $claim) }}" onsubmit="return confirm('Konfirmasi bahwa barang telah diterima dan serah terima selesai?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Konfirmasi Barang Diterima (Selesai)</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-3">
                    {{ $claims->links() }}
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
