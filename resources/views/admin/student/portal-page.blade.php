<section data-student-page="{{ $active }}" data-student-page-title="{{ $title }}">
    <nav class="ptabs" aria-label="Student pages">
        @foreach ($tabs as $route => $label)
            <a href="{{ route($route) }}" data-student-tab="{{ $route }}" @if($active === $route) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <div @class(['student-content' => $active === 'student-edit'])>
        @yield('student-content')
    </div>
    <template data-student-assets>
        @yield('student-scripts')
    </template>
</section>
