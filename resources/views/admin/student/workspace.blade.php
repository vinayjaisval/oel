@extends('admin.include.app')
@section('style')
<link rel="stylesheet" href="{{ asset('assets/css/oel360-workspace.css') }}?v={{ filemtime(public_path('assets/css/oel360-workspace.css')) }}">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="{{ asset('assets/css/oel-students.css') }}?v={{ filemtime(public_path('assets/css/oel-students.css')) }}">
@endsection
@section('main-content')

<div class="oel-stu" data-oel-page="{{ $selected ? 'student-show' : 'student-list' }}" data-case-endpoint="{{ route('workspace-case-fragment', ['id' => 'STUDENT']) }}" data-list-endpoint="{{ route('workspace-list-fragment') }}" data-save-endpoint="{{ route('store-lead-360') }}" data-courses-endpoint="{{ route('university.courses') }}" data-offer-courses-endpoint="{{ route('getCourses') }}" data-university-search-endpoint="{{ route('search-university') }}" data-visa-sub-document-endpoint="{{ route('fetch-visa-sub-document') }}" data-delete-visa-document-endpoint="{{ route('delete-visa-document-three') }}" data-save-payment-endpoint="{{ route('send-payment-link') }}" data-mark-paid-endpoint="{{ route('mark-payment-paid') }}" data-delete-payment-endpoint="{{ route('delete-payment-link') }}" data-asset-base="{{ asset('') }}">
    <div class="toast" data-toast role="status"></div>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
  <symbol id="i-chev" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
  <symbol id="i-left" viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6"/></symbol>
  <symbol id="i-back" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></symbol>
  <symbol id="i-phone" viewBox="0 0 24 24"><path d="M5 4h3l2 5-2.5 1.5a11 11 0 0 0 6 6L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></symbol>
  <symbol id="i-login" viewBox="0 0 24 24"><path d="M10 4H6a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4M14 16l4-4-4-4M18 12H9"/></symbol>
  <symbol id="i-link" viewBox="0 0 24 24"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></symbol>
  <symbol id="i-down" viewBox="0 0 24 24"><path d="M12 4v12M7 11l5 5 5-5M4 20h16"/></symbol>
  <symbol id="i-file" viewBox="0 0 24 24"><path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5"/></symbol>
  <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
</svg>
    @if ($selected)
        <div class="top">
            <a class="back" href="{{ $backUrl }}">&larr; Students</a>
            <div class="sp"></div>
            @if ($navigation)
                <div class="nav2">
                    <span>{{ $navigation->position_number }} of {{ number_format($navigation->total) }}</span>
                    @foreach (['previous_id' => 'Previous', 'next_id' => 'Next'] as $key => $label)
                        @if ($navigation->$key)
                            <a class="btn sm" aria-label="{{ $label }} student" href="{{ route('student-list', ['student' => $navigation->$key, 'tab' => $tab, 'back' => $backUrl]) }}">{{ $loop->first ? '‹' : '›' }}</a>
                        @else
                            <button class="btn sm" aria-label="{{ $label }} student" disabled>{{ $loop->first ? '‹' : '›' }}</button>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
        <section data-case-panel aria-label="Student profile" aria-live="polite">
            @include('admin.student.workspace-case')
        </section>
    @else
        <div class="ph"><div><h1>Students</h1><p>Click a student to open their full workspace.</p></div></div>
        <nav class="chips" aria-label="Student stage">
            @foreach (\App\Support\StudentWorkspace::STAGES as $key => $label)
                <button class="chip" data-view="{{ $key }}" aria-pressed="{{ $view === $key ? 'true' : 'false' }}">{{ $label }}<b>{{ number_format($counts[$key] ?? 0) }}</b></button>
            @endforeach
        </nav>
        <section class="card lst">
            <form class="tbar" data-list-filters action="{{ route('student-list') }}" method="get">
                <label class="srch"><svg class="ic"><use href="#i-search"/></svg><input name="q" type="search" placeholder="Search name, email or phone" aria-label="Search name, email or phone" maxlength="255" value="{{ request('q') }}"></label>
                <select class="sel" name="pay" aria-label="Payment"><option value="">All payments</option>
                    @foreach (\App\Support\StudentWorkspace::PAYMENTS as $key => $label)
                        <option value="{{ $key }}" @selected(request('pay') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <select class="sel" name="cns" aria-label="Counsellor"><option value="">All counsellors</option>
                    @foreach ($owners as $person)
                        <option value="{{ $person->id }}" @selected(request('cns') == $person->id)>{{ $person->name }}</option>
                    @endforeach
                </select>
                <select class="sel" name="sort" aria-label="Sort"><option value="new">Recently updated</option><option value="name" @selected(request('sort') === 'name')>Name A&ndash;Z</option><option value="progress" @selected(request('sort') === 'progress')>Most progress</option></select>
                <button class="reset" data-clear-filters type="button">Reset</button>
            </form>
            <p class="note n-bad" data-list-error role="alert" hidden>Unable to load students. Try again.</p>
            <div data-results>{!! $tableHtml !!}</div>
        </section>
    @endif
</div>
@endsection
@section('scripts')
<script defer src="{{ asset('assets/js/oel360-workspace.js') }}?v={{ filemtime(public_path('assets/js/oel360-workspace.js')) }}"></script>
@endsection
