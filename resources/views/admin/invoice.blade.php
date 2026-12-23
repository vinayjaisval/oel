@extends('admin.include.app')
@section('style')
<link rel="stylesheet" href="{{ asset('assets/css/oel-accounting.css') }}?v={{ filemtime(public_path('assets/css/oel-accounting.css')) }}">
<script defer src="{{ asset('assets/js/oel-accounting.js') }}?v={{ filemtime(public_path('assets/js/oel-accounting.js')) }}"></script>
@endsection
@section('main-content')
<div class="oel-ui finance" data-flash="{{ session('success') }}">
    @php($params = array_filter([$student->id, 'payment'=>request('payment')]))
    <x-oel.page-header title="Invoice" crumb="Finance">
        <x-slot:actions>
            <a class="btn" href="{{ route('student-review') }}">Back</a>
            @if($staff)
                <form method="post" action="{{ route('accounting.invoice.email',$params) }}">
                    @csrf
                    <button class="btn" type="submit">Email</button>
                </form>
            @endif
            <a data-pdf class="btn" href="{{ route('view-student-invoice',$params+['pdf'=>1]) }}">PDF</a>
            <button type="button" class="btn pri" data-print>Print</button>
        </x-slot:actions>
    </x-oel.page-header>
    <div class="inv-wrap">
        @include('admin.accounting.invoice-body',['pdfMode'=>false])
    </div>
</div>
@endsection
