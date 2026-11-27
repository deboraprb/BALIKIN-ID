@props(['id' => 'balikinNotifications'])

<div class="dropdown notification-dropdown">
    <button class="notification-trigger" type="button" id="{{ $id }}" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications, 2 unread">
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span class="notification-trigger__dot" aria-hidden="true"></span>
    </button>

    <div class="dropdown-menu dropdown-menu-end notification-panel" aria-labelledby="{{ $id }}">
        <div class="notification-panel__header">
            <div>
                <strong>Your little updates</strong>
                <span>2 new notifications</span>
            </div>
            <span class="notification-unread-count">2</span>
        </div>
        <a class="notification-item notification-item--unread" href="#browse">
            <span class="notification-item__icon notification-item__icon--yellow" aria-hidden="true">✦</span>
            <span>
                <strong>A possible match is nearby</strong>
                <small>Your blue backpack may have been spotted.</small>
                <time>Just now</time>
            </span>
        </a>
        <a class="notification-item" href="#how-it-works">
            <span class="notification-item__icon notification-item__icon--cream" aria-hidden="true">♡</span>
            <span>
                <strong>A little kindness goes a long way</strong>
                <small>Your report was shared with the community.</small>
                <time>2 hours ago</time>
            </span>
        </a>
        <a class="notification-panel__all" href="#community">See all notifications</a>
    </div>
</div>
