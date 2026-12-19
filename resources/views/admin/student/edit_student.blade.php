@extends('admin.student.portal')
@section('student-content')
    <div class="toast" role="status" data-profile-toast></div>
    <div class="profile-editor">
                @if (session('message'))
                    <div class="alert alert-success" role="alert">
                        <h4 class="text-center">{{ session('message') }}</h4>
                    </div>
                @endif

                        <div class="card">
                            @php
                                $studentName = trim(($about_student->first_name ?? '') . ' ' . ($about_student->last_name ?? ''));
                                $initials = mb_strtoupper(mb_substr($about_student->first_name ?? '', 0, 1) . mb_substr($about_student->last_name ?? '', 0, 1));
                                $profileSteps = [1 => 'Personal', 2 => 'Education', 3 => 'Work experience', 4 => 'Test scores', 5 => 'Background', 6 => 'Documents'];
                            @endphp
                            <div class="ph">
                                <span class="av">{{ $initials }}</span>
                                <div>
                                    <h2>{{ $studentName ?: auth()->user()->name }}</h2>
                                    <div class="sub">{{ $about_student->email ?? auth()->user()->email }} @if(filled($about_student->city ?? null)) · {{ $about_student->city }}@endif</div>
                                </div>
                                @include('admin.student.profile-meter', ['percent' => $completion['percent']])
                            </div>
                            <ol class="steps" id="myTab" role="tablist" aria-label="Profile sections">
                                @foreach ($profileSteps as $step => $label)
                                    <li role="presentation">
                                        <button type="button" @class(['active' => $step === 1, 'done' => $completion['steps'][$label], 'miss' => !$completion['steps'][$label], 'education_data' => $step === 2]) id="step{{ $step }}-tab"
                                            data-bs-toggle="tab" data-bs-target="#step{{ $step }}" role="tab"
                                            aria-controls="step{{ $step }}" aria-selected="{{ $step === 1 ? 'true' : 'false' }}">
                                            <span class="n" aria-hidden="true">{{ $step !== 1 && $completion['steps'][$label] ? '✓' : $loop->iteration }}</span>{{ [1 => 'General', 3 => 'Work'][$step] ?? $label }}
                                        </button>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                        <div class="tab-content" id="myTabContent">
                            @if (session('success'))
                                <div class="alert alert-success">
                                    {{ session('success') }}
                                </div>
                            @endif
                            <div class="tab-pane fade show active" role="tabpanel" id="step1"
                                aria-labelledby="step1-tab">
                                <div class="fh">
                                    <h2>1. General</h2>
                                    @include('admin.student.profile-status', ['complete' => $completion['steps']['Personal']])
                                </div>
                                <form>
                                    <div class="note n-bad mb-3" data-step-errors role="alert" hidden></div>
                                    <div class="g personal-fields">
                                        <div>
                                            <div class="fld">
                                                <label for="personal-first_name" class="req">First Name</label>
                                                <input
                                                    value="{{ $about_student->first_name ?? old('first_name') }}"
                                                    id="personal-first_name" name="first_name" required type="text" class="inp"
                                                    placeholder="Name" autocomplete="first_name">
                                                <span class="err text-danger first_name"></span>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="fld">
                                                <label for="personal-middle_name">Middle Name</label>
                                                <input type="hidden" name="tab1" value="tab1">
                                                <input  id="personal-middle_name" name="middle_name" type="text"
                                                    class="inp"
                                                    value="{{ $about_student->middle_name ?? old('middle_name') }}"
                                                    placeholder="Middle Name" autocomplete="middle_name">
                                                <span class="err text-danger middle_name"></span>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="fld">
                                                <label for="personal-last_name" class="req">Last Name</label>
                                                <input  id="personal-last_name" name="last_name" required type="text"
                                                    class="inp"
                                                    value="{{ $about_student->last_name ?? old('last_name') }}"
                                                    placeholder="Last Name" autocomplete="last_name">
                                                <span class="err text-danger last_name"></span>
                                            </div>
                                        </div>

                                        <div>
                                            <div class="fld">
                                                <label for="personal-email" class="req">Email</label>
                                                <input  id="personal-email" name="email" required type="email"
                                                    class="inp"
                                                    value="{{ $about_student->email ?? old('email') }}"
                                                    placeholder="Email" autocomplete="Email">
                                                <span class="err text-danger email-error"></span>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="fld">
                                                <label for="personal-gender" class="req">Gender</label>
                                                <select class="inp" id="personal-gender" name="gender" required >
                                                    <option value="">-- Select Gender --</option>
                                                    <option value="Male"
                                                        {{ ($about_student->gender ?? old('gender')) == 'Male' ? 'selected' : '' }}>
                                                        Male</option>
                                                    <option value="Female"
                                                        {{ ($about_student->gender ?? old('gender')) == 'Female' ? 'selected' : '' }}>
                                                        Female</option>
                                                    <option value="Other"
                                                    {{ ($about_student->gender ?? old('gender')) == 'Other' ? 'selected' : '' }}>
                                                    Other</option>
                                                </select>
                                                <span class="err text-danger gender"></span>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="fld">
                                                <label for="personal-maritial_status">Marital status</label>
                                                <select class="inp" id="personal-maritial_status" name="maritial_status" >
                                                    <option value="">-- Maritial Status --</option>
                                                    <option value="Single"
                                                        {{ ($about_student->maritial_status ?? old('maritial_status')) == 'Single' ? 'selected' : '' }}>
                                                        Single</option>
                                                    <option value="Married"
                                                        {{ ($about_student->maritial_status ?? old('maritial_status')) == 'Married' ? 'selected' : '' }}>
                                                        Married</option>
                                                    <option value="Widowed"
                                                        {{ ($about_student->maritial_status ?? old('maritial_status')) == 'Widowed' ? 'selected' : '' }}>
                                                        Widowed</option>
                                                    <option value="Divorced"
                                                        {{ ($about_student->maritial_status ?? old('maritial_status')) == 'Divorced' ? 'selected' : '' }}>
                                                        Divorced</option>
                                                </select>
                                                <span class="err text-danger maritial_status"></span>
                                            </div>
                                        </div>

                                        <div class="col-4 mt-3">
                                            <div class="fld">
                                                <label for="personal-dob" class="req">Date of Birth</label>
                                                <input id="personal-dob" name="dob" required type="date" class="inp"
                                                    value="{{ $about_student->dob ?? old('dob') }}" max="{{ now()->subYears(15)->toDateString() }}" >
                                                <span class="err text-danger dob"></span>
                                            </div>
                                        </div>
                                        <div class="col-4 mt-3">
                                            <div class="fld">
                                                <label for="personal-first_language">First
                                                    Language</label>
                                                <input id="personal-first_language" name="first_language" type="text"
                                                    value="{{ $about_student->first_language ?? old('first_language') }}"
                                                    class="inp" >
                                                <span class="err text-danger first_language "></span>
                                            </div>
                                        </div>
                                    </div>
                                    <h3 class="mt-3">Passport</h3>
                                    <div class="g mt-3 passport-grid">
                                        <div class="col-4 mt-3">
                                            <div class="fld">
                                                <fieldset>
                                                    <legend class="lb">Do you have a passport?</legend>
                                                    <div class="seg">
                                                        @foreach (['I have' => 'I have', 'I have applied' => 'Applied', 'I do not have' => 'Not yet'] as $value => $label)
                                                            <label>
                                                                <input type="radio" name="passport_status" value="{{ $value }}" @checked(($about_student->passport_status ?? old('passport_status')) === $value)>
                                                                {{ $label }}
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </fieldset>
                                                <span class="err text-danger passport_status"></span>
                                            </div>
                                        </div>
                                        <div class="col-4 mt-3" style="display: none" id="passport_number">
                                            <div class="fld">
                                                <label for="personal-passport_number">Passport
                                                    Number</label>
                                                <input  id="personal-passport_number" name="passport_number"
                                                    value="{{ $about_student->passport_number ?? old('passport_number') }}"
                                                    type="text" class="inp" placeholder="Passport number"
                                                    autocomplete="passport-number" pattern="[A-Za-z0-9]{6,9}" title="Only letters and numbers are allowed">
                                                <span class="err text-danger passport_number"></span>
                                            </div>
                                        </div>

                                        <div class="col-4 mt-3" style="display: none" id="passport_expiry">
                                            <div class="fld">
                                                <label for="personal-passport_expiry">Expiry date</label>
                                                <input  id="personal-passport_expiry" name="passport_expiry"
                                                    value="{{ $about_student->passport_expiry ?? old('passport_expiry') }}"
                                                    type="date" class="inp" placeholder="Passport Expiry Date"
                                                    autocomplete="off" min="{{ now()->toDateString() }}">
                                                <div class="hint">Should be valid for 6+ months after your course starts.</div>
                                                <span class="text-danger">{{ $errors->first('passport_expiry') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                        <div id="passport_document" class="note n-info">Upload the passport copy in the <b>Documents</b> step &mdash; it&rsquo;s only needed once.</div>

                                    <div class="mb-4 mt-3">
                                        <h3>Address</h3>
                                    </div>
                                    <div class="g">
                                        <div>
                                            <div class="fld">
                                                <label for="personal-country_id">Country</label>
                                                <select class="inp country" id="personal-country_id" name="country_id" required >
                                                    <option value="">-- Select Country --</option>
                                                    @foreach ($countries as $item)
                                                        <option value="{{ $item->id }}"
                                                            {{ ($about_student->country_id ?? old('country_id')) == $item->id ? 'selected' : '' }}>
                                                            {{ $item->name }}</option>
                                                    @endforeach
                                                </select>
                                                <span class="err text-danger country_id "></span>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="fld">
                                                <label for="personal-province_id">State or province</label>
                                                <select id="personal-province_id" name="province_id"
                                                    class="inp province_id" @required($states->isNotEmpty())>
                                                    <option value="">Select state or province</option>
                                                    @foreach ($states as $id => $state)
                                                        <option value="{{ $id }}" @selected($about_student->province_id == $id)>{{ $state }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <span class="err text-danger province_id_error"></span>
                                        </div>
                                        <div>
                                            <div class="fld">
                                                <label for="personal-city">City</label>
                                                <input id="personal-city" name="city" required type="text"
                                                    value="{{ $about_student->city ?? old('city') }}"
                                                    class="inp" >
                                                <span class="err text-danger city"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="g mt-3">
                                        <div>
                                            <div class="fld">
                                                <label for="personal-address">Address</label>
                                                <input id="personal-address" name="address" type="text"
                                                    value="{{ $about_student->address ?? old('address') }}"
                                                    class="inp" >
                                                <span class="err text-danger address"></span>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="fld">
                                                <label for="personal-zip">Pincode</label>
                                                <input id="personal-zip" name="zip" type="text" class="inp"
                                                    value="{{ $about_student->zip ?? old('zip') }}" >
                                                <span class="err text-danger zip"></span>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                                <div class="fnav">
                                    <button class="btn" type="button" disabled>← Back</button>
                                    <div class="r">
                                    <button class="btn next" type="button" data-save-only>Save<span
                                            class="spinner-grow spinner-grow-sm d-none" role="status" aria-hidden="true"></span></button>
                                    <button class="btn go next" type="button">Save &amp; continue →<span
                                            class="spinner-grow spinner-grow-sm d-none " role="status"
                                            aria-hidden="true"></span>
                                    </button>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane fade" role="tabpanel" id="step2" aria-labelledby="step2-tab">
                                @include('admin.student.education-step')
                            </div>
                            <div class="tab-pane fade " role="tabpanel" id="step3" aria-labelledby="step3-tab">
                                <div class="fh">
                                    <h2>3. Work</h2>
                                    @include('admin.student.profile-status', ['complete' => $completion['steps']['Work experience']])
                                </div>
                                <form>
                                    <div class="note n-bad" data-step-errors role="alert" hidden></div>
                                    <fieldset class="fld mb-3"><legend class="lb">Do you have work experience?</legend><div class="seg">

                                        <label>
                                                <input type="radio" name="work_experience" required id="work_experience_1" value="1"  @if ((string) ($about_student->work_experience ?? '') === '1') checked @endif>
                                            Yes
                                        </label>
                                        <label>
                                                <input type="radio" name="work_experience" required id="work_experience_0" value="0" @if ((string) ($about_student->work_experience ?? '') === '0') checked @endif >
                                            No
                                        </label>
                                    </div></fieldset>

                                    <input type="hidden" name="tab3" value="tab3">
                                    <input type="hidden" name="mode_of_selary" value="{{ $about_student->mode_of_selary ?? '' }}">
                                    <input type="hidden" name="job_profile" value="{{ $about_student->job_profile ?? '' }}">
                                    <div class="experience_details" style="display:none">
                                        <div class="fh"><h3>Jobs</h3><button type="button" class="btn sm navy" data-job-open>+ Add job</button></div>
                                        <div class="item" data-job-summary hidden>
                                            <div><div class="t"></div><div class="m"></div></div>
                                            <button type="button" class="btn sm" data-job-open>Edit</button>
                                        </div>
                                        <div class="panel" data-job-panel hidden>
                                            <div class="ttl"><b>Add job</b><button type="button" class="btn sm" data-job-cancel>Cancel</button></div>
                                            <div class="g">
                                                @foreach (['organization_name'=>'Organisation', 'position'=>'Position', 'working_from'=>'From', 'working_upto'=>'To'] as $field=>$label)
                                                    <div class="fld">
                                                        <label for="profile-{{ $field }}" @class(['req'=>$field !== 'working_upto'])>{{ $label }}</label>
                                                        <input id="profile-{{ $field }}" class="inp" name="{{ $field }}" type="{{ str_starts_with($field,'working_') ? 'date' : 'text' }}" value="{{ $about_student->$field ?? '' }}">
                                                        <span class="err text-danger {{ $field }}"></span>
                                                    </div>
                                                @endforeach
                                            </div>
                                            <input type="hidden" name="working_status" value="{{ $about_student->working_status ?? 2 }}">
                                            <label class="chk"><input type="checkbox" data-current-job @checked(($about_student->working_status ?? 2)==1)> I work here now</label>
                                            <div class="fnav"><button type="button" class="btn navy next" data-save-only>Save job<span class="spinner-grow spinner-grow-sm d-none" aria-hidden="true"></span></button></div>
                                        </div>
                                        <div class="note n-info">Upload experience letters in the <b>Documents</b> step.</div>
                                    </div>
                                </form>
                                <div class="fnav">
                                    <button type="button" class="btn previous">← Back</button>
                                    <div class="r"><button type="button" class="btn go next">Save &amp; continue →<span class="spinner-grow spinner-grow-sm d-none" aria-hidden="true"></span></button></div>
                                </div>
                            </div>
                            <div class="tab-pane fade" role="tabpanel" id="step4" aria-labelledby="step4-tab">
                                <div class="fh">
                                    <h2>4. Test scores</h2>
                                    @include('admin.student.profile-status', ['complete' => $completion['steps']['Test scores']])
                                </div>
                                <div class="fh">
                                    <h3>English &amp; other exams</h3>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn sm navy" data-bs-target="#testscrores">+ Add test score</button>
                                    </div>
                                </div>
                                <div class="items test-score" aria-live="polite"></div>
                                <div class="note n-bad" data-test-load-error hidden role="alert">
                                    Couldn’t load test scores. <button type="button" class="btn sm" data-retry-tests>Retry</button>
                                </div>
                                <div class="fnav">
                                    <button type="button" class="btn previous">← Back</button>
                                    <div class="r"><button type="button" class="btn go skipform">Save &amp; continue →<span class="spinner-grow spinner-grow-sm d-none" aria-hidden="true"></span></button></div>
                                </div>
                            </div>
                            <div class="tab-pane fade" role="tabpanel" id="step5" aria-labelledby="step5-tab">
                                <div class="fh">
                                    <h2>5. Background</h2>
                                    @include('admin.student.profile-status', ['complete' => $completion['steps']['Background']])
                                </div>
                                <div class="alert-image-error"> </div>
                            <form>
                                <div class="note n-bad" data-step-errors role="alert" hidden></div>
                                    <div class="fld mb-3">
                                        <span class="lb req">
                                            Have you been refused a visa for Canada, the USA, the UK, New Zealand or Australia?
                                        </span>
                                        <div class="seg">
                                            <label>
                                                <input type="radio" name="ever_refused_visa" required value="Yes"  {{ ($about_student->ever_refused_visa ?? null) === "Yes" ? 'checked' : '' }} onclick="showVisaDetails(this.value)">
                                                 Yes </label><label>
                                                <input type="radio" name="ever_refused_visa" required value="No" {{ ($about_student->ever_refused_visa ?? null) === "No" ? 'checked' : '' }} onclick="showVisaDetails(this.value)"> No</label>
                                                <span class="err text-danger ever_refused_visa"></span>
                                        </div>
                                        <div class="fld visa_details_info" @if(($about_student->ever_refused_visa ?? '') !== 'Yes') style="display:none" @endif>
                                            <label class="req" for="profile-visa_details">Which country, when, and the reason given</label>
                                            <textarea id="profile-visa_details" name="visa_details" class="inp" maxlength="1000">{{ $about_student->visa_details ?? '' }}</textarea>
                                        </div>
                                    </div>

                                    <div class="fld mb-3">
                                        <input type="hidden" name="tab5" value="tab5" >
                                        <span class="lb req">Do you have a valid study permit or visa?</span>
                                        <div class="seg">
                                        <label>
                                        <input type="radio" name="has_visa" required value="1" {{ (string) ($about_student->has_visa ?? '') === '1' ? 'checked' : '' }}> Yes </label><label>
                                        <input type="radio" name="has_visa" required value="0" {{ (string) ($about_student->has_visa ?? '') === '0' ? 'checked' : '' }}> No</label>
                                        </div>
                                        <span class="err text-danger has_visa"></span>
                                    </div>

                                    <input type="hidden" name="study_permit" value="{{ $about_student->study_permit ?? '' }}">

                                </form>
                                <div class="fnav">
                                    <button type="button" class="btn previous">← Back</button>
                                    <div class="r">
                                        <button type="button" class="btn next" data-save-only>Save<span class="spinner-grow spinner-grow-sm d-none" aria-hidden="true"></span></button>
                                        <div class="r"><button type="button" class="btn go next">Save &amp; continue →<span class="spinner-grow spinner-grow-sm d-none" aria-hidden="true"></span></button></div>
                                    </div>
                                </div>
                            </div>
                            <div class="tab-pane fade" role="tabpanel" id="step6" aria-labelledby="step6-tab">
                                <div class="fh">
                                    <h2>6. Documents</h2>
                                    @include('admin.student.profile-status', ['complete' => $completion['steps']['Documents']])
                                </div>

                                @include('admin.student.document-rows')
                                <div class="note n-bad mt-3" data-document-load-error role="alert" hidden>
                                    Couldn’t load documents. <button type="button" class="btn sm" data-retry-documents>Retry</button>
                                </div>
                                <div class="fnav">
                                    <button class="btn previous" type="button">← Back</button>
                                    <div class="r"><button class="btn navy" type="button" data-finish>Finish</button></div>

                                </div>
                            </div>
    </div>

    {{-- gre exam score  --}}
    <div class="offcanvas offcanvas-end border-0 " tabindex="-1" id="gre_exam">
        <div class="sidebar-headerset" style="  box-shadow: 0 1.6rem 3rem rgba(0,0,0,.1);">
            <div class="sidebar-headersets">
                <h5>GRE exam scores</h5>
               <div class="responseMessage"></div>
            </div>
            <div class="sidebar-headerclose">
                <button type="button" class="btn sm" data-cancel-exam>Cancel</button>
            </div>
        </div>
        <div class="offcanvas-body">
            <div class="row">
                <div class="card-stretch-full">
                    <div class="row g-4">
                        <form id="greExam">
                            <label class="form-check-label" for="result_receive">Have you received your result?</label><br>
                            <div class="col-lg-12">
                                <div class="form-check ">
                                    <input class="form-check-input " id="result_receive1" type="radio" name="result_receive"  value="1"  @if (isset($additional_qualification) && $additional_qualification->result_receive == 1) checked @endif>
                                    <label class="form-check-label" for="result_receive1">Yes</label>
                                </div>
                                <div class="form-check ">
                                    <input class="form-check-input" type="radio" name="result_receive"  value="0" @if (isset($additional_qualification) && $additional_qualification->result_receive  == 0) checked @endif >
                                    <label class="form-check-label" for="result_receive">No</label>
                                </div>
                            </div>

                            <div class="col-12 mt-2">
                                <div class="form-floating">
                                    <input id="greExam-date_of_exam" name="date_of_exam" type="date" value="{{ $additional_qualification->date_of_exam ?? \Carbon\Carbon::now()->toDateString() }}" class="form-control ">
                                    <label for="greExam-date_of_exam" class="form-label">Exam Date</label>
                                </div>
                            </div>
                            <div class="row result_receive_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="greExam-type" type="hidden" name="type" value="GRE">
                                        <input id="greExam-verbal_score" name="verbal_score" type="number"  class="form-control gre_score"  value="{{$additional_qualification->verbal_score  ?? null}}">
                                        <label for="greExam-verbal_score" class="form-label">Verbal Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="greExam-verbal_rank" name="verbal_rank" type="number"  class="form-control gre_score" value="{{$additional_qualification->verbal_rank  ?? null}}">
                                        <label for="greExam-verbal_rank" class="form-label">Verbal Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row result_receive_details" style="display:none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="greExam-quantitative_score" name="quantitative_score" type="number"  class="form-control gre_score" value="{{$additional_qualification->quantitative_score  ?? null}}">
                                        <label for="greExam-quantitative_score" class="form-label">Quantitative Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="greExam-quantitative_rank" name="quantitative_rank" type="number"  class="form-control gre_score" value="{{$additional_qualification->quantitative_rank  ?? null}}">
                                        <label for="greExam-quantitative_rank" class="form-label">Quantitative Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row result_receive_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="greExam-writing_score" name="writing_score" type="number" step="any"  class="form-control gre_score"  value="{{$additional_qualification->writing_score  ?? null}}">
                                        <label for="greExam-writing_score" class="form-label">Writing Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="greExam-writing_rank" name="writing_rank" type="number"  class="form-control gre_score" value="{{$additional_qualification->writing_rank  ?? null}}">
                                        <label for="greExam-writing_rank" class="form-label">Writing Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row result_receive_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="greExam-total_score" name="total_score" type="number" step="any"  class="form-control " value="{{$additional_qualification->total_score  ?? null}}">
                                        <label for="greExam-total_score" class="form-label">Total Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="greExam-total_rank" name="total_rank" type="number"  class="form-control " value="{{$additional_qualification->total_rank  ?? null}}">
                                        <label for="greExam-total_rank" class="form-label">Total Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row result_receive_details" style="display: none">
                                <div class="note n-info">Upload the scorecard / MOI letter in the <b>Documents</b> step.</div>
                            </div>
                        </form>
                        <div class="col-md-12 float-end"><button type="button"
                            class="btn btn-info  py-6 greExam px-4 mt-2">Save</button></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- gmat score  --}}
    <div class="offcanvas offcanvas-end border-0 " tabindex="-1" id="gmat">
        <div class="sidebar-headerset" style="  box-shadow: 0 1.6rem 3rem rgba(0,0,0,.1);">
            <div class="sidebar-headersets">
                <h5>GMAT exam scores</h5>
               <div class="responseMessage"></div>
            </div>
            <div class="sidebar-headerclose">
                <button type="button" class="btn sm" data-cancel-exam>Cancel</button>
            </div>
        </div>
        <div class="offcanvas-body">
            <div class="row">
                <div class="card-stretch-full">
                    <div class="row g-4">
                        <form id="gmatform">
                            <label class="form-check-label" for="gmat_result_receive">Have you received your result?</label><br>
                            <div class="col-lg-12">
                                <div class="form-check ">
                                    <input class="form-check-input " id="gmat_result_receive1" type="radio" name="gmat_result_receive"  value="1"  @if ($gmat && $gmat->result_receive == 1) checked @endif>
                                    <label class="form-check-label" for="gmat_result_receive1">Yes</label>
                                </div>
                                <div class="form-check ">
                                    <input class="form-check-input" type="radio" name="gmat_result_receive"  value="0" @if ($gmat && $gmat->result_receive == 0) checked @endif >
                                    <label class="form-check-label" for="gmat_result_receive">No</label>
                                </div>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-floating">
                                    <input id="gmatform-date_of_exam" name="date_of_exam" type="date" value="{{ $gmat->date_of_exam ?? \Carbon\Carbon::now()->toDateString() }}" class="form-control ">
                                    <label for="gmatform-date_of_exam" class="form-label">Exam Date</label>
                                </div>
                            </div>
                            <div class="row gmat_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="gmatform-type" type="hidden" name="type" value="GMAT">
                                        <input id="gmatform-verbal_score" name="verbal_score" type="number"  class="form-control gmat_score" value="{{$gmat->verbal_score ?? null}}">
                                        <label for="gmatform-verbal_score" class="form-label">Verbal Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="gmatform-verbal_rank" name="verbal_rank" type="number"  class="form-control gmat_score" value="{{$gmat->verbal_rank  ?? null}}">
                                        <label for="gmatform-verbal_rank" class="form-label">Verbal Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row gmat_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="gmatform-quantitative_score" name="quantitative_score" type="number"  class="form-control gmat_score" value="{{$gmat->quantitative_score  ?? null}}">
                                        <label for="gmatform-quantitative_score" class="form-label">Quantitative Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="gmatform-quantitative_rank" name="quantitative_rank" type="number"  class="form-control gmat_score" value="{{$gmat->quantitative_rank  ?? null}}">
                                        <label for="gmatform-quantitative_rank" class="form-label">Quantitative Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row gmat_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="gmatform-writing_score" name="writing_score" type="number" step="any"  class="form-control gmat_score"  value="{{$gmat->writing_score  ?? null}}">
                                        <label for="gmatform-writing_score" class="form-label">Writing Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="gmatform-writing_rank" name="writing_rank" type="number"  class="form-control gmat_score" value="{{$gmat->writing_rank  ?? null}}">
                                        <label for="gmatform-writing_rank" class="form-label">Writing Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row gmat_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="gmatform-total_score" name="total_score" type="number" step="any"  class="form-control " value="{{$gmat->total_score  ?? null}}">
                                        <label for="gmatform-total_score" class="form-label">Total Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input id="gmatform-total_rank" name="total_rank" type="number"  class="form-control " value="{{$gmat->total_rank  ?? null}}">
                                        <label for="gmatform-total_rank" class="form-label">Total Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row gmat_details" style="display: none">
                                <div class="note n-info">Upload the scorecard / MOI letter in the <b>Documents</b> step.</div>
                            </div>
                        </form>
                        <div class="col-md-12"><button type="button"
                            class="btn btn-info  py-6 gmat">Save</button></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
     {{-- test Score --}}
     <div class="offcanvas offcanvas-end border-0 " tabindex="-1" id="testscrores">
        <div class="sidebar-headerset" style="  box-shadow: 0 1.6rem 3rem rgba(0,0,0,.1);">
            <div class="sidebar-headersets">
                <h5>Add test score</h5>
                <div class="responseMessage"></div>
            </div>
            <div class="sidebar-headerclose">
                <button type="button" class="btn sm" data-cancel-exam>Cancel</button>
            </div>
        </div>
        <div class="offcanvas-body">
            <div class="row">
                <div class="card-stretch-full">
                    <div class="row g-4">
                        <form id="testscore">
                            <input type="hidden" name="ielts_waiver" value="0">
                            <div class="row " >
                                <div class="col-12 mt-2">
                                    <div class="form-floating">
                                        <select class="form-control eng_prof_level" name="type" id="lead-type" placeholder="Exam Type">
                                            <option value="">Select</option>
                                            <option value="GRE">GRE</option>
                                            <option value="GMAT">GMAT</option>
                                            <option value="waiver">English waiver</option>
                                            @foreach ($eng_prof_level as $item)
                                              <option value="{{$item->name}}">{{$item->name}}</option>
                                            @endforeach
                                        </select>
                                        <label for="lead-type" class="form-label req">Exam</label>
                                        <span class="text-danger type"></span>
                                    </div>
                                </div>
                                <div class="fld" data-result-question hidden>
                                    <span class="lb req">Have you received your result?</span>
                                    <div class="seg">
                                        <label><input type="radio" name="eng_prof_level_result" value="1"> Yes</label>
                                        <label><input type="radio" name="eng_prof_level_result" value="0"> No</label>
                                    </div>
                                </div>
                                <input type="hidden" name="eng_prof_level_score" value="" id="eng_prof_level_score">
                                <div class="col-12 mt-2">
                                    <div class="form-floating">
                                        <input id="lead-exam_date" name="exam_date" type="date" class="form-control " placeholder="Date of Exam" autocomplete="exam_date" value="">
                                        <label for="lead-exam_date" class="form-label">Exam Date</label>
                                        <span class="text-danger exam_date"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-listening_score" name="listening_score" type="number" step="any" class="form-control eng_prof_score" placeholder="Listening" autocomplete="listening_score" value="">
                                        <label for="lead-listening_score" class="form-label">Listening</label>
                                        <span class="text-danger listening_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-writing_score" name="writing_score" type="number" step="any" class="form-control eng_prof_score" placeholder="Writing" autocomplete="writing_score" value="">
                                        <label for="lead-writing_score" class="form-label">Writing</label>
                                        <span class="text-danger writing_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-reading_score" name="reading_score" type="number" step="any" class="form-control eng_prof_score" placeholder="Reading" autocomplete="reading_score" value="">
                                        <label for="lead-reading_score" class="form-label">Reading</label>
                                        <span class="text-danger reading_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-speaking_score" name="speaking_score" type="number" step="any" class="form-control eng_prof_score" placeholder="Speaking" autocomplete="speaking_score" value="">
                                        <label for="lead-speaking_score" class="form-label">Speaking</label>
                                        <span class="text-danger speaking_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-average_score" name="average_score" type="number" step="any" class="form-control eng_prof_score" placeholder="Average" autocomplete="average_score" value="">
                                        <label for="lead-average_score" class="form-label">Average</label>
                                        <span class="text-danger average_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-total_score" name="total_score" type="number" step="any" class="form-control " placeholder="Total Score" autocomplete="total_score" value="">
                                        <label for="lead-total_score" class="form-label">Total Score</label>
                                        <span class="text-danger total_score"></span>
                                    </div>
                                </div>
                                <div class="note n-info">Upload the scorecard / MOI letter in the <b>Documents</b> step.</div>
                                <div class="col-12 mt-2 ielts_waiver_details" style="display: none">
                                    <div class="form-check">
                                        <input id="testscore-english_marks_check" class="form-check-input" type="checkbox"  name="english_marks_check" value="1">
                                        <label class="form-check-label" for="checkbox12"> 12th English Marks </label>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 ielts_waiver_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="input_moi" name="english_marks" type="number" step="any" class="form-control" placeholder="Out of 100" >
                                        <span class="text-danger english_marks"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 ielts_waiver_details" style="display: none">
                                    <div class="form-check">
                                        <input id="testscore-moi" class="form-check-input" type="checkbox"  name="moi" value="1">
                                        <label class="form-check-label" for="moi"> Medium of Instruction (MOI)</label>
                                    </div>
                                </div>
                            </div>
                        </form>
                        <div class="col-md-12"><button type="button"
                            class="btn btn-info  py-6 testscore">Save test score</button></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- edit test score  --}}
      <div class="offcanvas offcanvas-end border-0 " tabindex="-1" id="testscroresedit">
        <div class="sidebar-headerset" style="  box-shadow: 0 1.6rem 3rem rgba(0,0,0,.1);">
            <div class="sidebar-headersets">
                <h5>Edit Test Score</h5>
                <div class="responseMessage"></div>
            </div>
            <div class="sidebar-headerclose">
                <button type="button" class="btn sm" data-cancel-exam>Cancel</button>
            </div>
        </div>
        <div class="offcanvas-body">
            <div class="row">
                <div class="card-stretch-full">
                    <div class="row g-4">
                        <form id="testscoreedit">
                            <label class="form-check-label" for="eng_prof_level_result">Have you received your result?</label><br>
                            <div class="col-lg-12">
                                <div class="form-check ">
                                    <input class="form-check-input " id="eng_prof_level_result1_edit" type="radio" name="eng_prof_level_result_edit" value="1"   @if ($about_student && (string) ($about_student->eng_prof_level_result ?? '') === '1') checked @endif>
                                    <label class="form-check-label" for="eng_prof_level_result1_edit">Yes</label>
                                </div>
                                <div class="form-check ">
                                    <input class="form-check-input"  id="eng_prof_level_result0_edit" type="radio" name="eng_prof_level_result_edit" value="0"  @if ($about_student && (string) ($about_student->eng_prof_level_result ?? '') === '0') checked @endif >
                                    <label class="form-check-label" for="eng_prof_level_result">No</label>
                                </div>
                            </div>
                            <label class="form-check-label" for="result_receive">IELTS Waiver</label><br>
                           
                            <div class="col-lg-12">
                                <div class="form-check ">
                                    <input class="form-check-input "  type="radio" id="ielts_waiver1_edit" name="ielts_waiver_edit"  value="1" @if (isset($about_student) && $about_student->ielts_waiver == 1) checked @endif>
                                    <label class="form-check-label" for="ielts_waiver">Yes</label>
                                </div>
                                <div class="form-check ">
                                    <input class="form-check-input" id="ielts_waiver_edit" type="radio" name="ielts_waiver_edit" value="0"  @if (isset($about_student) && $about_student->ielts_waiver  == 0) checked @endif >
                                    <label class="form-check-label" for="ielts_waiver">No</label>
                                </div>      
                            </div>

                            <div class="row " >
                                <div class="col-12 mt-2">
                                    <div class="form-floating">
                                        <select class="form-control eng_prof_level" name="type_edit" id="lead_type_edit" placeholder="Exam Type">

                                        </select>
                                        <label for="lead_type_edit" class="form-label">Exam Type</label>
                                        <span class="text-danger type"></span>
                                    </div>
                                </div>
                                <input type="hidden" name="eng_prof_level_score_edit" value="" id="eng_prof_level_score_edit">
                                <input id="testscoreedit-update_test_score" type="hidden" name="update_test_score" value="update_test_score" >
                                <input type="hidden" name="test_score_id" id="test_score_id" >
                                <div class="col-12 mt-2">
                                    <div class="form-floating">
                                        <input id="lead_exam_date_edit" name="exam_date_edit" type="date" class="form-control" placeholder="Date of Exam" autocomplete="exam_date" value="">
                                        <label for="lead_exam_date_edit" class="form-label">Exam Date</label>
                                        <span class="text-danger exam_date"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details_edit" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead_listening_score_edit" name="listening_score_edit" type="number" step="any" class="form-control eng_prof_score_edit" placeholder="Listening" autocomplete="listening_score" value="">
                                        <label for="lead_listening_score_edit" class="form-label">Listening</label>
                                        <span class="text-danger listening_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details_edit" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead_writing_score_edit" name="writing_score_edit" type="number" step="any" class="form-control eng_prof_score_edit" placeholder="Writing" autocomplete="writing_score" value="">
                                        <label for="lead_writing_score_edit" class="form-label">Writing</label>
                                        <span class="text-danger writing_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details_edit" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-reading_score_edit" name="reading_score_edit" type="number" step="any" class="form-control eng_prof_score_edit" placeholder="Reading" autocomplete="reading_score" value="">
                                        <label for="lead-reading_score_edit" class="form-label">Reading</label>
                                        <span class="text-danger reading_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details_edit" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead_speaking_score_edit" name="speaking_score_edit" type="number" step="any" class="form-control eng_prof_score_edit" placeholder="Speaking" autocomplete="speaking_score" value="">
                                        <label for="lead_speaking_score_edit" class="form-label">Speaking</label>
                                        <span class="text-danger speaking_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details_edit" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead_average_score_edit" name="average_score_edit" type="number" step="any" class="form-control eng_prof_score_edit" placeholder="Average" autocomplete="average_score" value="">
                                        <label for="lead_average_score_edit" class="form-label">Average</label>
                                        <span class="text-danger average_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-total_score_edit" name="total_score_edit" type="number" step="any" class="form-control " placeholder="Total Score" autocomplete="total_score" value="">
                                        <label for="lead-total_score_edit" class="form-label">Total Score</label>
                                        <span class="text-danger total_score"></span>
                                    </div>
                                </div>
                                <div class="note n-info">Upload the scorecard / MOI letter in the <b>Documents</b> step.</div>
                                <div class="col-12 mt-2 ielts_waiver_details" style="display: none">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="english_marks_check" name="english_marks_check" value="1">
                                        <label class="form-check-label" for="checkbox12"> 12th English Marks </label>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 ielts_waiver_details" style="display: none">
                                    <div class="form-floating">
                                        <input  name="english_marks" type="number" step="any" id="english_marks" class="form-control" placeholder="Out of 100" >
                                        <span class="text-danger english_marks"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 ielts_waiver_details" style="display: none">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="moi" name="moi" value="1">
                                        <label class="form-check-label" for="moi"> Medium of Instruction (MOI)</label>
                                    </div>
                                </div>

                            </div>
                        </form>
                        <div class="col-md-12"><button type="button"
                            class="btn btn-info  py-6 testscore_edit">Save test score</button></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('student-scripts')
