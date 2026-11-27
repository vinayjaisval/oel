@extends('admin.include.app')

@section('style')
<link rel="stylesheet" href="{{ asset('assets/css/leads.css') }}">
@endsection

@section('main-content')
@php
    $statusMeta = [
        1 => ['New', 'new'],
        2 => ['Warm', 'warm'],
        3 => ['Hot', 'hot'],
        4 => ['Cold', ''],
        5 => ['Not useful', ''],
        6 => ['Future', ''],
        7 => ['Closed', 'ok'],
    ];
@endphp
<div class="oel-leads">
    <main>
        <div class="ph">
            <div><h1>Leads dashboard</h1><p>Tap any number to open those leads.</p></div>
            <div class="trow">
                <a class="btn" href="{{ route('leads-filter') }}">Open leads list</a>
                <a class="btn go" href="{{ route('admin.create_new_lead') }}">+ Add lead</a>
            </div>
        </div>

        <div class="kgroup">
            <h3>Today</h3>
            <div class="kgrid">
                <a class="kt" href="{{ route('leads-filter') }}"><span>Total</span><b>{{ number_format($stats['total']) }}</b><small>View list &rarr;</small></a>
                <a class="kt new" href="{{ route('leads-filter', ['lead_status' => 1]) }}"><span>New</span><b>{{ number_format($stats['by_status'][1] ?? 0) }}</b><small>View list &rarr;</small></a>
                <a class="kt warm" href="{{ route('leads-filter', ['uppcoming_leads' => 1]) }}"><span>Upcoming</span><b>{{ number_format($stats['upcoming']) }}</b><small>View list &rarr;</small></a>
                <a class="kt hot" href="{{ route('leads-filter', ['missed_leads' => 1]) }}"><span>Missed</span><b>{{ number_format($stats['missed']) }}</b><small>View list &rarr;</small></a>
                <a class="kt" href="{{ route('leads-filter', ['chip' => 'pending']) }}"><span>Pending</span><b>{{ number_format($stats['pending']) }}</b><small>View list &rarr;</small></a>
                <a class="kt hot" href="{{ route('leads-filter', ['link_status' => 'failed']) }}"><span>Payment links failed</span><b>{{ number_format($stats['links_failed']) }}</b><small>View list &rarr;</small></a>
            </div>
        </div>

        <div class="kgroup">
            <h3>Leads by status</h3>
            <div class="kgrid">
                @foreach($statusMeta as $id => [$label, $cls])
                    <a class="kt {{ $cls }}" href="{{ route('leads-filter', ['lead_status' => $id]) }}"><span>{{ $label }}</span><b>{{ number_format($stats['by_status'][$id] ?? 0) }}</b><small>View list &rarr;</small></a>
                @endforeach
            </div>
        </div>

        <div class="kgroup">
            <h3>Quality &amp; allocation</h3>
            <div class="kgrid">
                <a class="kt" href="{{ route('leads-filter', ['lead_quality' => 'Low']) }}"><span>Quality: Low</span><b>{{ number_format($stats['quality_low']) }}</b><small>View list &rarr;</small></a>
                <a class="kt warm" href="{{ route('leads-filter', ['lead_quality' => 'Medium']) }}"><span>Quality: Medium</span><b>{{ number_format($stats['quality_medium']) }}</b><small>View list &rarr;</small></a>
                <a class="kt ok" href="{{ route('leads-filter', ['lead_quality' => 'High']) }}"><span>Quality: High</span><b>{{ number_format($stats['quality_high']) }}</b><small>View list &rarr;</small></a>
                <a class="kt ok" href="{{ route('leads-filter', ['profile' => 'created']) }}"><span>Profile created</span><b>{{ number_format($stats['profile_created']) }}</b><small>View list &rarr;</small></a>
                <a class="kt" href="{{ route('leads-filter', ['assigned_status' => 'allocated']) }}"><span>Assigned</span><b>{{ number_format($stats['assigned']) }}</b><small>View list &rarr;</small></a>
                <a class="kt" href="{{ route('leads-filter', ['assigned_status' => 'notallocated']) }}"><span>Non-allocated</span><b>{{ number_format($stats['non_allocated']) }}</b><small>View list &rarr;</small></a>
            </div>
        </div>

        <section class="card sec">
            <h2>Upcoming calls <a class="btn sm" href="{{ route('leads-filter', ['uppcoming_leads' => 1]) }}">See all</a></h2>
            @forelse($stats['upcoming_calls'] as $lead)
                @php
                    $next = \Illuminate\Support\Carbon::parse($lead->next_calling_date);
                    $label = $next->isToday() ? 'Today' : ($next->isTomorrow() ? 'Tmrw' : $next->format('D'));
                @endphp
                <div class="callrow">
                    <div class="when"><b>{{ $label }}</b>{{ $next->format('j M') }}</div>
                    <div>
                        <span class="nm">{{ $lead->name }}</span>
                        <div class="sub">{{ $lead->phone_number }} &middot; {{ $lead->source }}</div>
                    </div>
                    <div class="acts">
                        <a class="btn sm hide-m" href="tel:{{ $lead->phone_number }}">Call</a>
                        <a class="btn sm go" href="{{ route('manage-lead', $lead->id) }}">Log call</a>
                    </div>
                </div>
            @empty
                <div class="empty">No calls due.</div>
            @endforelse
        </section>

        <p class="note">Updated {{ \Illuminate\Support\Carbon::parse($stats['cached_at'])->diffForHumans() }} (refreshes every 5 minutes).</p>
    </main>
</div>
@endsection
