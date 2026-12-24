@php($staffSidebar = auth()->check())
<!DOCTYPE html>
<html lang="en" data-layout="vertical" data-topbar="light" data-sidebar="dark"
      data-sidebar-size="lg" data-sidebar-image="none">

<head>
    @if($staffSidebar)
        <script>
            try {
                const prefs = JSON.parse(localStorage.getItem('oel-sidebar-{{ auth()->id() }}') || '{}');
                if (prefs.theme === 'light') document.documentElement.classList.add('sb-light');
                if (prefs.mini === true) document.documentElement.classList.add('sb-mini');
            } catch {}
        </script>
    @endif
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Admin Dashboard</title>

    <!-- Favicon -->
    <link rel="shortcut icon" href="{{ asset('assets/img/favicon.png') }}">

    <!-- ===================== CSS ===================== -->
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/line-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/material.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/morris/morris.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('assets/css/crm-theme.css') }}?v={{ filemtime(public_path('assets/css/crm-theme.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/notification-center.css') }}?v={{ filemtime(public_path('assets/css/notification-center.css')) }}">
    <script defer src="{{ asset('assets/js/notification-center.js') }}"></script>

    @yield('style')
    <link rel="stylesheet" href="{{ asset('assets/css/oel-ui.css') }}?v={{ filemtime(public_path('assets/css/oel-ui.css')) }}">
    <script defer src="{{ asset('assets/js/oel-ui.js') }}?v={{ filemtime(public_path('assets/js/oel-ui.js')) }}"></script>
    @stack('admin-styles')
    @if($staffSidebar)
        <link rel="stylesheet" href="{{ asset('assets/css/oel-sidebar.css') }}?v={{ filemtime(public_path('assets/css/oel-sidebar.css')) }}">
        <script defer src="{{ asset('assets/js/oel-sidebar.js') }}?v={{ filemtime(public_path('assets/js/oel-sidebar.js')) }}"></script>
        <link rel="stylesheet" href="{{ asset('assets/css/oel-header.css') }}?v={{ filemtime(public_path('assets/css/oel-header.css')) }}">
        <script defer src="{{ asset('assets/js/oel-header.js') }}?v={{ filemtime(public_path('assets/js/oel-header.js')) }}"></script>
    @endif
</head>

<body>

<div class="main-wrapper{{ $staffSidebar ? ' oel-staff' : '' }}">

    @if($staffSidebar)
        @php($sections = \App\Support\StaffSidebar::sections(auth()->user(), $verticalMenuData[0]->menu))
        @include('admin.include.header', \App\Support\Header::data(auth()->user(), $sections))
    @endif
    @include($staffSidebar ? 'layouts.partials.sidebar' : 'admin.include.sidebar')

    <!-- Page Wrapper -->
    <div class="page-wrapper">
        <div class="content container-fluid">
            @yield('main-content')
        </div>
    </div>

</div>

<!-- ===================== CORE JS ===================== -->

<!-- jQuery (LOAD ONCE ONLY) -->
<script src="{{ asset('assets/js/jquery-3.7.1.min.js') }}"></script>

<!-- Bootstrap -->
<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>

<!-- Slimscroll -->
<script src="{{ asset('assets/js/jquery.slimscroll.min.js') }}"></script>

<!-- Charts / Utilities -->
<script src="{{ asset('assets/plugins/raphael/raphael.min.js') }}"></script>
<script src="{{ asset('assets/js/greedynav.js') }}"></script>

<!-- Theme -->
<script src="{{ asset('assets/js/layout.js') }}"></script>
@unless($staffSidebar)
    <script src="{{ asset('assets/js/theme-settings.js') }}"></script>
@endunless
<script src="{{ asset('assets/js/app.js') }}"></script>

<!-- ===================== PAGE SCRIPTS (VERY IMPORTANT) ===================== -->
@yield('page-script')
@yield('scripts')

<!-- ===================== TOASTR ===================== -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jQuery-slimScroll/1.3.8/jquery.slimscroll.min.js"></script>
@unless($staffSidebar)
<script>
    $(document).ready(function () {
        $('#mobile_btn').on('click', function () {
            $('#sidebar').toggleClass('sidebarNew');
        });

        $('.sidebar-overlay').on('click', function () {
            $('#sidebar').removeClass('sidebarNew');
        });
    });
</script>
@endunless

</body>
</html>
