@props(['id' => 'balikinNotifications'])

@php
    $authUser = auth()->user();
    $unreadCount = $authUser ? $authUser->unreadNotifications()->count() : 0;
    $recentNotifications = $authUser ? $authUser->notifications()->latest()->take(5)->get() : collect();
@endphp

<div class="dropdown notification-dropdown">
    <button
        class="notification-trigger"
        type="button"
        id="{{ $id }}"
        data-bs-toggle="dropdown"
        aria-expanded="false"
        aria-label="Notifikasi, {{ $unreadCount }} belum dibaca"
    >
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        @if ($unreadCount > 0)
            <span class="notification-trigger__dot" aria-hidden="true"></span>
        @endif
    </button>

    <div class="dropdown-menu dropdown-menu-end notification-panel" aria-labelledby="{{ $id }}">
        <div class="notification-panel__header">
            <div>
                <strong>Pembaruan terbaru Anda</strong>
                <span>{{ $unreadCount }} notifikasi belum dibaca</span>
            </div>
            <span class="notification-unread-count">{{ $unreadCount }}</span>
        </div>

        @forelse ($recentNotifications as $notification)
            <a
                class="notification-item {{ is_null($notification->read_at) ? 'notification-item--unread' : '' }}"
                href="{{ $notification->data['url'] ?? route('user.dashboard') }}"
            >
                <span class="notification-item__icon notification-item__icon--yellow" aria-hidden="true">✦</span>
                <span>
                    <strong>{{ $notification->data['title'] ?? 'Pemberitahuan Sistem' }}</strong>
                    <small>{{ $notification->data['message'] ?? 'Ada pembaruan pada aktivitas akun Anda.' }}</small>
                    <time>{{ $notification->created_at->diffForHumans() }}</time>
                </span>
            </a>
        @empty
            <div class="px-3 py-3 text-muted small">
                Belum ada notifikasi terbaru.
            </div>
        @endforelse

        <a class="notification-panel__all" href="{{ route('user.notifications.index') }}">Lihat semua notifikasi</a>
    </div>
</div>
