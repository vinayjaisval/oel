<li class="nav-item crm-notification-nav">
    <button type="button" id="crm-notification-bell" class="crm-notification-bell"
        aria-label="Notifications" aria-expanded="false" aria-haspopup="dialog" aria-controls="crm-notification-dialog"
        data-feed="{{ route('notification-center.feed') }}">
        <i class="fa-regular fa-bell" aria-hidden="true"></i>
        <span class="crm-notification-badge" aria-hidden="true" hidden></span>
    </button>
    <dialog id="crm-notification-dialog" class="crm-notifications crm-notification-dialog"
        aria-labelledby="crm-notification-title">
        @include('admin.notifications.panel', ['full' => false])
    </dialog>
</li>
