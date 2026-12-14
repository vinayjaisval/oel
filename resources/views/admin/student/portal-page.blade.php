<section data-student-page="{{ $active }}" data-student-page-title="{{ $title }}">
    @if (in_array($active, ['student-profile', 'student-edit'], true))
        <nav class="ptabs" aria-label="Profile">
            <a href="{{ route('student-profile') }}" data-student-tab="student-profile" @if($active === 'student-profile') aria-current="page" @endif>Overview</a>
            <a href="{{ route('student-edit') }}" data-student-tab="student-edit" @if($active === 'student-edit') aria-current="page" @endif>Edit profile</a>
        </nav>
    @endif
    <div @class(['student-content' => $active === 'student-edit'])>
        @yield('main-content')
    </div>
    <template data-student-assets>
        @yield('style')
        @yield('scripts')
    </template>
</section>
