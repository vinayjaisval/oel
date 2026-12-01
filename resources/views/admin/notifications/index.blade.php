@extends('admin.include.app')

@section('main-content')
    <section class="crm-notifications crm-notification-page" aria-label="Notification Center">
        @include('admin.notifications.panel', ['full' => true])
    </section>
@endsection
