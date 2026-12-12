@extends('layouts.app')

@section('title', 'Dasbor Saya – Balikin.ID')

@section('content')
<section class="py-5">
    <div class="container">
        @if (session('success'))
            <div class="alert alert-success rounded-3 mb-4">{{ session('success') }}</div>
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Halo, {{ $user->name }}</h1>
                <p class="text-muted mb-0">Kelola laporan barang hilang atau ditemukan, status klaim, dan notifikasi Anda.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($user->role === \App\Enums\UserRole::ADMIN)
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-warning fw-semibold rounded-pill px-4">Panel Admin</a>
                @endif
                <a href="{{ route('user.reports.index') }}" class="btn btn-outline-dark rounded-pill px-4">Laporan Saya</a>
                <a href="{{ route('user.matches.index') }}" class="btn btn-outline-dark rounded-pill px-4">SmartMatch</a>
                <a href="{{ route('user.claims.index') }}" class="btn btn-outline-dark rounded-pill px-4">Klaim Saya</a>
                <a href="{{ route('user.notifications.index') }}" class="btn btn-outline-dark rounded-pill px-4">Notifikasi</a>
                <a href="{{ route('user.profile') }}" class="btn btn-outline-dark rounded-pill px-4">Edit Profil</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-light border rounded-pill px-4">Keluar</button>
                </form>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <span class="text-muted small">Laporan Barang Hilang</span>
                    <h2 class="h3 fw-bold mt-1 mb-0">{{ $lostReportsCount }}</h2>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <span class="text-muted small">Laporan Barang Temuan</span>
                    <h2 class="h3 fw-bold mt-1 mb-0">{{ $foundReportsCount }}</h2>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <span class="text-muted small">Klaim Diajukan</span>
                    <h2 class="h3 fw-bold mt-1 mb-0">{{ $claims->count() }}</h2>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <span class="text-muted small">Notifikasi Belum Dibaca</span>
                    <h2 class="h3 fw-bold mt-1 mb-0">{{ $unreadCount }}</h2>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold mb-0">Riwayat Laporan Barang</h2>
                        <a href="{{ route('user.reports.index') }}" class="small fw-semibold text-decoration-underline">Kelola semua</a>
                    </div>
                    @forelse ($reports as $report)
                        @php
                            $isFound = $report->type === \App\Enums\ReportType::FOUND;
                            $detailUrl = $isFound ? route('found.show', $report->id) : route('lost.show', $report->id);
                            $isPubliclyViewable = in_array($report->status, [\App\Enums\ReportStatus::PUBLISHED, \App\Enums\ReportStatus::RESOLVED], true);
                            $isEditable = ! in_array($report->status, [\App\Enums\ReportStatus::RESOLVED, \App\Enums\ReportStatus::CLOSED], true);
                        @endphp
                        <div class="border-bottom py-3 d-flex justify-content-between align-items-start gap-2">
                            <div>
                                @if ($isPubliclyViewable)
                                    <a href="{{ $detailUrl }}" class="fw-semibold text-decoration-none">{{ $report->title ?? 'Laporan #' . $report->id }}</a>
                                @else
                                    <div class="fw-semibold">{{ $report->title ?? 'Laporan #' . $report->id }}</div>
                                @endif
                                <div class="text-muted small">{{ $report->created_at->translatedFormat('d M Y') }}</div>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    @if ($isEditable)
                                        <a href="{{ route('user.reports.edit', $report) }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">Edit</a>
                                    @endif
                                    <form method="POST" action="{{ route('user.reports.destroy', $report) }}" onsubmit="return confirm('Yakin ingin menghapus laporan ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">Hapus</button>
                                    </form>
                                </div>
                            </div>
                            <x-status-badge :status="$report->status ?? 'published'" />
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Belum ada laporan barang yang Anda buat.</p>
                    @endforelse
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold mb-0">Riwayat Klaim Barang</h2>
                        <a href="{{ route('user.claims.index') }}" class="small fw-semibold text-decoration-underline">Lihat semua</a>
                    </div>
                    @forelse ($claims as $claim)
                        @php
                            $claimReport = $claim->report;
                            $isClaimFound = $claimReport && $claimReport->type === \App\Enums\ReportType::FOUND;
                            $claimDetailUrl = $claimReport
                                ? ($isClaimFound ? route('found.show', $claimReport->id) : route('lost.show', $claimReport->id))
                                : null;
                            $claimStatusVal = $claim->status instanceof \BackedEnum ? $claim->status->value : (string) $claim->status;
                        @endphp
                        <div class="border-bottom py-3 d-flex justify-content-between align-items-start gap-2">
                            <div>
                                @if ($claimDetailUrl)
                                    <a href="{{ $claimDetailUrl }}" class="fw-semibold text-decoration-none">{{ $claimReport->title }}</a>
                                @else
                                    <div class="fw-semibold">{{ $claimReport->title ?? 'Klaim #' . $claim->id }}</div>
                                @endif
                                <div class="text-muted small">{{ $claim->created_at->translatedFormat('d M Y') }}</div>
                                @if ($claimStatusVal === 'approved' && $claimReport?->user)
                                    <div class="small mt-2 p-2 rounded-3" style="background: #fffdf3; border: 1px solid #ffdf80;">
                                        <strong>Kontak Pelapor:</strong> {{ $claimReport->user->name }}
                                        ({{ $claimReport->user->phone ?: $claimReport->user->email }})
                                    </div>
                                    <form method="POST" action="{{ route('claims.complete', $claim) }}" class="mt-2" onsubmit="return confirm('Konfirmasi bahwa barang telah diterima dan serah terima selesai?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-success rounded-pill px-3">Konfirmasi Selesai</button>
                                    </form>
                                @endif
                            </div>
                            <x-status-badge :status="$claim->status ?? 'pending'" />
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Belum ada pengajuan klaim barang.</p>
                    @endforelse
                </div>
            </div>

            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h2 class="h5 fw-bold mb-0">Rekomendasi Barang yang Cocok (SmartMatch)</h2>
                            <p class="text-muted small mb-0">Pencocokan otomatis berdasarkan kategori, nama, warna, lokasi, dan tanggal laporan Anda.</p>
                        </div>
                        <a href="{{ route('user.matches.index') }}" class="small fw-semibold text-decoration-underline">Lihat semua hasil SmartMatch</a>
                    </div>

                    @forelse ($smartMatches as $match)
                        @php
                            $isLostOwner = (int) $match->lostReport?->user_id === (int) $user->id;
                            $ownReport = $isLostOwner ? $match->lostReport : $match->foundReport;
                            $suggestedReport = $isLostOwner ? $match->foundReport : $match->lostReport;
                            $suggestedIsFound = $suggestedReport?->type === \App\Enums\ReportType::FOUND;
                            $suggestedUrl = $suggestedReport
                                ? ($suggestedIsFound ? route('found.show', $suggestedReport->id) : route('lost.show', $suggestedReport->id))
                                : route('user.matches.index');
                            $percent = $match->scorePercentage();
                            $reasons = $smartMatchReasons[$match->id] ?? [];
                        @endphp
                        <div class="border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge rounded-pill" style="background: #eaf5ee; color: #2f765c;">✦ {{ $percent }}% Cocok</span>
                                    <a href="{{ $suggestedUrl }}" class="fw-semibold text-decoration-none">{{ $suggestedReport?->title ?? 'Barang Rekomendasi' }}</a>
                                </div>
                                <div class="small text-muted mt-1">
                                    Cocok dengan laporan Anda: <strong>{{ $ownReport?->title }}</strong>
                                    @if ($reasons !== [])
                                        • {{ implode(', ', array_slice($reasons, 0, 3)) }}
                                    @endif
                                </div>
                            </div>
                            <a href="{{ $suggestedUrl }}#form-klaim" class="btn btn-sm btn-warning fw-semibold rounded-pill px-3">
                                Lihat &amp; Klaim
                            </a>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Belum ada rekomendasi barang yang cocok saat ini. Sistem akan memberi notifikasi saat kecocokan ditemukan.</p>
                    @endforelse
                </div>
            </div>

            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 fw-bold mb-0">Notifikasi Terbaru</h2>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('user.notifications.index') }}" class="small fw-semibold text-decoration-underline">Lihat semua</a>
                            @if ($unreadCount > 0)
                                <form method="POST" action="{{ route('user.notifications.readAll') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill">
                                        Tandai Semua Dibaca
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    @forelse ($notifications as $notification)
                        <div class="border-bottom py-3 d-flex justify-content-between align-items-center gap-3 {{ is_null($notification->read_at) ? 'bg-light px-3 rounded-3' : '' }}">
                            <div>
                                <div class="small fw-semibold">{{ $notification->data['title'] ?? 'Pemberitahuan Sistem' }}</div>
                                <div class="small text-muted">{{ $notification->data['message'] ?? 'Ada pembaruan pada aktivitas akun Anda.' }}</div>
                            </div>
                            @if (is_null($notification->read_at))
                                <form method="POST" action="{{ route('user.notifications.read', $notification->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-warning rounded-pill">Tandai Dibaca</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-muted small mb-0">Belum ada notifikasi baru.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>
@endsection