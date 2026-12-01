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
                <a href="{{ route('user.profile') }}" class="btn btn-outline-dark rounded-pill px-4">Edit Profil</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-light border rounded-pill px-4">Keluar</button>
                </form>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <span class="text-muted small">Total Laporan Saya</span>
                    <h2 class="h3 fw-bold mt-1 mb-0">{{ $reports->count() }}</h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <span class="text-muted small">Riwayat Klaim Saya</span>
                    <h2 class="h3 fw-bold mt-1 mb-0">{{ $claims->count() }}</h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <span class="text-muted small">Notifikasi Belum Dibaca</span>
                    <h2 class="h3 fw-bold mt-1 mb-0">{{ $unreadCount }}</h2>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <h2 class="h5 fw-bold mb-3">Riwayat Laporan Barang</h2>
                    @forelse ($reports as $report)
                        <div class="border-bottom py-3 d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-semibold">{{ $report->title ?? 'Laporan #' . $report->id }}</div>
                                <div class="text-muted small">{{ $report->created_at->translatedFormat('d M Y') }}</div>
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
                    <h2 class="h5 fw-bold mb-3">Riwayat Klaim Barang</h2>
                    @forelse ($claims as $claim)
                        <div class="border-bottom py-3 d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-semibold">{{ $claim->report->title ?? 'Klaim #' . $claim->id }}</div>
                                <div class="text-muted small">{{ $claim->created_at->translatedFormat('d M Y') }}</div>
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
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold mb-0">Notifikasi Terbaru</h2>
                        @if ($unreadCount > 0)
                            <form method="POST" action="{{ route('user.notifications.readAll') }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill">
                                    Tandai Semua Dibaca
                                </button>
                            </form>
                        @endif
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