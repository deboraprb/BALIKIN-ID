@extends('layouts.admin')

@section('title', 'Detail Pengguna — Admin Balikin.ID')

@push('styles')
    @vite('resources/css/pages/admin-detail.css')
@endpush

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <a href="{{ route('admin.users.index') }}" class="small text-decoration-underline">← Kembali ke Daftar Pengguna</a>
            <h1 class="h3 fw-bold mt-2 mb-0">{{ $user->name }}</h1>
        </div>
        <x-status-badge :status="$user->status ?? 'active'" />
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="admin-card p-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Informasi Akun Pengguna</h2>
                <dl class="row admin-detail-dl mb-0">
                    <dt class="col-sm-4 text-muted">Nama Lengkap</dt>
                    <dd class="col-sm-8">{{ $user->name }}</dd>

                    <dt class="col-sm-4 text-muted">Alamat Email</dt>
                    <dd class="col-sm-8">{{ $user->email }}</dd>

                    <dt class="col-sm-4 text-muted">Nomor Telepon</dt>
                    <dd class="col-sm-8">{{ $user->phone ?: 'Belum diisi' }}</dd>

                    <dt class="col-sm-4 text-muted">Peran</dt>
                    <dd class="col-sm-8">{{ ($user->role?->value ?? $user->role) === 'admin' ? 'Administrator' : 'Pengguna' }}</dd>

                    <dt class="col-sm-4 text-muted">Total Laporan</dt>
                    <dd class="col-sm-8">{{ $user->reports_count }}</dd>

                    <dt class="col-sm-4 text-muted">Total Klaim</dt>
                    <dd class="col-sm-8">{{ $user->claims_count }}</dd>

                    <dt class="col-sm-4 text-muted">Tanggal Bergabung</dt>
                    <dd class="col-sm-8 mb-0">{{ $user->created_at->translatedFormat('d M Y, H:i') }} WIB</dd>
                </dl>
            </div>

            <div class="admin-card p-4">
                <h2 class="h5 fw-bold mb-3">Laporan Terbaru Pengguna</h2>
                @forelse ($recentReports as $report)
                    <div class="border-bottom py-2 d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <a href="{{ route('admin.reports.show', $report) }}" class="fw-semibold text-decoration-none">{{ $report->title }}</a>
                            <div class="text-muted small">{{ $report->category?->name ?? '-' }} • {{ $report->created_at->translatedFormat('d M Y') }}</div>
                        </div>
                        <x-status-badge :status="$report->status ?? 'draft'" />
                    </div>
                @empty
                    <p class="text-muted small mb-0">Pengguna ini belum membuat laporan.</p>
                @endforelse
            </div>
        </div>

        <div class="col-lg-4">
            <div class="admin-card p-4">
                <h2 class="h5 fw-bold mb-3">Kelola Status Akun</h2>
                <form method="POST" action="{{ route('admin.users.updateStatus', $user) }}" class="d-grid gap-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="user-status" class="form-label">Status Akun</label>
                        @php
                            $currentUserStatus = $user->status instanceof \BackedEnum ? $user->status->value : (string) $user->status;
                        @endphp
                        <select id="user-status" name="status" class="form-select" required>
                            <option value="active" @selected($currentUserStatus === 'active')>Aktif</option>
                            <option value="suspended" @selected($currentUserStatus === 'suspended')>Dinonaktifkan</option>
                        </select>
                    </div>
                    <button type="submit" class="btn balikin-btn balikin-btn--primary w-100">Simpan Status Pengguna</button>
                </form>
                <p class="small text-muted mt-3 mb-0">
                    Demi keamanan, kata sandi dan peran pengguna tidak dapat dilihat maupun diubah melalui panel ini.
                </p>
            </div>
        </div>
    </div>
@endsection
