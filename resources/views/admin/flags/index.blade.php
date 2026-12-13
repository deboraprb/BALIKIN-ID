@extends('layouts.admin')

@section('title', 'Laporan Mencurigakan — Admin Balikin.ID')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Penanganan Laporan Mencurigakan</h1>
            <p class="text-muted mb-0">
                Tinjau laporan yang ditandai mencurigakan oleh pengguna, lalu tentukan untuk menandai aman atau menolak/mengarsipkan laporan terkait.
            </p>
        </div>
        <div class="admin-badge-role">
            Perlu Tinjauan: {{ $openCount }}
        </div>
    </div>

    <div class="admin-card p-4 mb-4">
        <form action="{{ route('admin.flags.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label for="filter-reason" class="form-label">Alasan</label>
                <select id="filter-reason" name="reason" class="form-select">
                    <option value="">Semua Alasan</option>
                    @foreach (\App\Models\ReportFlag::reasonOptions() as $key => $label)
                        <option value="{{ $key }}" @selected(request('reason') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label for="filter-status" class="form-label">Status Penanganan</label>
                <select id="filter-status" name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="open" @selected(request('status') === 'open')>Perlu Tinjauan</option>
                    <option value="resolved" @selected(request('status') === 'resolved')>Ditindak (Selesai)</option>
                    <option value="dismissed" @selected(request('status') === 'dismissed')>Diabaikan (Aman)</option>
                </select>
            </div>
            <div class="col-12">
                <div class="admin-filter-actions pt-2 border-top">
                    <a href="{{ route('admin.flags.index') }}" class="btn btn-outline-secondary rounded-pill">Reset</a>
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
                        <th>Laporan Barang</th>
                        <th>Pelapor Flag</th>
                        <th>Alasan &amp; Keterangan</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($flags as $flag)
                        @php
                            $report = $flag->report;
                            $isOpen = $flag->status === \App\Enums\ReportFlagStatus::OPEN;
                        @endphp
                        <tr>
                            <td>
                                @if ($report && ! $report->trashed())
                                    <a href="{{ route('admin.reports.show', $report) }}" class="fw-semibold text-decoration-underline">
                                        {{ $report->title }}
                                    </a>
                                    <div class="small text-muted">
                                        Pembuat: {{ $report->user?->name ?? '-' }} • {{ $report->location_area }}
                                    </div>
                                    <div class="mt-1">
                                        <x-status-badge :status="$report->status" />
                                    </div>
                                @elseif ($report)
                                    <div class="fw-semibold text-muted">{{ $report->title }} (Diarsipkan)</div>
                                @else
                                    <span class="text-muted">Laporan tidak ditemukan</span>
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $flag->reporter?->name ?? '-' }}</div>
                                <div class="small text-muted">{{ $flag->reporter?->email ?? '-' }}</div>
                            </td>
                            <td style="max-width: 280px;">
                                <div class="fw-semibold small">{{ $flag->reasonLabel() }}</div>
                                @if ($flag->details)
                                    <div class="small text-muted mt-1">{{ $flag->details }}</div>
                                @endif
                                @if ($flag->review_notes)
                                    <div class="small text-muted mt-1"><strong>Catatan Admin:</strong> {{ $flag->review_notes }}</div>
                                @endif
                            </td>
                            <td>
                                <x-status-badge :status="$flag->status ?? 'open'" />
                            </td>
                            <td class="text-muted small">
                                {{ $flag->created_at->translatedFormat('d M Y, H:i') }} WIB
                            </td>
                            <td class="text-end">
                                @if ($isOpen)
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <form method="POST" action="{{ route('admin.flags.resolve', $flag) }}" onsubmit="return confirm('Tolak laporan ini sebagai mencurigakan?');">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3">Tolak Laporan</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.flags.resolve', $flag) }}" onsubmit="return confirm('Tolak dan arsipkan laporan ini?');">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="action" value="archive">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Arsipkan</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.flags.dismiss', $flag) }}" onsubmit="return confirm('Tandai laporan ini aman dan abaikan laporan mencurigakan?');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">Tandai Aman</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="small text-muted">
                                        Ditinjau oleh {{ $flag->reviewer?->name ?? 'Admin' }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada laporan mencurigakan yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $flags->links() }}
        </div>
    </div>
@endsection
