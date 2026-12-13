@extends('layouts.admin')

@section('title', 'Manajemen Klaim — Admin Balikin.ID')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Manajemen Klaim Barang</h1>
            <p class="text-muted mb-0">
                Verifikasi pengajuan klaim barang hilang dan barang temuan dengan mencocokkan bukti pengklaim dan detail laporan.
            </p>
        </div>
        <div class="admin-badge-role">
            Menunggu Verifikasi: {{ $pendingCount }}
        </div>
    </div>

    <div class="admin-card p-4 mb-4">
        <form action="{{ route('admin.claims.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-12 col-lg-5">
                <label for="filter-q" class="form-label">Cari Barang / Pengklaim</label>
                <input
                    type="search"
                    id="filter-q"
                    name="q"
                    value="{{ request('q') }}"
                    class="form-control"
                    placeholder="Nama barang, lokasi, atau nama/email pengklaim..."
                >
            </div>
            <div class="col-md-6 col-lg-3">
                <label for="filter-type" class="form-label">Jenis Laporan</label>
                <select id="filter-type" name="type" class="form-select">
                    <option value="">Semua Jenis</option>
                    <option value="lost" @selected(strtolower(request('type', '')) === 'lost')>Barang Hilang</option>
                    <option value="found" @selected(strtolower(request('type', '')) === 'found')>Barang Temuan</option>
                </select>
            </div>
            <div class="col-md-6 col-lg-4">
                <label for="filter-status" class="form-label">Status Klaim</label>
                <select id="filter-status" name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="pending" @selected(request('status') === 'pending')>Menunggu Verifikasi</option>
                    <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                    <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
                </select>
            </div>
            <div class="col-12">
                <div class="admin-filter-actions pt-2 border-top">
                    <a href="{{ route('admin.claims.index') }}" class="btn btn-outline-secondary rounded-pill">Reset</a>
                    <button type="submit" class="btn btn-dark rounded-pill">Filter</button>
                </div>
            </div>
        </form>
    </div>

    <div class="admin-card p-3 p-md-4">
        <div class="table-responsive">
            <table class="table admin-table mb-0">
                <thead>
                    <tr>
                        <th>Barang Diklaim</th>
                        <th>Pengklaim</th>
                        <th>Pembuat Laporan</th>
                        <th>Bukti yang Dikirimkan</th>
                        <th>Status Klaim</th>
                        <th>Tanggal</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($claims as $claim)
                        @php
                            $report = $claim->report;
                            $isFound = $report && strtolower($report->type?->value ?? $report->type) === 'found';
                            $proofText = $decryptedProofs[$claim->id] ?? '';
                            $isPending = in_array(
                                $claim->status instanceof \BackedEnum ? $claim->status->value : (string) $claim->status,
                                ['pending', 'more_info_requested'],
                                true
                            );
                        @endphp
                        <tr>
                            <td>
                                @if ($report)
                                    <a href="{{ route('admin.reports.show', $report) }}" class="fw-semibold text-decoration-underline">
                                        {{ $report->title }}
                                    </a>
                                    <div class="small text-muted">
                                        {{ $isFound ? 'Barang Temuan' : 'Barang Hilang' }} • {{ $report->location_area }}
                                    </div>
                                    <div class="mt-1">
                                        <x-status-badge :status="$report->status" />
                                    </div>
                                @else
                                    <span class="text-muted">Laporan diarsipkan</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $claim->claimant?->name ?? '-' }}</div>
                                <div class="small text-muted">{{ $claim->claimant?->email ?? '-' }}</div>
                                @if ($claim->claimant?->phone)
                                    <div class="small text-muted">{{ $claim->claimant->phone }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $report?->user?->name ?? '-' }}</div>
                                <div class="small text-muted">{{ $report?->user?->email ?? '-' }}</div>
                            </td>
                            <td style="max-width: 260px;">
                                <div class="small">{{ \Illuminate\Support\Str::limit($proofText ?: '-', 90) }}</div>
                                @if ($claim->claimant_message)
                                    <div class="small text-muted mt-1">{{ \Illuminate\Support\Str::limit($claim->claimant_message, 60) }}</div>
                                @endif
                                @if ($claim->evidence_path)
                                    <div class="mt-2">
                                        <a href="{{ asset('storage/' . $claim->evidence_path) }}" target="_blank" rel="noopener noreferrer" class="small fw-semibold text-decoration-underline">
                                            Lihat Foto Bukti ↗
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <x-status-badge :status="$claim->status ?? 'pending'" />
                            </td>
                            <td class="text-muted small">
                                {{ $claim->created_at->translatedFormat('d M Y, H:i') }} WIB
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    <a href="{{ route('admin.claims.show', $claim) }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                        Detail
                                    </a>
                                    @if ($isPending)
                                        <form method="POST" action="{{ route('admin.claims.approve', $claim) }}" onsubmit="return confirm('Setujui klaim ini dan tandai laporan selesai?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">
                                                Setujui
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.claims.reject', $claim) }}" onsubmit="return confirm('Tolak pengajuan klaim ini?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                Tolak
                                            </button>
                                        </form>
                                    @elseif ($claim->status === \App\Enums\ClaimStatus::APPROVED)
                                        <form method="POST" action="{{ route('admin.claims.complete', $claim) }}" onsubmit="return confirm('Tandai serah terima barang telah selesai (Completed)?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3">
                                                Selesai
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                Belum ada pengajuan klaim yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $claims->links() }}
        </div>
    </div>
@endsection
