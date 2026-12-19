@extends('admin.student.portal')

@section('student-content')
    @if ($completion && $completion['percent'] < 100)
        <p class="note n-warn">Your profile is {{ $completion['percent'] }}% complete. Universities need a complete profile.
            <a href="{{ route('student-profile') }}" data-student-tab="student-profile">Finish your profile</a>.
        </p>
    @endif
    <div class="apps">
        @forelse ($program_applied as $item)
            @php
                $program = $item->program;
                $university = $program?->university_name;
                $courseStatus = $courseStatuses->get($item->program_id)?->course_remarks;
                $visaStatus = $visaStatuses->get($item->program_id)?->visa_application;
                $paid = strtolower((string) $item->payments?->payment_status) === 'success';
                $accepted = strtolower((string) $courseStatus) === 'accepted';
                $visaApproved = in_array(strtolower((string) $visaStatus), ['accepted', 'completed'], true);
                $milestones = [true, $paid, $accepted, filled($visaStatus), $visaApproved];
                $next = match (true) {
                    in_array('rejected', array_map(fn ($status) => strtolower((string) $status), [$courseStatus, $visaStatus]), true) => 'Contact your counsellor',
                    $visaApproved => 'See your OEL 360 journey',
                    !$paid => 'Review application payment',
                    !$accepted => 'Await application decision',
                    default => 'Await visa update',
                };
            @endphp
            <article class="card app-c">
                <div style="display:flex;justify-content:space-between;gap:8px;align-items:center">
                    <span class="pill p-info">{{ $courseStatus ?? 'N/A' }}</span>
                    <span style="font-size:12px;color:var(--muted)">{{ $item->app_id }}</span>
                </div>
                <div class="t">
                    @if ($program)
                        <a href="{{ route('course-details', [str_replace(' ', '-', $program->name) . '-' . $program->id]) }}">{{ $program->name }}</a>
                    @else
                        <span class="miss">Missing</span>
                    @endif
                </div>
                @if ($university)
                    <div style="font-size:14px">
                        <a href="{{ route('view-university', [str_replace(' ', '-', $university->university_name) . '-' . $university->id]) }}">{{ $university->university_name }}</a>
                        @if ($university->country?->name) · {{ $university->country->name }} @endif
                    </div>
                @endif
                <div class="track" aria-label="{{ count(array_filter($milestones)) }} of 5 milestones recorded">
                    @foreach ($milestones as $recorded)
                        <i @class(['on' => $recorded]) aria-hidden="true"></i>
                    @endforeach
                </div>
                <div class="kv"><span>Applied on</span><span>{{ $item->created_at }}</span></div>
                <div class="kv"><span>Visa status</span><span>{{ $visaStatus ?? 'N/A' }}</span></div>
                <div class="kv"><span>Payment</span><span>{{ $paid ? 'Paid' : 'Pending' }}</span></div>
                <div class="kv"><span>Next step</span><span>{{ $next }}</span></div>
                @if ($studentId)
                    <a class="btn" href="{{ route('apply-program-payment', [$studentId, $item->program_id, $item->intake_month, $item->intake_year]) }}">View application</a>
                @endif
                <a class="btn sm danger" href="{{ route('student.delete-program', [$item->id]) }}" onclick="return confirm('Remove this application?')">Remove application</a>
            </article>
        @empty
            <div class="empty">No applied programs yet.</div>
        @endforelse
    </div>
@endsection
