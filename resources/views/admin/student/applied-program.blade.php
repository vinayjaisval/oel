@extends('admin.student.portal')

@section('main-content')
    <div class="apps">
        @forelse ($program_applied as $item)
            @php
                $program = $item->program;
                $university = $program?->university_name;
                $courseStatus = DB::table('tbl_three_sixtee_course_status')
                    ->where('user_id', $item->user_id)
                    ->where('course_id', $item->program_id)
                    ->value('course_remarks');
                $visaStatus = DB::table('tbl_three_sixtee')
                    ->where('user_id', $item->user_id)
                    ->where('cource_details', $item->program_id)
                    ->value('visa_application');
                $studentId = App\Models\Student::where('user_id', $item->user_id)->value('id');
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
                    </div>
                @endif
                <div class="kv"><span>Applied on</span><span>{{ $item->created_at }}</span></div>
                <div class="kv"><span>Visa status</span><span>{{ $visaStatus ?? 'N/A' }}</span></div>
                <div class="kv"><span>Payment</span><span>{{ !empty($item->payments->payment_status) ? 'Success' : 'Pending' }}</span></div>
                @if ($studentId)
                    <a class="btn" href="{{ route('apply-program-payment', [$studentId, $item->program_id, $item->intake_month, $item->intake_year]) }}">View application</a>
                @endif
                <a class="btn sm danger" href="{{ route('student.delete-program', [$item->id]) }}">Remove application</a>
            </article>
        @empty
            <div class="empty">No applied programs yet.</div>
        @endforelse
    </div>
@endsection
