@extends('layouts.app')

@section('title', 'Notifikasi – Balikin.ID')

@push('styles')
    @vite('resources/css/pages/user-pages.css')
@endpush

@section('content')
<section class="user-page-section">
    <div class="container">
        @if (session('success'))
            <div class="alert alert-success mb-4" role="status">{{ session('success') }}</div>
        @endif

        <div class="user-page-header d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <a href="{{ route('user.dashboard') }}" class="user-back-link">← Kembali ke Dasbor</a>
                <h1 class="mt-2 mb-1">Notifikasi</h1>
                <p class="text-muted mb-0">
                    Pembaruan status laporan, verifikasi klaim, dan konfirmasi pengembalian barang Anda.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('user.notifications.index') }}" class="btn btn-sm {{ $filter !== 'unread' ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">
                    Semua
                </a>
                <a href="{{ route('user.notifications.index', ['filter' => 'unread']) }}" class="btn btn-sm {{ $filter === 'unread' ? 'btn-dark' : 'btn-outline-dark' }} rounded-pill px-3">
                    Belum Dibaca ({{ $unreadCount }})
                </a>
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('user.notifications.readAll') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-warning fw-semibold rounded-pill px-3">
                            Tandai Semua Dibaca
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card user-list-card">
            @forelse ($notifications as $notification)
                <div class="border-bottom py-3 d-flex flex-wrap justify-content-between align-items-start gap-3 {{ is_null($notification->read_at) ? 'user-notification-item--unread' : '' }}">
                    <div class="flex-grow-1">
                        <div class="fw-semibold">{{ $notification->data['title'] ?? 'Pemberitahuan Sistem' }}</div>
                        <div class="small text-muted mt-1">{{ $notification->data['message'] ?? 'Ada pembaruan pada aktivitas akun Anda.' }}</div>
                        <div class="small text-muted mt-1">{{ $notification->created_at->translatedFormat('d M Y, H:i') }} WIB</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @if (! empty($notification->data['url']))
                            <a href="{{ $notification->data['url'] }}" class="btn btn-sm btn-outline-dark rounded-pill px-3">Buka</a>
                        @endif
                        @if (is_null($notification->read_at))
                            <form method="POST" action="{{ route('user.notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-warning rounded-pill px-3">Tandai Dibaca</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-5">
                    <p class="fw-semibold mb-1">Tidak ada notifikasi.</p>
                    <p class="text-muted small mb-0">
                        {{ $filter === 'unread' ? 'Semua notifikasi Anda sudah dibaca.' : 'Belum ada pemberitahuan sistem untuk akun Anda.' }}
                    </p>
                </div>
            @endforelse

            <div class="mt-3">
                {{ $notifications->links() }}
            </div>
        </div>
    </div>
</section>
@endsection
