@php
    $statusPillClass = [
        'New' => 's-New', 'Warm' => 's-Warm', 'Hot' => 's-Hot', 'Cold' => 's-Cold',
        'Not Useful' => 's-NotUseful', 'Future Lead' => 's-Future', 'Closed' => 's-Closed',
    ];
    $statusName = optional($lead->lead_status_data)->name;
    $pillClass = $statusPillClass[$statusName] ?? 's-New';

    $now = now();
    $nextCall = $lead->next_calling_date ? \Illuminate\Support\Carbon::parse($lead->next_calling_date) : null;
    $isClosedOrNotUseful = in_array($lead->lead_status, [5, 7]);
    $isMissed = $nextCall && $nextCall->isPast() && !$isClosedOrNotUseful;
    $notAssigned = empty($lead->assigned_to);
    $profileCreated = !empty($lead->student_user_id);
    $linkFailed = $paymentsLedger->whereIn('link_status', ['failed', 'bounced'])->isNotEmpty();

    $initials = trim(mb_strtoupper(mb_substr($lead->name ?? '?', 0, 1) . mb_substr($lead->last_name ?? '', 0, 1)));

    $tabs = [
        ['followup', 'Follow-up', route('manage-lead', $lead->id)],
        ['payments', 'Payments' . ($paymentsLedger->count() ? ' · ' . $paymentsLedger->count() : ''), route('manage-lead', $lead->id) . '?tab=payments'],
        ['details', 'Details', route('view-lead', $lead->id)],
        ['quality', 'Lead quality', route('manage-lead', $lead->id) . '?tab=quality'],
        ['edit', 'Edit', route('edit-lead', $lead->id)],
    ];

    $waMessage = rawurlencode('Hi ' . $lead->name . ', this is ' . (auth()->user()->name ?? 'OEL') . ' from OEL.');
    $waPhone = preg_replace('/\D/', '', $lead->phone_number ?? '');
@endphp

<div class="card" id="lead-card">
    <div class="lh">
        <span class="av">{{ $initials ?: '?' }}</span>
        <div>
            <h2>{{ trim($lead->name . ' ' . $lead->last_name) }}</h2>
            <div class="sub">{{ $lead->email }} &middot; {{ $lead->phone_number }}</div>
            <div style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap">
                <span class="pill {{ $pillClass }}">{{ $statusName ?? '—' }}</span>
                @if($isMissed)<span class="pill s-Hot">Missed call</span>@endif
                @if($notAssigned)<span class="pill s-Future">Not assigned</span>@endif
                @if($profileCreated)<span class="pill s-Closed">Profile created</span>@endif
                @if($linkFailed)<span class="pill s-Hot">Payment link failed</span>@endif
            </div>
        </div>
        <div class="acts">
            <a class="btn" href="tel:{{ $lead->phone_number }}">Call</a>
            @if($waPhone)
                <a class="btn" target="_blank" rel="noopener" href="https://wa.me/{{ $waPhone }}?text={{ $waMessage }}">WhatsApp</a>
            @endif
            @if($profileCreated)
                <a class="btn navy" href="{{ route('student-list', ['student' => $lead->student_user_id]) }}">Open profile</a>
            @else
                <button type="button" class="btn navy" id="ld-mkprofile" data-url="{{ route('create-student-profile', $lead->id) }}">Create profile</button>
            @endif
        </div>
    </div>
    <div class="facts">
        <div class="fact"><span>Next call</span><b>{{ $nextCall ? $nextCall->format('j M, g:i A') : '—' }}</b></div>
        <div class="fact"><span>Source</span><b>{{ $lead->source ?? '—' }}</b></div>
        <div class="fact"><span>Country</span><b>{{ optional($lead->country)->name ?? '—' }}</b></div>
        <div class="fact"><span>Intake</span><b>{{ $lead->intake ? $lead->intake . ' ' . $lead->intake_year : '—' }}</b></div>
        <div class="fact"><span>Franchise</span><b>{{ $franchiseName ?? '—' }}</b></div>
        <div class="fact"><span>Agent</span><b>{{ optional($lead->added_by_user)->name ?? '—' }}</b></div>
        <div class="fact"><span>Sub agent</span><b>{{ ($lead->assigned_to && $lead->assigned_to != $lead->added_by_agent_id) ? (optional($lead->assigned_to_user)->name ?? '—') : '—' }}</b></div>
        <div class="fact"><span>Paid / due</span><b>&#8377;{{ number_format($paymentTotals['received']) }} / &#8377;{{ number_format($paymentTotals['due']) }}</b></div>
    </div>
    <div class="tabs" role="tablist">
        @foreach($tabs as [$key, $label, $url])
            <button type="button" role="tab" aria-controls="lead-tab-body" data-tab-url="{{ $url }}" data-tab-key="{{ $key }}" aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
    </div>
    <div class="tb" role="tabpanel" id="lead-tab-body">
        @include('admin.leads.partials.lead-tab-' . $activeTab)
    </div>
</div>
