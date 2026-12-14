@extends('admin.student.portal')

@section('main-content')
    @php
        $name = trim(implode(' ', array_filter([$about_student->first_name, $about_student->middle_name, $about_student->last_name])));
        $initials = mb_strtoupper(mb_substr($about_student->first_name ?? '', 0, 1) . mb_substr($about_student->last_name ?? '', 0, 1));
    @endphp
    <div class="card ph">
        <span class="av">{{ $initials }}</span>
        <div>
            <h2>{{ $name ?: auth()->user()->name }}</h2>
            <div class="sub">Student ID {{ $about_student->id }} · {{ $about_student->email }}</div>
        </div>
        @include('admin.student.profile-meter', ['percent' => $completion['percent']])
    </div>
    @php
        $incomplete = array_keys(array_filter($completion['steps'], fn ($complete) => !$complete));
        $stepLinks = ['Personal' => 1, 'Education' => 2, 'Work experience' => 6, 'Test scores' => 3, 'Background' => 5, 'Documents' => 4];
    @endphp
    @if ($incomplete)
        <div class="note n-warn">
            {{ implode(', ', $incomplete) }} still need attention.
            <a href="{{ route('student-edit', ['step' => $stepLinks[$incomplete[0]]]) }}" data-student-tab="student-edit">Continue →</a>
        </div>
    @else
        <div class="note n-ok">Your profile is complete.</div>
    @endif
    <div class="ov">
        <section class="card sec">
            <div class="hd">
                <b>Personal</b>
                @include('admin.student.profile-status', ['complete' => $completion['steps']['Personal']])
                <a class="btn sm" href="{{ route('student-edit', ['step' => 1]) }}" data-student-tab="student-edit">Edit</a>
            </div>
            <div class="kv2"><span>ID</span><span>@if (filled($about_student->id ?? null)){{ $about_student->id }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Name</span><span>
                    {{$about_student->first_name ?? null }} {{$about_student->middle_name ?? null }}  {{$about_student->last_name ?? null }}
                </span></div>
            <div class="kv2"><span>Email</span><span>@if (filled($about_student->email ?? null)){{ $about_student->email }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Phone Number</span><span>@if (filled($about_student->phone_number ?? null)){{ $about_student->phone_number }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Gender</span><span>@if (filled($about_student->gender ?? null)){{ $about_student->gender }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Marital status</span><span>@if (filled($about_student->maritial_status ?? null)){{ $about_student->maritial_status }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Passport No</span><span>@if (filled($about_student->passport_number ?? null)){{ $about_student->passport_number }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Passport documents</span><span>
                    @if (!empty($about_student->passport_document))
                    @if (basename($about_student->passport_document) != "")
                    @php
                    $fileExtension = pathinfo($about_student->passport_document, PATHINFO_EXTENSION);
                    @endphp

                    @if (in_array(strtolower($fileExtension), ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'svg']))
                    <!-- Show image -->
                    <img src="{{ asset($about_student->passport_document) }}">
                    @elseif (strtolower($fileExtension) == 'pdf')
                    <!-- Show PDF -->
                    <a href="{{ asset($about_student->passport_document) }}" target="_blank">View PDF</a>
                    @else
                    <!-- If the file type is neither image nor PDF -->
                    <p>Unsupported file type</p>
                    @endif
                    @else
                    <p>No Document Found</p>
                    @endif
                    @else
                    <p>No Document Found</p>
                    @endif
                </span></div>
            <div class="kv2"><span>DOB</span><span>@if (filled($about_student->dob ?? null)){{ $about_student->dob }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>First Language</span><span>@if (filled($about_student->first_language ?? null)){{ $about_student->first_language }}@else<span class="miss">Missing</span>@endif</span></div>
        </section>
        <section class="card sec">
            <div class="hd">
                <b>Address</b>
                @include('admin.student.profile-status', ['complete' => $completion['steps']['Personal']])
                <a class="btn sm" href="{{ route('student-edit', ['step' => 1]) }}" data-student-tab="student-edit">Edit</a>
            </div>
            <div class="kv2"><span>Country</span><span>@if (filled($about_student->country->name ?? null)){{ $about_student->country->name }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Province</span><span>@if (filled($about_student->province->name ?? null)){{ $about_student->province->name }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>City</span><span>@if (filled($about_student->city ?? null)){{ $about_student->city }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Address</span><span>@if (filled($about_student->address ?? null)){{ $about_student->address }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Zip</span><span>@if (filled($about_student->zip ?? null)){{ $about_student->zip }}@else<span class="miss">Missing</span>@endif</span></div>
        </section>
        <section class="card sec">
            <div class="hd">
                <b>Education</b>
                @include('admin.student.profile-status', ['complete' => $completion['steps']['Education']])
                <a class="btn sm" href="{{ route('student-edit', ['step' => 2]) }}" data-student-tab="student-edit">Edit</a>
            </div>
            <div class="kv2"><span>Country</span><span>@if (filled($education_history->country->name ?? null)){{ $education_history->country->name }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Education Level</span><span>@if (filled($education_history->educationLevel->name ?? null)){{ $education_history->educationLevel->name }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Grading Scheme</span><span>@if (filled($education_history->gradingScheme->name ?? null)){{ $education_history->gradingScheme->name }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Grading Average</span><span>@if (filled($education_history->grading_average ?? null)){{ $education_history->grading_average }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Graduated from most recent school</span><span>@if (filled($education_history->graduated_recently ?? null)){{ $education_history->graduated_recently }}@else<span class="miss">Missing</span>@endif</span></div>
            @foreach ($attended_school as $item)
            <h3>{{ $item->document->name ?? $item->educationLevel->name ?? "Other school" }}</h3>
            <div class="kv2"><span>Institution Name</span><span>@if (filled($item->name ?? null)){{ $item->name }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Primary Language of Instruction</span><span>@if (filled($item->primary_language ?? null)){{ $item->primary_language }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Attended Institution From</span><span>@if (filled($item->attended_from ?? null)){{ $item->attended_from }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Attended Institution To</span><span>@if (filled($item->attended_to ?? null)){{ $item->attended_to }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Degree Awarded</span><span>@if (filled($item->degree_awarded ?? null)){{ $item->degree_awarded }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Degree Awarded On</span><span>@if (filled($item->degree_awarded_on ?? null)){{ $item->degree_awarded_on }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Country</span><span>@if (filled($item->country->name ?? null)){{ $item->country->name }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Province</span><span>@if (filled($item->province->name ?? null)){{ $item->province->name }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>City/Town</span><span>@if (filled($item->city ?? null)){{ $item->city }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Postal/Zip Code</span><span>@if (filled($item->postal_zip ?? null)){{ $item->postal_zip }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Address</span><span>@if (filled($item->address ?? null)){{ $item->address }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Grading Scheme</span><span>@if (filled($item->grading_scheme_id ?? null)){{ $item->grading_scheme_id }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Max Score</span><span>@if (filled($item->max_score ?? null)){{ $item->max_score }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Grading score</span><span>@if (filled($item->grading_average ?? null)){{ $item->grading_average }}@else<span class="miss">Missing</span>@endif</span></div>
            @endforeach
        </section>
        <section class="card sec">
            <div class="hd">
                <b>Work experience</b>
                @include('admin.student.profile-status', ['complete' => $completion['steps']['Work experience']])
                <a class="btn sm" href="{{ route('student-edit', ['step' => 6]) }}" data-student-tab="student-edit">Edit</a>
            </div>
            @if ($about_student->work_experience)
                <div class="kv2"><span>Organisation</span><span>{{ $about_student->organization_name }}</span></div>
                <div class="kv2"><span>Position</span><span>{{ $about_student->position }}</span></div>
                <div class="kv2"><span>From</span><span>{{ $about_student->working_from }}</span></div>
                <div class="kv2"><span>To</span><span>{{ $about_student->working_upto }}</span></div>
            @else
                <div class="kv2"><span>Experience</span><span>None</span></div>
            @endif
        </section>
        <section class="card sec">
            <div class="hd">
                <b>Test scores</b>
                @include('admin.student.profile-status', ['complete' => $completion['steps']['Test scores']])
                <a class="btn sm" href="{{ route('student-edit', ['step' => 3]) }}" data-student-tab="student-edit">Edit</a>
            </div>
            @forelse ($test_score as $item)
            <h3>{{ $item->type ?? "Test" }}</h3>
            <div class="kv2"><span>Date of Exam</span><span>@if (filled($item->exam_date ?? null)){{ $item->exam_date }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Listening</span><span>@if (filled($item->listening_score ?? null)){{ $item->listening_score }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Writing</span><span>@if (filled($item->writing_score ?? null)){{ $item->writing_score }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Reading</span><span>@if (filled($item->reading_score ?? null)){{ $item->reading_score }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Speaking</span><span>@if (filled($item->speaking_score ?? null)){{ $item->speaking_score }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Exam Document</span><span>
                    @if ($item->exam_document)
                    <a href="{{ asset($item->exam_document) }}" target="_blank">
                    <iframe src="{{ asset($item->exam_document) }}" frameborder="0"></iframe>
                    </a>
                    @else
                    No Document Found
                    @endif
                </span></div>
            @empty
                @if ($additional_qualification->isEmpty())<div class="empty">No test scores yet.</div>@endif
            @endforelse
            @foreach ($additional_qualification as $item)
            <h3>{{ $item->type }}</h3>
            <div class="kv2"><span>Date of Exam</span><span>@if (filled($item->date_of_exam ?? null)){{ $item->date_of_exam }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Verbal</span><span>
                    Score: {{$item->verbal_score }}<br>Rank: {{$item->verbal_rank}}
                </span></div>
            <div class="kv2"><span>Quantitative</span><span>
                    Score: {{$item->quantitative_score}}<br>Rank: {{$item->quantitative_rank}}
                </span></div>
            <div class="kv2"><span>Writing</span><span>
                    Score: {{$item->writing_score}}<br>Rank: {{$item->writing_score}}
                </span></div>
            <div class="kv2"><span>Total</span><span>
                    Score: {{$item->total_score}}<br>Rank: {{$item->total_rank}}
                </span></div>
            <div class="kv2"><span>Exam Document</span><span>
                    @if ($item->exam_document)
                    <a href="{{ asset($item->exam_document) }}" target="_blank">
                    <img src="{{ asset($item->exam_document) }}" alt="Exam Document" width="100" height="100">
                    </a>
                    @else
                    No Document Found
                    @endif
                </span></div>
            @endforeach
        </section>
        <section class="card sec">
            <div class="hd">
                <b>Background</b>
                @include('admin.student.profile-status', ['complete' => $completion['steps']['Background']])
                <a class="btn sm" href="{{ route('student-edit', ['step' => 5]) }}" data-student-tab="student-edit">Edit</a>
            </div>
            <div class="kv2"><span>Refused a visa from Canada, the USA, the United Kingdom, New Zealand or Australia</span><span>@if (filled($about_student->ever_refused_visa ?? null)){{ $about_student->ever_refused_visa }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Visa Documents</span><span>
                    @if (!empty($about_student->visa_documents))
                    @if (basename($about_student->visa_documents) != "")
                    <img src="{{ asset($about_student->visa_documents) }}">
                    @endif
                    @else
                    No Document Found
                    @endif
                </span></div>
            <div class="kv2"><span>Visa Details</span><span>@if (filled($about_student->visa_details ?? null)){{ $about_student->visa_details }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Do you have a valid Study Permit / Visa?</span><span>@if (filled($about_student->has_visa ?? null)){{ $about_student->has_visa }}@else<span class="miss">Missing</span>@endif</span></div>
            <div class="kv2"><span>Visa Documents</span><span>
                    @if (!empty($about_student->study_permit_documents))
                    @if (basename($about_student->study_permit_documents) != "")
                    <img src="{{ asset($about_student->study_permit_documents) }}">
                    @endif
                    @else
                    No Document Found
                    @endif
                </span></div>
            <div class="kv2"><span>Visa Details</span><span>@if (filled($about_student->study_permit ?? null)){{ $about_student->study_permit }}@else<span class="miss">Missing</span>@endif</span></div>
        </section>
        <section class="card sec">
            <div class="hd">
                <b>Documents</b>
                @include('admin.student.profile-status', ['complete' => $completion['steps']['Documents']])
                <a class="btn sm" href="{{ route('student-edit', ['step' => 4]) }}" data-student-tab="student-edit">Edit</a>
            </div>
            <div class="kv2"><span>Uploaded</span><span>{{ $student_document->count() }} files</span></div>
            @foreach ($completion['requiredDocuments'] as $label => $uploaded)
                <div class="kv2"><span>{{ $label }}</span><span>@if ($uploaded) Uploaded @else <span class="miss">Missing</span> @endif</span></div>
            @endforeach
            @foreach ($student_document as $item)
                <a href="{{ route('student-view-document', $item->id) }}" target="_blank" rel="noopener">
                    {{ $item->doc_label ?? ($item->image_name ?? 'View document') }}
                </a>
            @endforeach
        </section>
    </div>
@endsection
