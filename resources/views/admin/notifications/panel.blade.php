<div class="crm-notification-panel" data-notification-panel data-full="{{ (int) $full }}"
    data-feed="{{ route('notification-center.feed') }}" data-read-all="{{ route('notification-center.read-all') }}">
    <div class="crm-notification-heading">
        @if($full)
            <h1>Notifications</h1>
        @else
            <h2 id="crm-notification-title" tabindex="-1">Notifications</h2>
            <button type="button" class="crm-notification-close" data-close aria-label="Close notifications">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        @endif
    </div>
    <div class="crm-notification-toolbar" aria-label="Notification controls">
        <button type="button" data-filter="all" aria-pressed="true">All</button>
        <button type="button" data-filter="unread" aria-pressed="false">Unread</button>
        <button type="button" data-mark-all disabled><i class="fa-solid fa-check" aria-hidden="true"></i> Mark all as read</button>
    </div>
    <div class="crm-notification-list" tabindex="0" aria-label="Notification activity">
        <p class="crm-notification-status" role="status"></p>
        <button type="button" class="crm-notification-retry" data-retry hidden>Retry</button>
        <div data-items></div>
        @if($full)
            <button type="button" class="crm-notification-retry" data-more hidden>Load more</button>
        @endif
    </div>
    @unless($full)
        <div class="crm-notification-footer">
            <a href="{{ route('notification-center.index') }}">View all notifications <span aria-hidden="true">&rarr;</span></a>
        </div>
    @endunless
</div>
