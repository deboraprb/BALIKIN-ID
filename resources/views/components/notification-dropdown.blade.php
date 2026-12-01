@props(['id' => 'balikinNotifications'])

<div class="dropdown notification-dropdown">
    <button class="notification-trigger" type="button" id="{{ $id }}" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi, 2 belum dibaca">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span class="notification-trigger__dot" aria-hidden="true"></span>
    </button>

    <div class="dropdown-menu dropdown-menu-end notification-panel" aria-labelledby="{{ $id }}">
        <div class="notification-panel__header">
            <div>
                <strong>Pembaruan terbaru Anda</strong>
                <span>2 notifikasi baru</span>
            </div>
            <span class="notification-unread-count">2</span>
        </div>
        <a class="notification-item notification-item--unread" href="#browse">
            <span class="notification-item__icon notification-item__icon--yellow" aria-hidden="true">✦</span>
            <span>
                <strong>Kemungkinan kecocokan di sekitar</strong>
                <small>Tas punggung biru Anda mungkin telah ditemukan.</small>
                <time>Baru saja</time>
            </span>
        </a>
        <a class="notification-item" href="#how-it-works">
            <span class="notification-item__icon notification-item__icon--cream" aria-hidden="true">♡</span>
            <span>
                <strong>Kebaikan kecil sangat berarti</strong>
                <small>Laporan Anda telah dibagikan ke komunitas.</small>
                <time>2 jam yang lalu</time>
            </span>
        </a>
        <a class="notification-panel__all" href="#community">Lihat semua notifikasi</a>
    </div>
</div>