<script src="{{ asset('assets/js/student-documents.js') }}?v={{ filemtime(public_path('assets/js/student-documents.js')) }}"></script>
<script src="{{ asset('assets/js/student-education.js') }}?v={{ filemtime(public_path('assets/js/student-education.js')) }}"></script>
<script>
    window.initStudentEducation(document.querySelector('[data-education-editor]'));
</script>
<script src="{{ asset('assets/plugins/sweetalert/sweetalert2.all.min.js') }}"></script>
<script>
    function showVisaDetails(value) {
        var visaDetails = document.getElementsByClassName('visa_details_info');
        if (value == 'Yes') {
            for (var i = 0; i < visaDetails.length; i++) {
                visaDetails[i].style.display = 'block';
            }
        } else {
            for (var i = 0; i < visaDetails.length; i++) {
                visaDetails[i].style.display = 'none';
            }
        }
    }


    $(function () {
        const selector = 'input[name="passport_status"]';
        const syncPassport = () => {
            const hasPassport = $(selector + ':checked').val() === 'I have';
            $('#passport_number, #passport_expiry, #passport_document').toggle(hasPassport);
            $('#personal-passport_number').prop('required', hasPassport);
        };
        $(selector).on('change', syncPassport);
        syncPassport();
    });
</script>
    <script>
        $(document).ready(function() {
            const assetBaseUrl = @json(rtrim(asset(''), '/') . '/');
            function setupCSRF() {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });
            }
            function ajaxRequest(url, type, data, successFunction) {
                setupCSRF();
                $.ajax({
                    url: url,
                    method: type,
                    data: data,
                    success: successFunction
                });
            }

            function fetchStates(country_id) {
                ajaxRequest("{{ route('states.get') }}", 'get', { country_id: country_id }, function(data) {
                    $('.province_id').empty().prop('required', Object.keys(data).length > 0);
                    if ($.isEmptyObject(data)) {
                        $('.province_id').append('<option value="">No records found</option>');
                    } else {
                        $('.province_id').append(new Option('Select state or province', ''));
                        $.each(data, function(key, value) {
                            $('.province_id').append('<option value="' + key + '">' +
                                value + '</option>');
                        });
                    }
                });
            }
            $('.country').change(function() { fetchStates($(this).val()); });

            function renderTestScores(scores) {
                const list = $('.test-score').empty();
                if (!scores.length) {
                    list.append($('<div class="empty">').text('No test scores yet.'));
                    return;
                }
                for (const score of scores) {
                    const special = { GRE: '#gre_exam', GMAT: '#gmat' }[score.type];
                    const row = $('<article class="item">');
                    const copy = $('<div>').append($('<div class="t">').text(score.type || 'Exam'));
                    if (score.total_score != null) copy.find('.t').append(' ', $('<span class="pill p-ok">').text(score.total_score));
                    const date = score.exam_date || score.date_of_exam;
                    const detail = [
                        date, score.result_receive == 0 ? 'Result awaited' : null,

                        score.average_score != null ? 'Overall ' + score.average_score : null,
                        score.listening_score != null ? 'Listening ' + score.listening_score : null,
                        score.verbal_score != null ? 'Verbal ' + score.verbal_score : null,
                        score.writing_score != null ? 'Writing ' + score.writing_score : null,
                        score.reading_score != null ? 'Reading ' + score.reading_score : null,
                        score.quantitative_score != null ? 'Quantitative ' + score.quantitative_score : null,
                        score.speaking_score != null ? 'Speaking ' + score.speaking_score : null,
                    ].filter(Boolean);
                    copy.append($('<div class="m">').text(detail.join(' · ')));
                    row.append(copy);
                    const actions = $('<div class="a">');
                    if (score.exam_document) {
                        actions.append($('<a class="btn sm" target="_blank" rel="noopener">')
                            .attr('href', assetBaseUrl + score.exam_document.replace(/^\/+/, '')).text('View'));
                    }
                    const edit = $('<button type="button" class="btn sm">').attr('data-bs-target', special || '#testscroresedit').text('Edit');
                    if (!special) {
                        edit.addClass('test-score-edit').attr('data-id', score.id);
                    }
                    actions.append(edit);
                    if (!special) {
                        actions.append($('<button type="button" class="btn sm danger test-score-delete">').attr('data-id', score.id).text('Remove'));
                    }
                    list.append(row.append(actions));
                }
            }
            function student_test_score() {
                setupCSRF();
                const list = $('.test-score').attr('aria-busy', 'true');
                $('[data-test-load-error]').prop('hidden', true);
                return $.post('{{ route('get-student-test-score') }}', {}, response => renderTestScores(response.test_score))
                    .fail(() => $('[data-test-load-error]').prop('hidden', false))
                    .always(() => list.removeAttr('aria-busy'));
            }
            $('[data-student-page="student-edit"]').on('click', '.test-score-delete', function() {
                var id = $(this).data('id');
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                }).then(r => {
                    if (r.isConfirmed) {
                        $.get(`{{ url('student/delete-student-test-score') }}/${id}`)
                            .then(() => {
                                showFeedback('Test Score has been deleted.');
                                updateProgress();
                                student_test_score();
                            }).fail(() => showFeedback('Could not remove the test. Please try again.', true));
                    }
                });
            });
            @php($initialScores = $test_score->concat(collect([$additional_qualification, $gmat])->filter())->values())
            renderTestScores(@json($initialScores));
            $('[data-retry-tests]').on('click', student_test_score);
            const stepOrder = { step1: 1, step2: 2, step3: 6, step4: 3, step5: 5, step6: 4 };
            const showStep = oldId => bootstrap.Tab.getOrCreateInstance(document.getElementById('step' + oldId + '-tab')).show();
            const editor = document.querySelector('.profile-editor');

            const syncPostalCode = () => {
                const postal = document.getElementById('personal-zip');
                postal.required = document.getElementById('personal-country_id').value === '101';
                if (postal.required) postal.pattern = '[1-9][0-9]{5}';
                else postal.removeAttribute('pattern');
            };
            $('#personal-country_id').on('change', syncPostalCode);
            syncPostalCode();
            let progressRequest;
            function updateProgress() {
                progressRequest?.abort();
                progressRequest = $.getJSON(@json(route('student-edit')), { progress: 1 })
                    .done(({ percent, steps, schools }) => {
                        for (const card of editor.querySelectorAll('[data-education-card]')) {
                            const done = schools[card.dataset.educationCard];
                            const badge = card.querySelector('.ttl .pill');
                            badge.className = 'pill ' + (done ? 'p-ok' : 'p-warn');
                            badge.textContent = done ? 'Complete' : 'Incomplete';
                        }
                        const bar = editor.querySelector('.meter .bar');
                        bar.setAttribute('aria-valuenow', percent);
                        bar.firstElementChild.style.width = percent + '%';
                        editor.querySelector('.meter-label b').textContent = percent + '%';
                        Object.values(steps).forEach((done, index) => {
                            const step = editor.querySelector('#step' + (index + 1));
                            const tab = editor.querySelector('#' + step.id + '-tab');
                            tab.classList.toggle('done', done);
                            tab.classList.toggle('miss', !done);
                            tab.querySelector('.n').textContent = done && !tab.classList.contains('active') ? '✓' : index + 1;
                            const status = step.querySelector('.fh .pill');
                            status.className = 'pill ' + (done ? 'p-ok' : 'p-warn');
                            status.textContent = done ? 'Complete' : 'Incomplete';
                        });
                    }).fail((xhr, reason) => {
                        if (reason !== 'abort') editor.querySelector('.meter-label b').textContent = 'Refresh to check';
                    });
            }
            editor.addEventListener('student-form-saved', updateProgress);
            editor.addEventListener('student-record-changed', updateProgress);
            for (const form of editor.querySelectorAll('#step1 form, #step3 form, #step5 form')) {
                form.addEventListener('submit', event => {
                    event.preventDefault();
                    form.closest('.tab-pane').querySelector('.go.next').click();
                });
            }
            function handleNext() {
                const active = $('#myTabContent > .tab-pane.active').attr('id');
                const next = { step1: 2, step2: 3, step3: 4, step4: 5, step5: 6 }[active];
                if (next) showStep(next);
            }
            function handlePrevious() {
                const active = $('#myTabContent > .tab-pane.active').attr('id');
                const previous = { step2: 1, step3: 2, step4: 3, step5: 4, step6: 5 }[active];
                if (previous) showStep(previous);
            }
            $('#myTab [data-bs-toggle="tab"]').on('shown.bs.tab', function() {
                document.querySelectorAll('#myTab button').forEach((tab, index) => {
                    tab.querySelector('.n').textContent = tab !== this && tab.classList.contains('done') ? '✓' : index + 1;
                });
                document.querySelector('[data-profile-toast]').classList.remove('on');
                const pills = this.closest('.steps');
                pills.scrollLeft += this.getBoundingClientRect().left - pills.getBoundingClientRect().left - (pills.clientWidth - this.offsetWidth) / 2;
                const top = pills.getBoundingClientRect().top;
                const offset = document.querySelector('.header').offsetHeight + 12;
                if (top < offset || top > innerHeight - 100) window.scrollBy(0, top - offset);
                if (stepOrder[this.getAttribute('aria-controls')]) {
                    const url = new URL(location.href);
                    url.searchParams.set('step', stepOrder[this.getAttribute('aria-controls')]);
                    history.replaceState(null, '', url);
                }
            });
            const requestedStep = Number(new URLSearchParams(location.search).get('step'));
            const requestedTab = [null, 1, 2, 4, 6, 5, 3][requestedStep];
            if (requestedTab && requestedTab !== 1) showStep(requestedTab);
            $('[data-go-education]').on('click', () => showStep(2));
            $('.previous').on('click', handlePrevious);
            $('.skipform').on('click', function(event) {
                handleNext();
            });
            const toast = document.querySelector('[data-profile-toast]');
            let toastTimer;
            function showFeedback(message, failed = false) {
                clearTimeout(toastTimer);
                toast.textContent = message;
                toast.classList.toggle('bad', failed);
                toast.classList.add('on');
                toastTimer = setTimeout(() => toast.classList.remove('on'), 3000);
            }

            editor.addEventListener('student-validation-error', () => showFeedback('Please fix the highlighted fields', true));
            const job = editor.querySelector('#step3 form');
            const panel = job.querySelector('[data-job-panel]');
            const details = job.querySelector('[data-job-summary]');
            const current = job.querySelector('[data-current-job]');
            const fields = job.elements;
            function syncCurrent() {
                fields.working_status.value = current.checked ? '1' : '2';
                fields.working_upto.disabled = current.checked;
            }
            function displayJob(editing) {
                const saved = !!fields.organization_name.value;
                panel.hidden = !editing;
                details.hidden = editing || !saved;
                job.querySelector('[data-job-open]').hidden = editing || saved;
                panel.querySelector('b').textContent = saved ? 'Edit job' : 'Add job';
                details.querySelector('.t').textContent = fields.position.value + ' · ' + fields.organization_name.value;
                details.querySelector('.m').textContent = fields.working_from.value + ' – ' +
                    (current.checked ? 'Present' : fields.working_upto.value);
                syncCurrent();
            }
            current.onchange = syncCurrent;
            job.querySelectorAll('[data-job-open]').forEach(button => button.onclick = () => displayJob(true));
            job.querySelector('[data-job-cancel]').onclick = () => {
                job.reset();
                job.querySelector('[data-step-errors]').hidden = true;
                job.querySelector('.experience_details').style.display = fields.work_experience.value === '1' ? 'block' : 'none';
                displayJob(false);
                job.dispatchEvent(new Event('student-form-discarded', { bubbles: true }));
            };
            job.addEventListener('student-form-saved', () => {
                for (const field of job.querySelectorAll('input')) {
                    if (field.matches('[type=radio],[type=checkbox]')) field.defaultChecked = field.checked;
                    else field.defaultValue = field.value;
                }
                displayJob(false);
            });
            displayJob(false);
            window.initStudentDocuments(editor, showFeedback);
            $('.next').on('click', function(event) {
                event.preventDefault();
                if (this.classList.contains('disabled')) return;
                const activeForm = this.closest('.tab-pane').querySelector('form');
                if (activeForm === job && fields.work_experience.value === '1' && !fields.organization_name.value) displayJob(true);
                if (!activeForm.reportValidity()) return;
                var spinner = this.querySelector('.spinner-grow');
                spinner.classList.remove('d-none');
                $('.next').addClass('disabled').prop('disabled', true);
                const summary = activeForm.querySelector('[data-step-errors]');
                if (summary) summary.hidden = true;
                for (const message of activeForm.querySelectorAll('span.text-danger')) message.textContent = '';
                for (const field of activeForm.querySelectorAll('[aria-invalid="true"]')) field.removeAttribute('aria-invalid');
                var formData = new FormData(activeForm);

                setupCSRF();
                $.ajax({
                    url: '{{route('student/student-store')}}',
                    type: 'post',
                    data: formData,
                    headers: { Accept: 'application/json' },
                    contentType: false,
                    processData: false
                }).done(response => {
                    if (this.hasAttribute('data-save-only')) {
                        showFeedback(response.success || 'Saved');
                    }
                    spinner.classList.add('d-none');
                    $('.next').removeClass('disabled').prop('disabled', false);
                    activeForm.dispatchEvent(new Event('student-form-saved', { bubbles: true }));
                    if (activeForm.elements.tab1) {

                        const name = [activeForm.elements.first_name.value, activeForm.elements.last_name.value];
                        editor.querySelector('.ph h2').textContent = name.join(' ');
                        editor.querySelector('.ph .av').textContent = name.map(part => part[0]).join('').toUpperCase();
                        editor.querySelector('.ph .sub').textContent = activeForm.elements.email.value + ' · ' + activeForm.elements.city.value;
                    }
                    for (const input of activeForm.querySelectorAll('input[type=file]')) input.value = '';
                    if (!this.hasAttribute('data-save-only') && activeForm.closest('.tab-pane').classList.contains('active')) handleNext();
                }).fail(xhr => {
                    spinner.classList.add('d-none');
                    $('.next').removeClass('disabled').prop('disabled', false);
                    const errors = xhr.responseJSON?.errors || {};
                    if (summary) {
                        summary.textContent = Object.values(errors).flat().join(' ') || (xhr.status === 419
                            ? 'Your session expired, please log in again.'
                            : xhr.status === 0 ? "Couldn't save, check your connection. Select Continue to retry."
                            : 'Could not save. Please try again.');
                        summary.hidden = false;
                    }
                    let first;
                    for (const [key, messages] of Object.entries(errors)) {
                        const control = activeForm.elements.namedItem(key);
                        const field = control instanceof RadioNodeList ? control[0] : control;
                        const inline = activeForm.querySelector('.' + CSS.escape(key) + '.text-danger')
                            || (key === 'email' ? activeForm.querySelector('.email-error') : null);
                        if (inline) inline.textContent = messages[0];
                        if (field instanceof HTMLElement) {
                            field.setAttribute('aria-invalid', 'true');
                            first ??= field;
                        }
                    }
                    if (first) showFeedback('Please fix the highlighted fields', true);
                    first?.focus();
                });
            });
            const testStep = document.getElementById('step4');
            const panelIds = ['gre_exam', 'gmat', 'testscrores', 'testscroresedit'];
            for (const id of panelIds) {
                const panel = document.getElementById(id);
                panel.className = 'panel mt-3';
                panel.hidden = true;
                panel.removeAttribute('tabindex');
                const close = panel.querySelector('[data-cancel-exam]');
                close.addEventListener('click', event => {
                    event.preventDefault();
                    const form = panel.querySelector('form');
                    if (form.matches('[data-dirty]') && !confirm('Discard changes to this test?')) return;
                    form.reset();
                    for (const radio of form.querySelectorAll('input[type=radio]:checked')) {
                        $(radio).triggerHandler('change');
                    }
                    showTestErrors(form);
                    form.dispatchEvent(new Event('student-form-discarded', { bubbles: true }));
                    panel.hidden = true;
                });
                testStep.querySelector('.test-score').before(panel);
            }
            const examType = document.getElementById('lead-type');
            examType.addEventListener('change', () => {
                const special = { GRE: 'gre_exam', GMAT: 'gmat' }[examType.value];
                if (!special) return;
                examType.value = '';
                examType.form.dispatchEvent(new Event('student-form-discarded', { bubbles: true }));
                document.getElementById('testscrores').hidden = true;
                document.getElementById(special).hidden = false;
            });
            testStep.addEventListener('click', event => {
                const trigger = event.target.closest('[data-bs-target]');
                const id = trigger?.dataset.bsTarget?.slice(1);
                if (!panelIds.includes(id)) return;
                event.preventDefault();
                trigger.removeAttribute('data-bs-toggle');
                for (const panelId of panelIds) document.getElementById(panelId).hidden = panelId !== id;
                document.getElementById(id).scrollIntoView({ block: 'nearest' });
            });

            function showTestErrors(form, xhr) {
                const errors = xhr?.responseJSON?.errors || {};
                form.querySelectorAll('[data-exam-error]').forEach(node => node.remove());
                form.querySelectorAll('[aria-invalid="true"]').forEach(node => node.removeAttribute('aria-invalid'));
                if (!xhr) return;
                showFeedback('Please fix the highlighted fields', true);
                const summary = document.createElement('p');
                summary.className = 'note n-bad';
                summary.dataset.examError = '';
                summary.setAttribute('role', 'alert');
                summary.textContent = Object.values(errors).flat().join(' ') || (xhr.status === 419
                    ? 'Your session expired, please log in again.'
                    : xhr.status === 0 ? "Couldn't save, check your connection. Select Save to retry."
                    : 'Could not save. Please try again.');
                form.prepend(summary);
                let first;
                for (const [key, messages] of Object.entries(errors)) {
                    const field = form.elements.namedItem(key);
                    const input = field instanceof RadioNodeList ? field[0] : field;
                    if (!input) continue;
                    input.setAttribute('aria-invalid', 'true');
                    const inline = document.createElement('div');
                    inline.className = 'err';
                    inline.dataset.examError = '';
                    inline.textContent = messages[0];
                    input.parentElement.append(inline);
                    first ??= input;
                }
                (first || summary).focus();
            }

            for (const [selector, id, url] of [
                ['.greExam', 'greExam', '{{ route('update-gre-exam-data') }}'],
                ['.gmat', 'gmatform', '{{ route('update-gmat-exam-data') }}'],
                ['.testscore', 'testscore', '{{ route('update-test-score') }}'],
                ['.testscore_edit', 'testscoreedit', '{{ route('update-test-score') }}'],
            ]) {
                const form = document.getElementById(id);
                $(selector).on('click', function(event) {
                    event.preventDefault();
                    const button = $(this);
                    if (button.hasClass('disabled')) return;
                    if (id === 'testscore' && !examType.value) {
                        showTestErrors(form, { responseJSON: { errors: { type: ['Choose the exam.'] } } });
                        examType.focus();
                        return;
                    }
                    if (!form.reportValidity()) return;
                    button.addClass('disabled').prop('disabled', true).attr('aria-busy', 'true');
                    showTestErrors(form);
                    setupCSRF();
                    const examData = new FormData(form);
                    if (id === 'testscore' && examType.value === 'waiver') examData.delete('type');
                    $.ajax({
                        url, type: 'POST', data: examData,
                        headers: { Accept: 'application/json' },
                        processData: false, contentType: false,
                    }).done(() => {
                        form.dispatchEvent(new Event('student-form-saved', { bubbles: true }));
                        student_test_score();
                        form.closest('.panel').hidden = true;
                        if (id === 'testscore') form.reset();
                        if (id === 'greExam' || id === 'gmatform') {
                            for (const input of form.querySelectorAll('input:not([type=file])')) {
                                if (input.type === 'radio') input.defaultChecked = input.checked;
                                else input.defaultValue = input.value;
                            }
                        }
                        for (const input of form.querySelectorAll('input[type=file]')) input.value = '';
                    }).fail(xhr => showTestErrors(form, xhr))
                      .always(() => button.removeClass('disabled').prop('disabled', false).removeAttr('aria-busy'));
                });
            }

            $('[data-student-page="student-edit"]').on('click', '.test-score-edit', function(){
                var id = $(this).data('id');
                $.ajax({
                    url: '{{ url('student/edit-test-score')}}/'+id,
                    type: 'GET',
                    success: function(response){
                        $('#lead_type_edit').empty().append(new Option(response.type, response.type));
                        $('#lead_exam_date_edit').val(response.exam_date);
                        $('#lead_listening_score_edit').val(response.listening_score);
                        $('#lead_writing_score_edit').val(response.writing_score);
                        $('#lead-reading_score_edit').val(response.reading_score);
                        $('#lead_speaking_score_edit').val(response.speaking_score);
                        $('#lead_average_score_edit').val(response.average_score);
                        $('#lead-total_score_edit').val(response.total_score);
                        $('#test_score_id').val(response.id).change();
                        const form = document.getElementById('testscoreedit');
                        form.elements.english_marks_check.checked = response.english_marks_check == 1;
                        form.elements.moi.checked = response.moi == 1;
                        form.elements.english_marks.value = response.english_marks ?? '';
                        form.elements.ielts_waiver_edit.value = response.ielts_waiver == 1 ? '1' : '0';
                        form.elements.eng_prof_level_result_edit.value = response.eng_prof_level_result == 1 ? '1' : '0';
                        syncEnglishFields(form, '_edit');
                    },
                    error: xhr => showTestErrors(document.getElementById('testscoreedit'), xhr)
                });
            });


            function toggleDetails(inputName, inputId, detailClass) {
                $(`input[name="${inputName}"]`).on('change', function() {
                    if ($(`#${inputId}`).is(':checked')) {
                        $(`.${detailClass}`).show();
                    } else {
                        $(`.${detailClass}`).hide();
                    }
                }).trigger('change');
            }
            toggleDetails('work_experience', 'work_experience_1', 'experience_details');
            toggleDetails('result_receive', 'result_receive1', 'result_receive_details');
            toggleDetails('gmat_result_receive', 'gmat_result_receive1', 'gmat_details');
            function syncEnglishFields(form, suffix) {
                const selectedType = form.elements.namedItem('type' + suffix)?.value || '';
                const received = form.elements.namedItem('eng_prof_level_result' + suffix)?.value === '1';
                if (!suffix) {
                    form.elements.ielts_waiver.value = selectedType === 'waiver' ? '1' : '0';
                    form.elements.ielts_waiver.disabled = selectedType !== 'waiver' && !form.elements.eng_prof_level_result.value;
                    const question = form.querySelector('[data-result-question]');
                    question.hidden = !selectedType || selectedType === 'waiver';
                    question.querySelectorAll('input').forEach(input => input.disabled = question.hidden);
                }
                const waiver = form.elements.namedItem('ielts_waiver' + suffix)?.value === '1';
                $(form).find('.ielts_waiver_details').toggleClass('d-none', !waiver).toggle(waiver);
                $(form).find('.ielts_waiver_details :input').prop('disabled', !waiver);
                const type = form.elements.namedItem('type' + suffix);
                const date = form.elements.namedItem('exam_date' + suffix);
                [type, date].forEach(input => {
                    if (!input) return;
                    if (input === type && !suffix) return;
                    input.disabled = waiver || !selectedType;
                    $(input.closest('.col-12, .col-6')).toggle(!input.disabled);
                });
                for (const name of ['listening_score', 'reading_score', 'writing_score', 'speaking_score', 'average_score', 'total_score']) {
                    const input = form.elements.namedItem(name + suffix);
                    if (!input) continue;
                    const visible = !waiver && received && (selectedType !== 'DET' || name === 'total_score');
                    $(input.closest('.col-12, .col-6')).toggle(visible);
                    input.disabled = !visible;
                }
            }
            for (const [id, suffix] of [['testscore', ''], ['testscoreedit', '_edit']]) {
                const form = document.getElementById(id);
                form.addEventListener('change', ({ target }) => {
                    for (const field of ['eng_prof_level_result', 'ielts_waiver']) {
                        if (suffix && target.name !== field + suffix && target.value === '1' &&
                            ['eng_prof_level_result' + suffix, 'ielts_waiver' + suffix].includes(target.name)) {
                            form.elements.namedItem(field + suffix).value = '0';
                        }
                    }
                    syncEnglishFields(form, suffix);
                });
                form.addEventListener('reset', () => queueMicrotask(() => syncEnglishFields(form, suffix)));
                syncEnglishFields(form, suffix);
            }
        });
    </script>
@endsection
