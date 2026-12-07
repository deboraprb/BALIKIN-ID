@extends('layouts.admin')

@section('title', 'Dasbor Admin — Balikin.ID')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Dasbor Admin</h1>
            <p class="text-muted mb-0">Ringkasan laporan barang, pengguna, dan aktivitas sistem BALIKIN.ID.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.claims.index') }}" class="btn btn-outline-dark rounded-pill px-4">
                Verifikasi Klaim ({{ $stats['pending_claims'] }})
            </a>
            <a href="{{ route('admin.reports.index') }}" class="btn balikin-btn balikin-btn--primary">
                Kelola Laporan
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-4">
            <div class="admin-stat-card">
                <span class="admin-stat-card__label">Total Barang Hilang</span>
                <div class="admin-stat-card__value">{{ $stats['lost_reports'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-4">
            <div class="admin-stat-card">
                <span class="admin-stat-card__label">Total Barang Temuan</span>
                <div class="admin-stat-card__value">{{ $stats['found_reports'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-4">
            <div class="admin-stat-card">
                <span class="admin-stat-card__label">Total Pengguna</span>
                <div class="admin-stat-card__value">{{ $stats['total_users'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-4">
            <div class="admin-stat-card">
                <span class="admin-stat-card__label">Menunggu Verifikasi</span>
                <div class="admin-stat-card__value">{{ $stats['pending_reports'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-4">
            <div class="admin-stat-card">
                <span class="admin-stat-card__label">Laporan Selesai</span>
                <div class="admin-stat-card__value">{{ $stats['completed_reports'] }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-4">
            <div class="admin-stat-card">
                <span class="admin-stat-card__label">Kategori Aktif</span>
                <div class="admin-stat-card__value">{{ $stats['active_categories'] }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="admin-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">Laporan Terbaru</h2>
                    <a href="{{ route('admin.reports.index') }}" class="small fw-semibold text-decoration-underline">Lihat semua</a>
                </div>
                @forelse ($recentReports as $report)
                    <div class="border-bottom py-3 d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <a href="{{ route('admin.reports.show', $report) }}" class="fw-semibold text-decoration-none">
                                {{ $report->title }}
                            </a>
                            <div class="text-muted small">
                                {{ strtolower($report->type?->value ?? $report->type) === 'found' ? 'Barang Temuan' : 'Barang Hilang' }}
                                • {{ $report->category?->name ?? 'Tanpa Kategori' }}
                                • {{ $report->created_at->translatedFormat('d M Y') }}
                            </div>
                        </div>
                        <x-status-badge :status="$report->status ?? 'draft'" />
                    </div>
                @empty
                    <p class="text-muted small mb-0">Belum ada laporan yang tercatat.</p>
                @endforelse
            </div>
        </div>

        <div class="col-lg-6">
            <div class="admin-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">Aktivitas Terbaru</h2>
                    <a href="{{ route('admin.activities.index') }}" class="small fw-semibold text-decoration-underline">Lihat semua</a>
                </div>
                @forelse ($recentActivities as $activity)
                    <div class="border-bottom py-3">
                        <div class="fw-semibold small">{{ $activity->actionLabel() }}</div>
                        <div class="text-muted small">
                            Oleh {{ $activity->actor?->name ?? 'Sistem' }}
                            • {{ $activity->created_at->translatedFormat('d M Y, H:i') }} WIB
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Belum ada aktivitas administrasi yang tercatat.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
