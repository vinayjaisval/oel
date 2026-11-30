@extends('admin.include.app')

@section('style')
<link rel="stylesheet" href="{{ asset('assets/css/leads.css') }}">
@endsection

@section('main-content')
<div class="oel-leads"
     data-list-endpoint="{{ route('leads-filter', ['action' => 'data']) }}"
     data-assign-endpoint="{{ route('assign-leads') }}">
    <main>
        <p class="err" id="ll-error" hidden>Couldn't load the list. Try again.</p>
        <div id="ll-body">
            @include('admin.leads.partials.lead-list-table')
        </div>
    </main>
    <div class="toast" id="toast" role="status"></div>
</div>
@endsection

@section('scripts')
<script defer src="{{ asset('assets/js/leads-list.js') }}"></script>
@endsection
