@extends('layouts.admin')

@section('title', 'Manajemen Laporan — Admin Balikin.ID')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Manajemen Laporan</h1>
            <p class="text-muted mb-0">Periksa laporan barang hilang dan temuan, ubah status, atau arsipkan laporan tidak sesuai.</p>
        </div>
    </div>

    <div class="admin-card p-4 mb-4">
        <form action="{{ route('admin.reports.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-6 col-lg-4">
                <label for="filter-q" class="form-label">Cari Judul / Lokasi</label>
                <input type="search" id="filter-q" name="q" value="{{ request('q') }}" class="form-control" placeholder="Kata kunci...">
            </div>
            <div class="col-md-6 col-lg-2">
                <label for="filter-type" class="form-label">Jenis</label>
                <select id="filter-type" name="type" class="form-select">
                    <option value="">Semua Jenis</option>
                    <option value="lost" @selected(strtolower(request('type', '')) === 'lost')>Barang Hilang</option>
                    <option value="found" @selected(strtolower(request('type', '')) === 'found')>Barang Temuan</option>
                </select>
            </div>
            <div class="col-md-6 col-lg-3">
                <label for="filter-category" class="form-label">Kategori</label>
                <select id="filter-category" name="category" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(request('category') == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-lg-3">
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
            <div class="col-12">
                <div class="admin-filter-footer">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" id="filter-flagged" name="flagged" value="1" @checked(request()->boolean('flagged'))>
                        <label class="form-check-label small" for="filter-flagged">Hanya tampilkan laporan yang ditandai mencurigakan</label>
                    </div>
                    <div class="admin-filter-actions">
                        <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-secondary rounded-pill">Atur Ulang</a>
                        <button type="submit" class="btn btn-dark rounded-pill">Terapkan Filter</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="admin-card p-3 p-md-4">
        <div class="table-responsive">
            <table class="table admin-table mb-0">
                <thead>
                    <tr>
                        <th>Judul Barang</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Lokasi</th>
                        <th>Pelapor</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $report)
                        <tr>
                            <td class="fw-semibold">
                                {{ $report->title }}
                                @if (($report->open_flags_count ?? 0) > 0)
                                    <span class="badge rounded-pill text-bg-danger ms-1">{{ $report->open_flags_count }} mencurigakan</span>
                                @endif
                            </td>
                            <td>{{ strtolower($report->type?->value ?? $report->type) === 'found' ? 'Barang Temuan' : 'Barang Hilang' }}</td>
                            <td>{{ $report->category?->name ?? '-' }}</td>
                            <td>{{ $report->location_area }}</td>
                            <td>{{ $report->user?->name ?? '-' }}</td>
                            <td><x-status-badge :status="$report->status ?? 'draft'" /></td>
                            <td class="text-muted small">{{ $report->created_at->translatedFormat('d M Y') }}</td>
                            <td class="text-end">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    @if ($report->status === \App\Enums\ReportStatus::DRAFT)
                                        <form method="POST" action="{{ route('admin.reports.updateStatus', $report) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="published">
                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Publikasikan</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.reports.show', $report) }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                        Lihat Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada laporan yang sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $reports->links() }}
        </div>
    </div>
@endsection
