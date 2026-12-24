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
    @section('style')
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
        <link rel="stylesheet" href="{{ asset('assets/css/student-profile.css') }}?v={{ filemtime(public_path('assets/css/student-profile.css')) }}">
    @endsection
    @section('main-content')
        <div class="oel-student" data-student-shell>
            <main id="student-view">
                <h1 data-student-title tabindex="-1">{{ $title }}</h1>
                <p class="note n-bad" data-student-error role="alert" hidden>Couldn't open this page. <button type="button" class="btn sm" data-student-retry>Retry</button></p>
                @include('admin.student.portal-page')
            </main>
        </div>
    @endsection
    @section('scripts')
        <script defer src="{{ asset('assets/js/student-portal.js') }}?v={{ filemtime(public_path('assets/js/student-portal.js')) }}"></script>
    @endsection
    @include('admin.include.app')
@endif
