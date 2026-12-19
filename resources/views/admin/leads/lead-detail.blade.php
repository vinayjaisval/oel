@extends('admin.leads.layout')

@section('main-content')
<div class="oel-leads" data-lead-id="{{ $lead->id }}"
     data-resend-url="{{ route('resend-payment-link') }}"
     data-mark-paid-url="{{ route('lead-mark-payment-paid') }}">
    <main>
        <div class="crumb">
            <a href="{{ route('leads-filter') }}">Lead list</a> / {{ trim($lead->name . ' ' . $lead->last_name) }}
        </div>
        <p class="err" id="ll-error" hidden>Couldn't load that tab. Try again.</p>
        <div id="lead-card-wrap">
            @include('admin.leads.partials.lead-card')
        </div>
    </main>
    <div class="toast" id="toast" role="status"></div>
</div>
@endsection

@section('scripts')
<script defer src="{{ asset('assets/js/lead-detail.js') }}?v={{ filemtime(public_path('assets/js/lead-detail.js')) }}"></script>
@endsection
