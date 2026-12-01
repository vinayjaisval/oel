@php
    $tabs = [
        'student-profile' => 'Overview',
        'student-edit' => 'My profile',
        'applied-program' => 'Applied programs',
        'student-oel-360' => 'OEL 360',
    ];
    $active = request()->route()->getName();
    $title = $tabs[$active];
@endphp
@if (request()->header('X-Student-Portal') === 'partial')
    @include('admin.student.portal-page')
@else
<!doctype html>
<html lang="en" data-layout="vertical" data-topbar="light" data-sidebar="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | OEL Student</title>
    <link rel="icon" href="{{ asset('assets/img/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/plugins/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/line-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/student-profile.css') }}?v={{ filemtime(public_path('assets/css/student-profile.css')) }}">
    <script defer src="{{ asset('assets/js/jquery-3.7.1.min.js') }}"></script>
    <script defer src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script defer src="{{ asset('assets/js/student-portal.js') }}?v={{ filemtime(public_path('assets/js/student-portal.js')) }}"></script>
</head>
<body class="oel-student">
<div class="app" data-student-shell>
    <nav class="side" id="student-sidebar" aria-label="Student">
        <div class="logo">OEL</div>
        <div class="who">{{ auth()->user()->name }} · Student</div>
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <a href="{{ route('applied-program') }}" data-student-tab="applied-program" @if($active === 'applied-program') aria-current="page" @endif>Applied programs</a>
        <a href="{{ route('student-profile') }}" data-student-tab="student-profile" data-profile-nav @if(in_array($active, ['student-profile', 'student-edit'], true)) aria-current="page" @endif>My profile</a>
        <a href="{{ route('check-eligible') }}">Check my eligibility</a>
        <a href="{{ route('student-oel-360') }}" data-student-tab="student-oel-360" @if($active === 'student-oel-360') aria-current="page" @endif>OEL 360</a>
        @if (session()->has('admin_user'))
            <a href="{{ route('revert_to_admin') }}">Revert to Admin</a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="student-logout" type="submit">Log out</button>
        </form>
    </nav>
    <button type="button" class="student-backdrop" aria-label="Close menu" tabindex="-1" hidden></button>
    <div class="student-main">
        <header class="mbar">
            <button type="button" class="btn sm" data-student-menu aria-controls="student-sidebar" aria-expanded="false" aria-label="Student menu">☰</button>
            <b>OEL · Student</b>
        </header>
        <main id="student-view">
            <h1 data-student-title tabindex="-1">{{ $title }}</h1>
            <nav class="ptabs" aria-label="Student portal">
                @foreach ($tabs as $route => $label)
                    <a href="{{ route($route) }}" data-student-tab="{{ $route }}" @if($active === $route) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <p class="note n-bad" data-student-error role="alert" hidden>Couldn't open this page. <button type="button" class="btn sm" data-student-retry>Retry</button></p>
            @include('admin.student.portal-page')
        </main>
    </div>
</div>
</body>
</html>
@endif
