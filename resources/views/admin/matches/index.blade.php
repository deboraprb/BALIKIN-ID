@extends('layouts.admin')

@section('title', 'SmartMatch — Admin Balikin.ID')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">SmartMatch (Pencocokan Otomatis)</h1>
            <p class="text-muted mb-0">
                Pantau rekomendasi kecocokan otomatis antara laporan barang hilang dan barang temuan, atau jalankan pemindaian ulang.
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="admin-badge-role">Kemungkinan Cocok: {{ $proposedCount }}</span>
            <form method="POST" action="{{ route('admin.matches.scan') }}">
                @csrf
                <button type="submit" class="btn balikin-btn balikin-btn--primary">
                    ✦ Jalankan Pemindaian SmartMatch
                </button>
            </form>
        </div>
    </div>

    <div class="admin-card p-4 mb-4">
        <form action="{{ route('admin.matches.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-6 col-lg-7">
                <label for="filter-match-status" class="form-label">Status Kecocokan</label>
                <select id="filter-match-status" name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="proposed" @selected(request('status') === 'proposed')>Kemungkinan Cocok</option>
                    <option value="accepted" @selected(request('status') === 'accepted')>Diterima (Cocok)</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                    <option value="expired" @selected(request('status') === 'expired')>Kedaluwarsa</option>
                </select>
            </div>
            <div class="col-md-6 col-lg-5">
                <div class="admin-filter-actions">
                    <a href="{{ route('admin.matches.index') }}" class="btn btn-outline-secondary rounded-pill">Atur Ulang</a>
                    <button type="submit" class="btn btn-dark rounded-pill">Terapkan Filter</button>
                </div>
            </div>
        </form>
    </div>

    <div class="admin-card p-3 p-md-4">
        <div class="table-responsive">
            <table class="table admin-table mb-0">
                <thead>
                    <tr>
                        <th>Skor</th>
                        <th>Laporan Barang Hilang</th>
                        <th>Laporan Barang Temuan</th>
                        <th>Faktor Kecocokan</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($matches as $match)
                        @php
                            $percent = $match->scorePercentage();
                            $reasons = $reasonsMap[$match->id] ?? [];
                            $isProposed = $match->status === \App\Enums\MatchStatus::PROPOSED;
                        @endphp
                        <tr>
                            <td>
                                <span class="badge rounded-pill px-3 py-2" style="background: {{ $percent >= 70 ? '#eaf5ee' : '#fff6d8' }}; color: {{ $percent >= 70 ? '#2f765c' : '#7b6119' }};">
                                    {{ $percent }}%
                                </span>
                            </td>
                            <td>
                                @if ($match->lostReport)
                                    <a href="{{ route('admin.reports.show', $match->lostReport) }}" class="fw-semibold text-decoration-underline">
                                        {{ $match->lostReport->title }}
                                    </a>
                                    <div class="small text-muted">
                                        {{ $match->lostReport->user?->name ?? '-' }} • {{ $match->lostReport->location_area }}
                                    </div>
                                @else
                                    <span class="text-muted">Laporan diarsipkan</span>
                                @endif
                            </td>
                            <td>
                                @if ($match->foundReport)
                                    <a href="{{ route('admin.reports.show', $match->foundReport) }}" class="fw-semibold text-decoration-underline">
                                        {{ $match->foundReport->title }}
                                    </a>
                                    <div class="small text-muted">
                                        {{ $match->foundReport->user?->name ?? '-' }} • {{ $match->foundReport->location_area }}
                                    </div>
                                @else
                                    <span class="text-muted">Laporan diarsipkan</span>
                                @endif
                            </td>
                            <td style="max-width: 240px;">
                                <div class="small text-muted">{{ $reasons !== [] ? implode(' • ', $reasons) : '-' }}</div>
                            </td>
                            <td>
                                <x-status-badge :status="$match->status ?? 'proposed'" />
                            </td>
                            <td class="text-end">
                                @if ($isProposed)
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <form method="POST" action="{{ route('admin.matches.updateStatus', $match) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="accepted">
                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Cocok</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.matches.updateStatus', $match) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Tolak</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="small text-muted">
                                        {{ $match->reviewer?->name ? 'Oleh ' . $match->reviewer->name : '-' }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada hasil kecocokan SmartMatch. Klik "Jalankan Pemindaian SmartMatch" untuk memeriksa laporan aktif.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $matches->links() }}
        </div>
    </div>
@endsection
