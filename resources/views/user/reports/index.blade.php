@extends('layouts.app')

@section('title', 'Laporan Saya – Balikin.ID')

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
                <h1 class="mt-2 mb-1">Laporan Saya</h1>
                <p class="text-muted mb-0">Kelola, ubah, atau hapus laporan barang hilang dan barang temuan yang Anda buat.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('lost.create') }}" class="btn btn-outline-dark rounded-pill px-3">+ Lapor Hilang</a>
                <a href="{{ route('found.create') }}" class="btn btn-warning fw-semibold rounded-pill px-3">+ Lapor Temuan</a>
            </div>
        </div>

        <div class="card user-filter-card mb-4">
            <form action="{{ route('user.reports.index') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-6 col-lg-4">
                    <label for="filter-type" class="form-label">Jenis Laporan</label>
                    <select id="filter-type" name="type" class="form-select">
                        <option value="">Semua Jenis</option>
                        <option value="lost" @selected(strtolower(request('type', '')) === 'lost')>Barang Hilang</option>
                        <option value="found" @selected(strtolower(request('type', '')) === 'found')>Barang Temuan</option>
                    </select>
                </div>
                <div class="col-md-6 col-lg-4">
                    <label for="filter-status" class="form-label">Status</label>
                    <select id="filter-status" name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="draft" @selected(request('status') === 'draft')>Menunggu Verifikasi</option>
                        <option value="published" @selected(request('status') === 'published')>Aktif</option>
                        <option value="resolved" @selected(request('status') === 'resolved')>Dikembalikan</option>
                        <option value="closed" @selected(request('status') === 'closed')>Ditutup</option>
                        <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                    </select>
                </div>
                <div class="col-12 col-lg-4 d-flex flex-wrap justify-content-lg-end gap-2">
                    <a href="{{ route('user.reports.index') }}" class="btn btn-outline-secondary rounded-pill">Atur Ulang</a>
                    <button type="submit" class="btn btn-dark rounded-pill">Terapkan Filter</button>
                </div>
            </form>
        </div>

        <div class="card user-list-card">
            @if ($reports->isEmpty())
                <div class="text-center py-5">
                    <p class="fw-semibold mb-1">Belum ada laporan barang.</p>
                    <p class="text-muted small mb-3">Buat laporan barang hilang atau temuan agar komunitas dapat membantu.</p>
                    <div class="d-flex justify-content-center gap-2">
                        <a href="{{ route('lost.create') }}" class="btn btn-outline-dark rounded-pill px-4">Lapor Barang Hilang</a>
                        <a href="{{ route('found.create') }}" class="btn btn-warning fw-semibold rounded-pill px-4">Lapor Barang Temuan</a>
                    </div>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Jenis</th>
                                <th>Lokasi</th>
                                <th>Status</th>
                                <th>Klaim</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reports as $report)
                                @php
                                    $isFound = $report->type === \App\Enums\ReportType::FOUND;
                                    $detailUrl = $isFound ? route('found.show', $report->id) : route('lost.show', $report->id);
                                    $isPubliclyViewable = in_array($report->status, [\App\Enums\ReportStatus::PUBLISHED, \App\Enums\ReportStatus::RESOLVED], true);
                                    $isEditable = ! in_array($report->status, [\App\Enums\ReportStatus::RESOLVED, \App\Enums\ReportStatus::CLOSED], true);
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold">{{ $report->title }}</div>
                                        <div class="text-muted small">
                                            {{ $report->category?->name ?? 'Lainnya' }}
                                            @if ($report->color)
                                                • {{ $report->color }}
                                            @endif
                                            • {{ $report->created_at->translatedFormat('d M Y') }}
                                        </div>
                                    </td>
                                    <td>{{ $isFound ? 'Barang Temuan' : 'Barang Hilang' }}</td>
                                    <td>{{ $report->location_area }}</td>
                                    <td><x-status-badge :status="$report->status ?? 'published'" /></td>
                                    <td class="small text-muted">{{ $report->claims_count }} klaim</td>
                                    <td class="text-end">
                                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                            @if ($isPubliclyViewable)
                                                <a href="{{ $detailUrl }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Detail</a>
                                            @endif
                                            @if ($isEditable)
                                                <a href="{{ route('user.reports.edit', $report) }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">Edit</a>
                                            @endif
                                            <form method="POST" action="{{ route('user.reports.destroy', $report) }}" onsubmit="return confirm('Yakin ingin menghapus laporan ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    {{ $reports->links() }}
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
