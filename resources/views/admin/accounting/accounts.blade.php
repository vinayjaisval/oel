@extends('admin.include.app')
@section('style')
<link rel="stylesheet" href="{{ asset('assets/css/oel-accounting.css') }}?v={{ filemtime(public_path('assets/css/oel-accounting.css')) }}">
<script defer src="{{ asset('assets/js/oel-accounting.js') }}?v={{ filemtime(public_path('assets/js/oel-accounting.js')) }}"></script>
@endsection
@section('main-content')
<div class="oel-ui finance">
    @include('admin.accounting.tabs')
</div>
@endsection
