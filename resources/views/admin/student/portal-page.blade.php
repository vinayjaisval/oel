<section data-student-page="{{ $active }}">
    <div class="student-content">
        @yield('main-content')
    </div>
    <template data-student-assets>
        @yield('style')
        @yield('scripts')
    </template>
</section>
