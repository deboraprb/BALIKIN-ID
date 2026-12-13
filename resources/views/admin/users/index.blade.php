@extends('layouts.admin')

@section('title', 'Manajemen Pengguna — Admin Balikin.ID')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Manajemen Pengguna</h1>
        <p class="text-muted mb-0">Kelola daftar pengguna dan status keaktifan akun secara aman.</p>
    </div>

    <div class="admin-card p-4 mb-4">
        <form action="{{ route('admin.users.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-12 col-lg-5">
                <label for="filter-user-q" class="form-label">Cari Nama / Email</label>
                <input type="search" id="filter-user-q" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama atau email pengguna...">
            </div>
            <div class="col-md-6 col-lg-4">
                <label for="filter-user-role" class="form-label">Peran</label>
                <select id="filter-user-role" name="role" class="form-select">
                    <option value="">Semua Peran</option>
                    <option value="user" @selected(request('role') === 'user')>Pengguna</option>
                    <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                </select>
            </div>
            <div class="col-md-6 col-lg-3">
                <label for="filter-user-status" class="form-label">Status</label>
                <select id="filter-user-status" name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="suspended" @selected(request('status') === 'suspended')>Dinonaktifkan</option>
                </select>
            </div>
            <div class="col-12">
                <div class="admin-filter-actions pt-2 border-top">
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary rounded-pill">Atur Ulang</a>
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
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Jumlah Laporan</th>
                        <th>Bergabung</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="fw-semibold">{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ ($user->role?->value ?? $user->role) === 'admin' ? 'Admin' : 'Pengguna' }}</td>
                            <td><x-status-badge :status="$user->status ?? 'active'" /></td>
                            <td>{{ $user->reports_count }}</td>
                            <td class="text-muted small">{{ $user->created_at->translatedFormat('d M Y') }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                    Lihat Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada data pengguna yang sesuai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $users->links() }}
        </div>
    </div>
@endsection
