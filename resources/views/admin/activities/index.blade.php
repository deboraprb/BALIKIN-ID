@extends('layouts.admin')

@section('title', 'Log Aktivitas — Admin Balikin.ID')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Log Aktivitas Administrasi</h1>
        <p class="text-muted mb-0">Catatan waktu dan tindakan administrasi yang dilakukan di sistem.</p>
    </div>

    <div class="admin-card p-4 mb-4">
        <form action="{{ route('admin.activities.index') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label for="filter-action" class="form-label">Jenis Aktivitas</label>
                <select id="filter-action" name="action" class="form-select">
                    <option value="">Semua Aktivitas</option>
                    @foreach ($availableActions as $action)
                        <option value="{{ $action }}" @selected(request('action') === $action)>
                            {{ (new \App\Models\ActivityLog(['action' => $action]))->actionLabel() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-dark rounded-pill px-4">Terapkan Filter</button>
                <a href="{{ route('admin.activities.index') }}" class="btn btn-outline-secondary rounded-pill px-3">Atur Ulang</a>
            </div>
        </form>
    </div>

    <div class="admin-card p-3 p-md-4">
        <div class="table-responsive">
            <table class="table admin-table mb-0">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pelaku</th>
                        <th>Peran</th>
                        <th>Aktivitas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $activity)
                        <tr>
                            <td class="text-muted small">{{ $activity->created_at->translatedFormat('d M Y, H:i') }} WIB</td>
                            <td class="fw-semibold">{{ $activity->actor?->name ?? 'Sistem' }}</td>
                            <td>{{ $activity->actor_role_snapshot === 'admin' ? 'Admin' : ($activity->actor_role_snapshot ?: '-') }}</td>
                            <td>{{ $activity->actionLabel() }}</td>
                            <td class="small text-muted">
                                {{ $activity->summaryText() ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Belum ada aktivitas administrasi yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $activities->links() }}
        </div>
    </div>
@endsection
