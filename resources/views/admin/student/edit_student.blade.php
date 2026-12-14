@extends('admin.student.portal')
@section('main-content')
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
                                    <div class="sub">{{ $about_student->email ?? auth()->user()->email }}</div>
                                </div>
                                @include('admin.student.profile-meter', ['percent' => $completion['percent']])
                            </div>
                            <ol class="steps" id="myTab" role="tablist" aria-label="Profile sections">
                                @foreach ($profileSteps as $step => $label)
                                    <li role="presentation">
                                        <button type="button" @class(['active' => $step === 1, 'done' => $completion['steps'][$label], 'miss' => !$completion['steps'][$label], 'education_data' => $step === 2]) id="step{{ $step }}-tab"
                                            data-bs-toggle="tab" data-bs-target="#step{{ $step }}" role="tab"
                                            aria-controls="step{{ $step }}" aria-selected="{{ $step === 1 ? 'true' : 'false' }}">
                                            <span class="n" aria-hidden="true">{{ $completion['steps'][$label] ? '✓' : $loop->iteration }}</span>{{ $label }}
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
                                    <h2>1. Personal</h2>
                                    @include('admin.student.profile-status', ['complete' => $completion['steps']['Personal']])
                                </div>
                                <form>
                                    <div class="note n-bad mb-3" data-step-errors role="alert" hidden></div>
                                    <div class="g">
                                        <div>
                                            <div class="fld">
                                                <label for="personal-first_name" class="req">First Name</label>
                                                <input
                                                    value="{{ $about_student->first_name ?? old('first_name') }}"
                                                    id="personal-first_name" name="first_name" type="text" class="inp"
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
                                                <input  id="personal-last_name" name="last_name" type="text"
                                                    class="inp"
                                                    value="{{ $about_student->last_name ?? old('last_name') }}"
                                                    placeholder="Last Name" autocomplete="last_name">
                                                <span class="err text-danger last_name"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="g mt-3">
                                        <div>
                                            <div class="fld">
                                                <label for="personal-email" class="req">Email</label>
                                                <input  id="personal-email" name="email" type="text"
                                                    class="inp"
                                                    value="{{ $about_student->email ?? old('email') }}"
                                                    placeholder="Email" autocomplete="Email">
                                                <span class="err text-danger email-error"></span>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="fld">
                                                <label for="personal-gender" class="req">Gender</label>
                                                <select class="inp" id="personal-gender" name="gender" >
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
                                                <label for="personal-maritial_status">Maritial Status</label>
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
                                    </div>
                                    <div class="g mt-3">
                                        <div class="col-4 mt-3">
                                            <div class="fld">
                                                <label for="personal-dob" class="req">Date of Birth</label>
                                                <input id="personal-dob" name="dob" type="date" class="inp"
                                                    value="{{ $about_student->dob ?? old('dob') }}" max="{{ now()->subYears(12)->toDateString() }}" >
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
                                    <div class="g mt-3">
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
                                                    type="text" class="inp" placeholder="Middle Name"
                                                    autocomplete="passport-number" pattern="[A-Za-z0-9]" title="Only letters and numbers are allowed">
                                                <span class="err text-danger passport_number"></span>
                                            </div>
                                        </div>
                                        <div class="col-4 mt-3" style="display: none" id="passport_document">
                                            <div class="fld">
                                                <label for="personal-passport_document">Passport
                                                    Document</label>
                                                <input  id="personal-passport_document" name="passport_document"
                                                    value="{{ $about_student->passport_document ?? old('passport_document') }}"
                                                    type="file" class="inp"
                                                    >

                                                @if ($passportUrl = \App\Support\StudentDocumentFile::publicUrl($about_student->passport_document ?? null))
                                                    <a class="btn sm" href="{{ $passportUrl }}" target="_blank" rel="noopener">View saved passport</a>
                                                @elseif (!empty($about_student->passport_document))
                                                    <div class="hint">The saved passport file is unavailable.</div>
                                                @endif
                                                <span class="err text-danger passport_document"></span>
                                            </div>
                                        </div>
                                        <div class="col-4 mt-3" style="display: none" id="passport_expiry">
                                            <div class="fld">
                                                <label for="personal-passport_expiry">Passport Expiry Date</label>
                                                <input  id="personal-passport_expiry" name="passport_expiry"
                                                    value="{{ $about_student->passport_expiry ?? old('passport_expiry') }}"
                                                    type="date" class="inp" placeholder="Passport Expiry Date"
                                                    autocomplete="off" min="{{ now()->toDateString() }}">
                                                <span class="text-danger">{{ $errors->first('passport_expiry') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mb-4 mt-3">
                                        <h3>Address</h3>
                                    </div>
                                    <div class="g">
                                        <div>
                                            <div class="fld">
                                                <label for="personal-country_id">Country</label>
                                                <select class="inp country" id="personal-country_id" name="country_id" >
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
                                                <label for="personal-province_id">State/Provision</label>
                                                <select id="personal-province_id" name="province_id"
                                                    class="inp province_id" required>
                                                    <option value="">Select state or province</option>
                                                    @if ($state)
                                                        <option value="{{ $state->id }}" selected>{{ $state->name }}</option>
                                                    @endif
                                                </select>
                                            </div>
                                            <span class="err text-danger province_id_error"></span>
                                        </div>
                                        <div>
                                            <div class="fld">
                                                <label for="personal-city">City</label>
                                                <input id="personal-city" name="city" type="text"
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
                                    <h2>3. Work experience</h2>
                                    @include('admin.student.profile-status', ['complete' => $completion['steps']['Work experience']])
                                </div>
                                <form>
                                    <div class="note n-bad" data-step-errors role="alert" hidden></div>
                                    <div class="row mb-3">
                                        <div class="col-lg-4">
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input " type="radio" name="work_experience" id="work_experience_1" value="1"  @if ((string) ($about_student->work_experience ?? '') === '1') checked @endif>
                                                <label class="form-check-label" for="work_experience_1">Yes, I have work experience</label>
                                            </div>
                                            <div class="form-check form-check-inline">
                                                <input class="form-check-input" type="radio" name="work_experience" id="work_experience_0" value="0" @if ((string) ($about_student->work_experience ?? '') === '0') checked @endif >
                                                <label class="form-check-label" for="work_experience_0">No, I have not any work experience</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mb-3 experience_details" style="display: none">
                                        <div class="col-6">
                                            <div class="fld">
                                                <label for="profile-organization_name">Name of Organization</label>
                                                <input
                                                    value="{{ $about_student->organization_name ?? old('organization_name') }}"
                                                    id="profile-organization_name" name="organization_name" type="text" class="inp"
                                                    placeholder="Name of Organization" autocomplete="organization_name">
                                                <span class="err text-danger organization_name"></span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="fld">
                                                <label for="profile-position">Position</label>
                                                <input type="hidden" name="tab3" value="tab3">
                                                <input  id="profile-position" name="position" type="text"
                                                    class="inp"
                                                    value="{{ $about_student->position ?? old('position') }}"
                                                    placeholder="Position" autocomplete="position">
                                                <span class="err text-danger position"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mb-3 experience_details"  style="display: none">
                                        <div class="col-6">
                                            <div class="fld">
                                                <label for="profile-job_profile">Job Profile</label>
                                                <input
                                                    value="{{ $about_student->job_profile ?? old('job_profile') }}"
                                                    id="profile-job_profile" name="job_profile" type="text" class="inp"
                                                    placeholder="Job Profile" autocomplete="job_profile">
                                                <span class="err text-danger job_profile"></span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="fld">
                                                <label for="profile-working_from">Working From</label>
                                                <input  id="profile-working_from" name="working_from" type="date"
                                                    class="inp"
                                                    value="{{ $about_student->working_from ?? old('working_from') }}"
                                                    placeholder="Working From" autocomplete="working_from">
                                                <span class="err text-danger working_from"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mb-3 experience_details"  style="display: none">
                                        <div class="col-6">
                                            <div class="fld">
                                                <label for="profile-working_upto">Working Upto</label>
                                                <input
                                                    value="{{ $about_student->working_upto ?? old('working_upto') }}"
                                                    id="profile-working_upto" name="working_upto" type="date" class="inp"
                                                    placeholder="Working Upto" autocomplete="working_upto">
                                                <span class="err text-danger working_upto"></span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="fld">
                                                <label for="profile-mode_of_selary">Mode Of Salary</label>
                                                <input  id="profile-mode_of_selary" name="mode_of_selary" type="text"
                                                    class="inp"
                                                    value="{{ $about_student->mode_of_selary ?? old('mode_of_selary') }}"
                                                    placeholder="Middle Name" autocomplete="mode_of_selary">
                                                <span class="err text-danger mode_of_selary"></span>
                                            </div>
                                        </div>
                                        <div class="col-6 mt-3">
                                            <div class="fld">
                                                <label for="profile-working_experience_document">Working Experience Document</label>
                                                <input  id="profile-working_experience_document" name="working_experience_document" type="file"
                                                    class="inp"
                                                    value="{{ $about_student->working_experience_document ?? old('working_experience_document') }}"
                                                    >
                                                <span class="err text-danger working_experience_document"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mb-3 experience_details"  style="display: none">
                                        <div class="col-12">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="working_status" id="working_status1" value="1" {{ isset($about_student->working_status) && $about_student->working_status == 1 ? 'checked' : '' }}>
                                                <label class="form-check-label" for="working_status1">
                                                  I am working here
                                                </label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="working_status" id="working_status2" value="2" {{ isset($about_student->working_status) && $about_student->working_status == 2 ? 'checked' : '' }}>
                                                <label class="form-check-label" for="working_status2">
                                                  I am not working here
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                                <div class="fnav">
                                    <a class="btn previous"> Back</a>
                                    <a class="btn go next">Continue
                                        <span class="spinner-grow spinner-grow-sm d-none" role="status"
                                            aria-hidden="true"></span>
                                    </a>
                                </div>
                            </div>
                            <div class="tab-pane fade" role="tabpanel" id="step4" aria-labelledby="step4-tab">
                                <div class="fh">
                                    <h2>4. Test scores</h2>
                                    @include('admin.student.profile-status', ['complete' => $completion['steps']['Test scores']])
                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="button" class="btn sm" data-bs-target="#gre_exam">GRE</button>
                                        <button type="button" class="btn sm" data-bs-target="#gmat">GMAT</button>
                                        <button type="button" class="btn sm navy" data-bs-target="#testscrores">+ Add test score</button>
                                    </div>
                                </div>
                                <div class="items test-score mt-3" aria-live="polite"></div>
                                <div class="note n-bad" data-test-load-error hidden role="alert">
                                    Couldn’t load test scores. <button type="button" class="btn sm" data-retry-tests>Retry</button>
                                </div>
                                <div class="fnav">
                                    <a class="btn previous">Previous</a>
                                    <a class="btn go skipform" data-bs-toggle="modal"
                                        data-bs-target="#save_modal"><span class="spinner-grow spinner-grow-sm d-none"
                                            role="status" aria-hidden="true"></span> continue</a>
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
                                <div class="col-12">
                                    <label>
                                        <b>Have you been refused a visa from Canada, the USA, the United Kingdom, New Zealand or Australia?</b>
                                    </label>
                                        <div class="col-12">
                                            <label>
                                                <input type="radio" name="ever_refused_visa" value="Yes"  {{ ($about_student->ever_refused_visa ?? null) === "Yes" ? 'checked' : '' }} onclick="showVisaDetails(this.value)">
                                                &nbsp; Yes &nbsp;&nbsp;&nbsp;</label><label>
                                                <input type="radio" name="ever_refused_visa" value="No" {{ ($about_student->ever_refused_visa ?? null) === "No" ? 'checked' : '' }} onclick="showVisaDetails(this.value)">&nbsp; No</label>
                                                <span class="err text-danger ever_refused_visa"></span>
                                        </div>
                                        <div class="col-12 visa_details_info" style="display: {{ ($about_student->ever_refused_visa ?? null) === "Yes" ? 'block' : 'none' }};">
                                            <div class="fld">
                                                <label for="profile-visa_details">Visa Details</label>
                                                <input id="profile-visa_details" name="visa_details" value="{{ $about_student->visa_details ?? null }}"  type="text" class="inp" >
                                                <span class="err text-danger visa_details"></span>
                                            </div>
                                        </div>
                                        <div class="col-12 visa_details_info mt-2" style="display: {{ ($about_student->ever_refused_visa ?? null) === "Yes" ? 'block' : 'none' }};" >
                                            <div class="fld">
                                                <label for="profile-visa_documents">Upload Documents</label>
                                                <input id="profile-visa_documents" name="visa_documents" value="{{ $about_student->visa_documents ?? null }}"  type="file" class="inp" >
                                                <span class="err text-danger visa_details"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <hr>
                                    <div class="col-12 mt-2">
                                        <input type="hidden" name="tab5" value="tab5" >
                                        <label><b>Do you have a valid Study Permit / Visa?</b></label>
                                        <label>
                                        <input type="radio" name="has_visa" value="1" {{ (string) ($about_student->has_visa ?? '') === '1' ? 'checked' : '' }} onclick="studypermit(this.value)">&nbsp; Yes &nbsp;&nbsp;&nbsp;</label><label>
                                        <input type="radio" name="has_visa" value="0" {{ (string) ($about_student->has_visa ?? '') === '0' ? 'checked' : '' }} onclick="studypermit(this.value)">&nbsp; No</label>
                                        <span class="err text-danger has_visa"></span>
                                    </div>
                                    <br>
                                    <div class="col-12 study_permit" style="display: {{ (string) ($about_student->has_visa ?? '') === '1' ? 'block' : 'none' }};">
                                        <div class="fld">
                                                <label for="profile-study_permit">Study Permit  Details</label>
                                            <input id="profile-study_permit" name="study_permit" value="{{ $about_student->study_permit ?? null }}"  type="text" class="inp" >
                                            <span class="err text-danger study_permit"></span>
                                        </div>
                                    </div>
                                    <div class="col-12 study_permit mt-2" style="display: {{ (string) ($about_student->has_visa ?? '') === '1' ? 'block' : 'none' }};">
                                        <div class="fld">
                                                <label for="profile-study_permit_documents">Upload Documents</label>
                                            <input id="profile-study_permit_documents" name="study_permit_documents" value="{{ $about_student->study_permit_documents ?? null }}"  type="file" class="inp" >
                                            <span class="err text-danger visa_details"></span>
                                        </div>
                                    </div>
                                    <br>
                                    {{-- <div class="col-12 mb-3">
                                        <div class="fld">
                                                <label for="lead_documents_id">Subject</label>
                                            <select class="form-control  selectpicker" name="subject_input"
                                                id="lead-subject_input" multiple placeholder="Education Level">
                                                @foreach ($all_subject as $item)
                                                    @php
                                                        $selected = '';
                                                        if ($about_student->pref_subjects !== null && $about_student->pref_subjects !== '') {
                                                            $selected = in_array($item->id, explode(',', $about_student->pref_subjects)) ? 'selected' : '';
                                                        }
                                                    @endphp
                                                    <option value="{{ $item->id }}" {{ $selected }}>{{ $item->name }}</option>
                                                @endforeach
                                            </select>
                                            <span class="err text-danger subject_input"></span>
                                        </div>
                                    </div> --}}
                                </form>
                                <div class="fnav">
                                    <a class="btn previous">Previous</a>
                                    <a class="btn go next" data-bs-toggle="modal"
                                        data-bs-target="#save_modal"><span class="spinner-grow spinner-grow-sm d-none"
                                            role="status" aria-hidden="true"></span>Continue</a>
                                </div>
                            </div>
                            <div class="tab-pane fade" role="tabpanel" id="step6" aria-labelledby="step6-tab">
                                <div class="fh">
                                    <h2>6. Documents</h2>
                                    @include('admin.student.profile-status', ['complete' => $completion['steps']['Documents']])
                                </div>

                                <div class="dr">
                                    <span class="ic" aria-hidden="true">?</span>
                                    <div><div class="t">Education certificates</div><div class="m" data-certificate-summary>Upload certificates in each education card.</div></div>
                                    <div class="a"><button class="btn sm" type="button" data-go-education>Manage in Education</button></div>
                                </div>
                                <p class="note n-warn mt-3" data-required-document-count role="status" hidden></p>
                                <form id="document" class="items mt-3">
                                    <div data-document-errors class="note n-bad" role="alert" hidden></div>
                                    <div class="g">
                                        <div class="fld">
                                            <label class="req" for="lead-visa_document_type">Document type</label>
                                            <select class="inp" name="visa_document_type" id="lead-visa_document_type">
                                                <option value="">Choose document type</option>
                                                @foreach (\App\Support\StudentDocumentUploads::CATEGORIES as $key => [$label])
                                                    <option value="{{ $key }}">{{ $label }}</option>
                                                @endforeach
                                                @foreach (\App\Support\StudentDocumentUploads::LEGACY_TYPES as $key)
                                                    <option value="{{ $key }}">{{ ucfirst(str_replace('_', ' ', $key)) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="fld" data-document-label hidden>
                                            <label for="document-label" class="req">Document name</label>
                                            <input id="document-label" name="doc_label" class="inp" maxlength="255">
                                            <div class="err" data-document-field="doc_label"></div>
                                        </div>
                                        <div class="fld">
                                            <label class="req" for="lead-document">Document</label>
                                            <input type="file" class="inp" name="document[]" id="lead-document" multiple accept=".pdf,.jpg,.jpeg,.png">
                                            <input type="hidden" name="tab6" value="tab6">
                                            <div class="hint">PDF, JPG or PNG up to 5 MB per file.</div>
                                            <div class="err" data-document-field="document"></div>
                                        </div>
                                    </div>
                                </form>
                                <div class="dl mt-3 documents-data" aria-live="polite"></div>
                                <div class="note n-bad mt-3" data-document-load-error role="alert" hidden>
                                    Couldn’t load documents. <button type="button" class="btn sm" data-retry-documents>Retry</button>
                                </div>
                                <div class="fnav mt-4">
                                    <button class="btn previous" type="button">← Back</button>
                                    <button class="btn go documentForm" type="button">Upload</button>
                                </div>
                            </div>
    </div>

    <div class="offcanvas offcanvas-end border-0 " style="width: 40%" tabindex="-1" id="viewlead">
        <div class="sidebar-headerset" style="  box-shadow: 0 1.6rem 3rem rgba(0,0,0,.1);">
            <div class="sidebar-headersets">
                <h5>Last Attended School</h5>
            </div>
            <div class="sidebar-headerclose">
                <a data-bs-dismiss="offcanvas" aria-label="Close">
                    <img src="{{ url('assets/img/close.png') }}" alt="Close Icon">
                </a>
            </div>
        </div>
        <div class="offcanvas-body">
            <div class="row">
                <div id="responseMessage"></div>
                <div class="card-stretch-full">
                    <div class="row g-4">
                        <form id="myForm">
                            <input type="hidden" name="school_attended_id">
                            <div class="col-12 ">
                                <div class="form-floating">
                                    <select class="form-control lead_documents_id" name="lead_documents_id"
                                        id="lead_documents_id" placeholder="Education Level">
                                        <option> --Select Document--</option>
                                    </select>
                                    <label for="lead_documents_id" class="form-label"> Select Documents</label>
                                </div>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-floating">
                                    <input name="name" type="text" id="institue_name"
                                        class="form-control " placeholder="Institute Name" autocomplete="name"
                                        value=""><label for="lead-name" class="form-label">Institute Name</label>
                                </div>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-floating">
                                    <input name="primary_language" type="text"
                                        class="form-control " id="primary_language" placeholder="Primary Language for Instruction"
                                        autocomplete="primary_language" value=""><label for="lead-primary_language"
                                        class="form-label">Primary Language for Instruction</label></div>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-floating">
                                    <input name="attended_from" type="date" class="form-control" id="attended_from"
                                           placeholder="Attended Institute From" autocomplete="attended_from" value="">
                                    <label for="lead-attended_from" class="form-label">Attended Institute From</label>
                                </div>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-floating">
                                    <input name="attended_to" type="date" class="form-control" id="attended_to"
                                           placeholder="Attended Institute To" autocomplete="attended_to" value="">
                                    <label for="lead-attended_to" class="form-label">Attended Institute To</label>
                                </div>
                            </div>



                            <div class="col-12 mt-2">
                                <div class="form-floating"><input name="degree_awarded" type="text"
                                        class="form-control " id="degree_awarded" placeholder="Degree Awarded"
                                        autocomplete="degree_awarded" value=""><label for="lead-degree_awarded"
                                        class="form-label">Degree Awarded</label></div>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-floating">
                                    <input name="degree_awarded_on" type="date"
                                        class="form-control " id="degree_awarded_on" placeholder="Degree Awareded On"
                                        autocomplete="degree_awarded_on" value=""><label
                                        for="lead-degree_awarded_on" class="form-label">Degree Awareded On</label></div>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-floating">
                                    @php
                                    $grading_scheme = DB::table('grading_scheme')
                                            ->where('id', $education_history->grading_scheme_id ?? null)
                                            ->first();
                                    @endphp
                                <select name="grading_scheme_id" id="grading_scheme_id"
                                    class="form-control grading_scheme_id grading-scheme" >
                                        <option value="0-100"  grading-data= "0-100">out of 100</option>
                                        <option value="0-45"  grading-data= "0-45">out of 45</option>
                                        <option value="0-10"  grading-data="0-10">out of 10</option>
                                        <option value="0-7"  grading-data="0-7">out of 7</option>
                                        <option value="0-5"  grading-data="0-5">out of 5</option>
                                        <option value="0-4"  grading-data="0-4">out of 4</option>
                                        <option value="other" grading-data="other">Other</option>
                                </select>
                                     <label for="lead-source" class="form-label text-danger">Grading Scheme*</label>
                                    <span class="text-danger grading_scheme_id_error"></span>
                                </div>
                            </div>
                            <div class="col-12 mt-2" style="display: none" id="max_score" >
                                <div class="form-floating">
                                    <input name="max_score"  value="" type="number" class="form-control">
                                    <label for="lead-address" class="form-label">Max Score </label>
                                    <span class="text-danger max_score"></span>
                                </div>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-floating">
                                    <input name="grading_average" id="lead-grading_number" value="" type="number" class="form-control">
                                    <input type="hidden" name="tab2" value="tab2">
                                    <label for="lead-address" class="form-label">Grading Score</label>
                                    <span class="text-danger grading_average"></span>
                                    <div id="grading_input_error" class="text-danger"  style="display: none;">Invalid grade. Please enter a value within the selected grading scheme.</div>
                                </div>
                            </div>
                            <h4 class="m-2">School Address</h4>
                            <div class="col-12 mt-2">
                                <div class="form-floating">
                                    <select class="form-control country " name="country_id" id="country_id">
                                        <option value="">-- Select Country --</option>
                                        @foreach ($countries as $item)
                                            <option value="{{ $item->id }}"
                                                {{ (old('country_id')) == $item->id ? 'selected' : '' }}>
                                                {{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                    <label for="lead-country" class="form-label">Country Name</label>
                                </div>
                            </div>
                            <div class="col-12 mt-2">
                                <select name="province_id" class="form-control province_id" id="province_id">
                                    <option value="">-State/Provision -</option>
                                </select>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-floating"><input name="city" type="text" id="city"
                                        class="form-control " placeholder="City/Town" autocomplete="city"
                                        value=""><label for="lead-city" class="form-label">City/Town</label></div>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-floating"><input name="address" id="address" type="text"
                                        class="form-control " placeholder="Address" autocomplete="address"
                                        value=""><label for="lead-address" class="form-label">Address</label></div>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="form-floating"><input name="postal_zip" id="postal_zip" type="text"
                                        class="form-control " placeholder="Postal Code/Zip"
                                        autocomplete="postal_zip" value=""><label for="lead-postal_zip"
                                        class="form-label">Postal Code/Zip</label></div>
                            </div>
                        </form>
                        <div class="col-md-12"><button type="button"
                        class="btn btn-info  py-6 last_attendence px-4 float-end">Submit<span
                                    class="spinner-grow spinner-grow-sm d-none" role="status"
                                    aria-hidden="true"></button>
                                </div>
                    </div>
                </div>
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
                <a data-bs-dismiss="offcanvas" aria-label="Close">
                    <img src="{{ url('assets/img/close.png') }}" alt="Close Icon">
                </a>
            </div>
        </div>
        <div class="offcanvas-body">
            <div class="row">
                <div class="card-stretch-full">
                    <div class="row g-4">
                        <form id="greExam">
                            <label class="form-check-label" for="result_receive">Result Receive</label><br>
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
                                    <input name="date_of_exam" type="date" value="{{ $additional_qualification->date_of_exam ?? \Carbon\Carbon::now()->toDateString() }}" class="form-control ">
                                    <label for="lead-name" class="form-label">Exam Date</label>
                                </div>
                            </div>
                            <div class="row result_receive_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input type="hidden" name="type" value="GRE">
                                        <input name="verbal_score" type="number"  class="form-control gre_score"  value="{{$additional_qualification->verbal_score  ?? null}}">
                                        <label for="lead-name" class="form-label">Verbal Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="verbal_rank" type="number"  class="form-control gre_score" value="{{$additional_qualification->verbal_rank  ?? null}}">
                                        <label for="lead-name" class="form-label">Verbal Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row result_receive_details" style="display:none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="quantitative_score" type="number"  class="form-control gre_score" value="{{$additional_qualification->quantitative_score  ?? null}}">
                                        <label for="lead-name" class="form-label">Quantitative Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="quantitative_rank" type="number"  class="form-control gre_score" value="{{$additional_qualification->quantitative_rank  ?? null}}">
                                        <label for="lead-name" class="form-label">Quantitative Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row result_receive_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="writing_score" type="number"  class="form-control gre_score"  value="{{$additional_qualification->writing_score  ?? null}}">
                                        <label for="lead-name" class="form-label">Writing Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="writing_rank" type="number"  class="form-control gre_score" value="{{$additional_qualification->writing_rank  ?? null}}">
                                        <label for="lead-name" class="form-label">Writing Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row result_receive_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="total_score" type="number"  class="form-control " value="{{$additional_qualification->total_score  ?? null}}">
                                        <label for="lead-name" class="form-label">Total Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="total_rank" type="number"  class="form-control " value="{{$additional_qualification->total_rank  ?? null}}">
                                        <label for="lead-name" class="form-label">Total Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row result_receive_details" style="display: none">
                                <div class="col-12 mt-2">
                                    <div class="form-floating">
                                        <input name="exam_document" type="file"  class="form-control gre_score" value="{{$additional_qualification->exam_document  ?? null}}">
                                        <label for="lead-name" class="form-label">Gre Exam Document</label>
                                    </div>
                                </div>
                            </div>
                        </form>
                        <div class="col-md-12 float-end"><button type="button"
                            class="btn btn-info  py-6 greExam px-4 mt-2">Submit</button></div>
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
                <a data-bs-dismiss="offcanvas" aria-label="Close">
                    <img src="{{ url('assets/img/close.png') }}" alt="Close Icon">
                </a>
            </div>
        </div>
        <div class="offcanvas-body">
            <div class="row">
                <div class="card-stretch-full">
                    <div class="row g-4">
                        <form id="gmatform">
                            <label class="form-check-label" for="gmat_result_receive">Result Receive</label><br>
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
                                    <input name="date_of_exam" type="date" value="{{ $gmat->date_of_exam ?? \Carbon\Carbon::now()->toDateString() }}" class="form-control ">
                                    <label for="lead-name" class="form-label">Exam Date</label>
                                </div>
                            </div>
                            <div class="row gmat_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input type="hidden" name="type" value="GMAT">
                                        <input name="verbal_score" type="number"  class="form-control gmat_score" value="{{$gmat->verbal_score ?? null}}">
                                        <label for="lead-name" class="form-label">Verbal Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="verbal_rank" type="number"  class="form-control gmat_score" value="{{$gmat->verbal_rank  ?? null}}">
                                        <label for="lead-name" class="form-label">Verbal Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row gmat_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="quantitative_score" type="number"  class="form-control gmat_score" value="{{$gmat->quantitative_score  ?? null}}">
                                        <label for="lead-name" class="form-label">Quantitative Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="quantitative_rank" type="number"  class="form-control gmat_score" value="{{$gmat->quantitative_rank  ?? null}}">
                                        <label for="lead-name" class="form-label">Quantitative Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row gmat_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="writing_score" type="number"  class="form-control gmat_score"  value="{{$gmat->writing_score  ?? null}}">
                                        <label for="lead-name" class="form-label">Writing Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="writing_rank" type="number"  class="form-control gmat_score" value="{{$gmat->writing_rank  ?? null}}">
                                        <label for="lead-name" class="form-label">Writing Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row gmat_details" style="display: none">
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="total_score" type="number"  class="form-control " value="{{$gmat->total_score  ?? null}}">
                                        <label for="lead-name" class="form-label">Total Score</label>
                                    </div>
                                </div>
                                <div class="col-6 mt-2">
                                    <div class="form-floating">
                                        <input name="total_rank" type="number"  class="form-control " value="{{$gmat->total_rank  ?? null}}">
                                        <label for="lead-name" class="form-label">Total Rank</label>
                                    </div>
                                </div>
                            </div>
                            <div class="row gmat_details" style="display: none">
                                <div class="col-12 mt-2">
                                    <div class="form-floating">
                                        <input name="exam_document" type="file"  class="form-control gmat_score" value="{{$gmat->exam_document  ?? null}}">
                                        <label for="lead-name" class="form-label">Exam Document</label>
                                    </div>
                                </div>
                            </div>
                        </form>
                        <div class="col-md-12"><button type="button"
                            class="btn btn-info  py-6 gmat">Submit</button></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
     {{-- test Score --}}
     <div class="offcanvas offcanvas-end border-0 " tabindex="-1" id="testscrores">
        <div class="sidebar-headerset" style="  box-shadow: 0 1.6rem 3rem rgba(0,0,0,.1);">
            <div class="sidebar-headersets">
                <h5>Add Test Score</h5>
                <div class="responseMessage"></div>
            </div>
            <div class="sidebar-headerclose">
                <a data-bs-dismiss="offcanvas" aria-label="Close">
                    <img src="{{ url('assets/img/close.png') }}" alt="Close Icon">
                </a>
            </div>
        </div>
        <div class="offcanvas-body">
            <div class="row">
                <div class="card-stretch-full">
                    <div class="row g-4">
                        <form id="testscore">
                            <label class="form-check-label" for="eng_prof_level_result">Result Receive</label><br>
                            <div class="col-lg-12">
                                <div class="form-check ">
                                    <input class="form-check-input " id="eng_prof_level_result1" type="radio" name="eng_prof_level_result"  value="1"  >
                                    <label class="form-check-label" for="eng_prof_level_result1">Yes</label>
                                </div>
                                <div class="form-check ">
                                    <input class="form-check-input" type="radio" name="eng_prof_level_result"  value="0"  >
                                    <label class="form-check-label" for="eng_prof_level_result">No</label>
                                </div>
                            </div>
                            <label class="form-check-label" for="result_receive">TOEFL/IELTS/PTE/DET Waiver</label><br>
                            <div class="col-lg-12">
                                <div class="form-check ">
                                    <input class="form-check-input "  type="radio" name="ielts_waiver"  value="1" >
                                    <label class="form-check-label" for="ielts_waiver">Yes</label>
                                </div>
                                <div class="form-check ">
                                    <input class="form-check-input" id="ielts_waiver" type="radio" name="ielts_waiver"  value="0" >
                                    <label class="form-check-label" for="ielts_waiver">No</label>
                                </div>
                            </div>
                            <div class="row " >
                                <div class="col-12 mt-2">
                                    <div class="form-floating">
                                        <select class="form-control eng_prof_level" name="type" id="lead-type" placeholder="Exam Type">
                                            <option value="">--Select--</option>
                                            @foreach ($eng_prof_level as $item)
                                              <option value="{{$item->name}}">{{$item->name}}</option>
                                            @endforeach
                                        </select>
                                        <label for="lead-name" class="form-label">Exam Type</label>
                                        <span class="text-danger type"></span>
                                    </div>
                                </div>
                                <input type="hidden" name="eng_prof_level_score" value="" id="eng_prof_level_score">
                                <div class="col-12 mt-2">
                                    <div class="form-floating">
                                        <input id="lead-exam_date" name="exam_date" type="date" class="form-control " placeholder="Date of Exam" autocomplete="exam_date" value="">
                                        <label for="lead-name" class="form-label">Exam Date</label>
                                        <span class="text-danger exam_date"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-listening_score" name="listening_score" type="number" class="form-control eng_prof_score" placeholder="Listening" autocomplete="listening_score" value="">
                                        <label for="lead-name" class="form-label">Listening</label>
                                        <span class="text-danger listening_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-writing_score" name="writing_score" type="number" class="form-control eng_prof_score" placeholder="Writing" autocomplete="writing_score" value="">
                                        <label for="lead-name" class="form-label">Writing</label>
                                        <span class="text-danger writing_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-reading_score" name="reading_score" type="number" class="form-control eng_prof_score" placeholder="Reading" autocomplete="reading_score" value="">
                                        <label for="lead-name" class="form-label">Reading</label>
                                        <span class="text-danger reading_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-speaking_score" name="speaking_score" type="number" class="form-control eng_prof_score" placeholder="Speaking" autocomplete="speaking_score" value="">
                                        <label for="lead-name" class="form-label">Speaking</label>
                                        <span class="text-danger speaking_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-average_score" name="average_score" type="number" class="form-control eng_prof_score" placeholder="Average" autocomplete="average_score" value="">
                                        <label for="lead-name" class="form-label">Average</label>
                                        <span class="text-danger average_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-total_score" name="total_score" type="number" class="form-control " placeholder="Total Score" autocomplete="total_score" value="">
                                        <label for="lead-name" class="form-label">Total Score</label>
                                        <span class="text-danger total_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-exam_document" name="exam_document" type="file" class="form-control eng_prof_score" placeholder="Average" autocomplete="exam_document" value="">
                                        <label for="lead-name" class="form-label">Exam Document</label>
                                        <span class="text-danger exam_document"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 ielts_waiver_details" style="display: none">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox"  name="english_marks_check" value="1">
                                        <label class="form-check-label" for="checkbox12"> 12th English Marks </label>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 ielts_waiver_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="input_moi" name="english_marks"  type="number" class="form-control" placeholder="Out of 100" >
                                        <span class="text-danger english_marks"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 ielts_waiver_details" style="display: none">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox"  name="moi" value="1">
                                        <label class="form-check-label" for="moi"> Medium of Instruction (MOI)</label>
                                    </div>
                                </div>
                            </div>
                        </form>
                        <div class="col-md-12"><button type="button"
                            class="btn btn-info  py-6 testscore">Submit</button></div>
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
                <a data-bs-dismiss="offcanvas" aria-label="Close">
                    <img src="{{ url('assets/img/close.png') }}" alt="Close Icon">
                </a>
            </div>
        </div>
        <div class="offcanvas-body">
            <div class="row">
                <div class="card-stretch-full">
                    <div class="row g-4">
                        <form id="testscoreedit">
                            <label class="form-check-label" for="eng_prof_level_result">Result Receive</label><br>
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
                                        <label for="lead-name" class="form-label">Exam Type</label>
                                        <span class="text-danger type"></span>
                                    </div>
                                </div>
                                <input type="hidden" name="eng_prof_level_score_edit" value="" id="eng_prof_level_score_edit">
                                <input type="hidden" name="update_test_score" value="update_test_score" >
                                <input type="hidden" name="test_score_id" id="test_score_id" >
                                <div class="col-12 mt-2">
                                    <div class="form-floating">
                                        <input id="lead_exam_date_edit" name="exam_date_edit" type="date" class="form-control" placeholder="Date of Exam" autocomplete="exam_date" value="">
                                        <label for="lead-name" class="form-label">Exam Date</label>
                                        <span class="text-danger exam_date"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details_edit" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead_listening_score_edit" name="listening_score_edit" type="number" class="form-control eng_prof_score_edit" placeholder="Listening" autocomplete="listening_score" value="">
                                        <label for="lead-name" class="form-label">Listening</label>
                                        <span class="text-danger listening_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details_edit" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead_writing_score_edit" name="writing_score_edit" type="number" class="form-control eng_prof_score_edit" placeholder="Writing" autocomplete="writing_score" value="">
                                        <label for="lead-name" class="form-label">Writing</label>
                                        <span class="text-danger writing_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details_edit" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-reading_score_edit" name="reading_score_edit" type="number" class="form-control eng_prof_score_edit" placeholder="Reading" autocomplete="reading_score" value="">
                                        <label for="lead-name" class="form-label">Reading</label>
                                        <span class="text-danger reading_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details_edit" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead_speaking_score_edit" name="speaking_score_edit" type="number" class="form-control eng_prof_score_edit" placeholder="Speaking" autocomplete="speaking_score" value="">
                                        <label for="lead-name" class="form-label">Speaking</label>
                                        <span class="text-danger speaking_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details_edit" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead_average_score_edit" name="average_score_edit" type="number" class="form-control eng_prof_score_edit" placeholder="Average" autocomplete="average_score" value="">
                                        <label for="lead-name" class="form-label">Average</label>
                                        <span class="text-danger average_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead-total_score_edit" name="total_score_edit" type="number" class="form-control " placeholder="Total Score" autocomplete="total_score" value="">
                                        <label for="lead-name" class="form-label">Total Score</label>
                                        <span class="text-danger total_score"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 eng_prof_level_details_edit" style="display: none">
                                    <div class="form-floating">
                                        <input id="lead_exam_document_edit" name="exam_document_edit" type="file" class="form-control eng_prof_score_edit" placeholder="Average" autocomplete="exam_document" value="">
                                        <label for="lead-name" class="form-label">Exam Document</label>
                                        <span class="text-danger exam_document"></span>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 ielts_waiver_details" style="display: none">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="english_marks_check" name="english_marks_check" value="1">
                                        <label class="form-check-label" for="checkbox12"> 12th English Marks </label>
                                    </div>
                                </div>
                                <div class="col-12 mt-2 ielts_waiver_details" style="display: none">
                                    <div class="form-floating">
                                        <input  name="english_marks" type="number" id="english_marks" class="form-control" placeholder="Out of 100" >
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
                            class="btn btn-info  py-6 testscore_edit">Submit</button></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
<script src="{{ asset('assets/js/student-education.js') }}?v={{ filemtime(public_path('assets/js/student-education.js')) }}"></script>
<script>
    window.initStudentEducation(document.querySelector('[data-education-editor]'));
</script>
<script>
    $(function () {
        const attendedFrom = document.getElementById('attended_from');
        const attendedTo = document.getElementById('attended_to');
        attendedFrom.addEventListener('change', function () {
            if (attendedFrom.value) {
                attendedTo.min = attendedFrom.value;
            } else {
                attendedTo.removeAttribute('min');
            }
        });
        attendedTo.addEventListener('change', function () {
            if (attendedTo.value < attendedFrom.value) {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: 'The "Attended To" date cannot be earlier than the "Attended From" date.',
                });
                attendedTo.value = '';
            }
        });
    });
</script>
<script src="{{ asset('assets/plugins/sweetalert/sweetalert2.all.min.js') }}"></script>
<script>
    $(function () {
          const gradingSchemeSelect = document.getElementById('grading_scheme_id');
          const gradingInput = document.getElementById('lead-grading_number');

          gradingSchemeSelect.addEventListener('change', function () {
              validateInput();
          });
          gradingInput.addEventListener('input', function () {
              validateInput();
          });
          function extractMaxGrade(value) {
              const match = value.match(/(\d+)$/);
              return match ? parseInt(match[0], 10) : null;
          }

          function validateInput() {
              const selectedOption = gradingSchemeSelect.options[gradingSchemeSelect.selectedIndex];
              const selectedScheme = selectedOption.getAttribute('grading-data');
              if(selectedScheme == 'other'){
                $('#max_score').show();
              }else{
                $('#max_score').hide();
              }
              const inputValue = gradingInput.value;
              if (selectedScheme && inputValue !== '') {
                  const maxGrade = extractMaxGrade(selectedScheme);
                  if (maxGrade && inputValue > maxGrade) {
                      gradingInput.classList.add('is-invalid');
                      $('#grading_input_error').show();
                  } else {
                      gradingInput.classList.remove('is-invalid');
                      $('#grading_input_error').hide();
                  }
              } else {
                  gradingInput.classList.remove('is-invalid');
                  $('#grading_input_error').hide();
              }
          }
          validateInput();
    });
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
    function studypermit(value) {
        var visaDetails = document.getElementsByClassName('study_permit');
        if (value == '1') {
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
        };
        $(selector).on('change', syncPassport);
        syncPassport();
    });
</script>
    <script>
        $(document).ready(function() {
            var assetBaseUrl = "{{ asset('') }}/";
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
                    $('.province_id').empty();
                    if ($.isEmptyObject(data)) {
                        $('.province_id').append('<option value="">No records found</option>');
                    } else {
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
                    const date = score.exam_date || score.date_of_exam;
                    const detail = [
                        date, score.result_receive == 0 ? 'Result awaited' : null,
                        score.total_score != null ? 'Total ' + score.total_score : null,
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
                                Swal.fire('Deleted!', 'Test Score has been deleted.', 'success');
                                student_test_score();
                            });
                    }
                });
            });
            @php($initialScores = $test_score->concat(collect([$additional_qualification, $gmat])->filter())->values())
            renderTestScores(@json($initialScores));
            $('[data-retry-tests]').on('click', student_test_score);
            $('.education_level_id').change(function() {
                var program_level_id = $(this).val();
                var student_id = $('.last_attended').attr('student-id');
                setupCSRF();
                $.get(`{{ route('student.fetch-documents') }}?program_level_id=${program_level_id}&student_id=${student_id}`, function(data) {
                    $('.school-attended').empty();
                    $('.program_sub_level').empty();
                    $('#lead-visa_document_type').empty();
                    data.documents.forEach(function(doc) {
                        $('#lead-visa_document_type').append(`<option value="${doc.id}">${doc.name}</option>`);
                        var isChecked = data.school_attended.includes(String(doc.id)) ? 'checked' : '';
                        $('.school-attended').append(`
                            <div class="form-check">
                                <input class="form-check-input already_filled_data" ${isChecked} name="education_level_id[]" disabled type="checkbox" id="education_level_id_${doc.id}" value="${doc.id}">
                                <label class="form-check-label" for="education_level_id_${doc.id}">${doc.name}</label>
                            </div>`);
                    });
                    data.program_sublevel.forEach(function(sublevel) {
                        var isChecked = data.selected_program_sublevel.includes(String(sublevel.id)) ? 'checked' : '';
                        $('.program_sub_level').append(`
                            <div class="form-check">
                                <input class="form-check-input already_filled_data" ${isChecked} name="program_sub_level[]"  type="checkbox" id="program_sublevel_id_${sublevel.id}" value="${sublevel.id}">
                                <label class="form-check-label" for="program_sublevel_id_${sublevel.id}">${sublevel.name}</label>
                            </div>`);
                    });
                });
            });
            function school_data(){
                var program_level_id = $('.education_level_id').val();
                var student_id = $('.last_attended').attr('student-id');

                const staticOptions = [
    { value: "passport", name: "Passport (front & back)" },
    { value: "english_scorecard", name: "English test scorecard / MOI" },
    { value: "provisional_final_degree", name: "Provisional/Final Degree Certificate" },
    { value: "consolidated_marksheets", name: "Consolidated Mark Sheets" },
    { value: "statement_of_purpose", name: "Statement of Purpose/Essay" },
    { value: "application_form", name: "Application Form" },
    { value: "cv", name: "CV" },
    { value: "letter_of_recommendation", name: "Letter of Recommendation" },
    { value: "work_experience_letter", name: "Work Experience Letter" },
    { value: "online_submission_confirmation", name: "Online Submission Confirmation Page" },
    { value: "portfolio", name: "Portfolio" },
    { value: "power_of_attorney", name: "Power of Attorney" },
    { value: "additional_documents", name: "Additional Documents" }
];
                const type = $('#lead-visa_document_type');
                type.empty().append(new Option('Choose document type', ''));
                staticOptions.forEach(option => type.append(new Option(option.name, option.value)));
                if(program_level_id){
                    $.get(`{{ route('student.fetch-documents') }}?program_level_id=${program_level_id}&student_id=${student_id}`, function(data) {
                        $('.school-attended, .program_sub_level, #lead-visa_document_type').empty();
                        $.each(staticOptions, function(index, option) {
    $('#lead-visa_document_type').append(`<option value="${option.value}">${option.name}</option>`);
});
                        data.documents.forEach(function(doc) {
                            $('#lead-visa_document_type').append(`<option value="${doc.name}">${doc.name}</option>`);
                            var isChecked = data.school_attended.includes(String(doc.id)) ? 'checked' : '';
                            $('.school-attended').append(`
                                <div class="form-check">
                                    <input class="form-check-input already_filled_data" ${isChecked} name="education_level_id[]" disabled type="checkbox" id="education_level_id_${doc.id}" value="${doc.id}">
                                    <label class="form-check-label" for="education_level_id_${doc.id}">${doc.name}</label>
                                </div>`);
                        });
                        data.program_sublevel.forEach(function(sublevel) {
                            var isChecked = data.selected_program_sublevel.includes(String(sublevel.id)) ? 'checked' : '';
                            $('.program_sub_level').append(`
                                <div class="form-check">
                                    <input class="form-check-input already_filled_data" ${isChecked} name="program_sub_level[]"  type="checkbox" id="program_sublevel_id_${sublevel.id}" value="${sublevel.id}">
                                    <label class="form-check-label" for="program_sublevel_id_${sublevel.id}">${sublevel.name}</label>
                                </div>`);
                        });
                    });
                }
            }
            function checkEducationAttended(){
                school_data();
                let checkedCount = $('.school-attended input[type="checkbox"]:checked').length;
                $.get(`{{ route('student.check-education-attended') }}?program_level_id=${$('.education_level_id').val()}&checkedCount=${checkedCount}`, (r) => {
                    $('.school').toggleClass('disabled', r.document == 0 || !r.status);
                });
            }
            $('.education_data').click(checkEducationAttended);
            function lead_education_level_id() {
                var program_level_id = $('.education_level_id').val();
                setupCSRF();
                $.get(`{{ route('student.fetch-documents') }}?program_level_id=${program_level_id}`, function(data) {
                    var optionsHtml = `<option>--Select Document--</option>`;
                    $.each(data.documents, function(key, value) {
                        var disabled = data.disabled_education_history.includes(String(value.id)) ? 'disabled' : '';
                        optionsHtml += `<option ${disabled} value="${value.id}">${value.name}</option>`;
                    });
                    $('.lead_documents_id').html(optionsHtml);
                    $('#myForm')[0].reset();
                });
            }
            $('.last_attended_school').on('click', lead_education_level_id);
            // $('.selected-country, .education_level_id').change(function() {
            //     var country_id = $('.selected-country').val();
            //     var education_level_id = $('.education_level_id').val();
            //     fetchData(country_id, education_level_id);
            // });
            // function fetchData(country_id, education_level_id) {
            //     setupCSRF();
            //     $.ajax({
            //         url: '{{ route('grading-scheme-list') }}',
            //         method: 'Post',
            //         data: {
            //             country_id: country_id,
            //             education_level_id: education_level_id
            //         },
            //         success: function(response) {
            //             var optionsHtml = '<option value="">-- Select --</option>';
            //             $.each(response.data, function(index, item) {
            //                 optionsHtml += '<option value="' + item.id + '">' + item.name +
            //                     '</option>';
            //             });
            //             $('.grading-scheme').html(optionsHtml);
            //         },
            //         error: function(xhr, status, error) {
            //             console.error(error);
            //         }
            //     });
            // }
            const stepOrder = { step1: 1, step2: 2, step3: 6, step4: 3, step5: 5, step6: 4 };
            const showStep = oldId => bootstrap.Tab.getOrCreateInstance(document.getElementById('step' + oldId + '-tab')).show();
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
                this.scrollIntoView({ block: 'nearest', inline: 'nearest' });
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
            function deleteDocument(id) {
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!'
                }).then(({ isConfirmed }) => {
                    if (isConfirmed) {
                        setupCSRF();
                        $.get("{{ route('delete-student-document') }}", { id }, () => {
                            Swal.fire('Deleted!', 'Document has been deleted.', 'success');
                            refreshDocuments();
                        }).fail(() => Swal.fire('Could not delete', 'Please try again.', 'error'));
                    }
                });
            }
            let documentRequest;
            function documents_list() {
                if (documentRequest) return documentRequest;
                const list = $('.documents-data');
                const error = $('[data-document-load-error]').prop('hidden', true);
                list.attr('aria-busy', 'true');
                setupCSRF();
                documentRequest = $.get("{{ route('get-student-document') }}").done(response => {
                    list.empty();
                    const documents = response.student_documents_data.concat(response.documents);
                    const categories = @json(\App\Support\StudentDocumentUploads::CATEGORIES);
                    const allCards = [...document.querySelectorAll('[data-education-card]')];
                    for (const card of allCards) {
                        const aliases = JSON.parse(card.dataset.certificateTypes);
                        const saved = documents.find(file => aliases.includes(String(file.document_type)) && file.view_url);
                        const view = card.querySelector('[data-certificate-link]');
                        const remove = card.querySelector('[data-certificate-delete]');
                        view.hidden = !saved;
                        remove.hidden = !saved;
                        if (saved) {
                            view.href = saved.view_url;
                            remove.dataset.id = saved.id;
                        }
                    }
                    const cards = allCards.filter(card => !card.hidden);
                    const certificates = cards.map(card => ({
                        title: card.dataset.cardTitle,
                        present: !card.querySelector('[data-certificate-link]').hidden,
                    }));
                    let missing = certificates.filter(entry => !entry.present).length;
                    const rendered = new Set();
                    for (const [key, [label, limit, aliases]] of Object.entries(categories)) {
                        const files = documents.filter(file => [key, ...aliases].includes(String(file.document_type)));
                        const required = ['passport', 'english_scorecard', 'statement_of_purpose'].includes(key);
                        const legacyPassport = key === 'passport' && @json((bool) ($about_student->passport_document ?? false));
                        const present = files.length > 0 || legacyPassport;
                        if (required && !present) missing++;
                        const row = $('<div class="dr">').addClass(present ? 'has' : 'no');
                        row.append($('<span class="ic" aria-hidden="true">').text(present ? '✓' : required ? '!' : '·'));
                        row.append($('<div>').append($('<div class="t">').text(label),
                            $('<div class="m">').text(required ? (present ? 'Required · uploaded' : 'Required · missing') : 'Up to ' + limit)));
                        const actions = $('<div class="a">');
                        actions.append($('<button type="button" class="btn sm">').text(present && limit === 1 ? 'Replace' : 'Upload').on('click', () => {
                            const select = document.getElementById('lead-visa_document_type');
                            select.value = key;
                            select.dispatchEvent(new Event('change'));
                            document.getElementById(key === 'additional_documents' ? 'document-label' : 'lead-document').focus();
                        }));
                        row.append(actions);
                        const items = $('<div class="files">');
                        for (const file of files) {
                            rendered.add(file.id);
                            items.append(documentRow(file));
                        }
                        if (files.length) row.append(items);
                        list.append(row);
                    }
                    const remaining = documents.filter(file => !rendered.has(file.id));
                    if (remaining.length) {
                        list.append($('<h3>').text('Education certificates and other saved files'));
                        for (const file of remaining) list.append(documentRow(file));
                    }
                    const status = document.querySelector('[data-required-document-count]');
                    status.textContent = missing ? missing + ' required document' + (missing === 1 ? '' : 's') + ' still missing.' : 'All required documents uploaded.';
                    status.hidden = false;
                    status.classList.toggle('n-warn', missing > 0);
                    status.classList.toggle('n-ok', missing === 0);
                    document.querySelector('[data-certificate-summary]').textContent = certificates.map(entry =>
                        entry.title + (entry.present ? ' ✓' : ' · missing')).join(' · ') || 'Choose your highest education first.';
                }).fail(() => error.prop('hidden', false)).always(() => {
                    documentRequest = null;
                    list.removeAttr('aria-busy');
                });
                return documentRequest;
            }

            function documentRow(file) {
                const row = $('<div class="file">').append($('<span>').text(
                    file.doc_label || file.image_name || file.name || 'Saved document'
                ));
                if (file.view_url) {
                    row.append($('<a class="btn sm" target="_blank" rel="noopener">').attr('href', file.view_url).text('View'));
                } else {
                    row.append($('<span class="miss">').text('File unavailable'));
                }
                return row.append($('<button type="button" class="btn sm danger delete-document">').attr('data-id', file.id).text('Delete'));
            }
            function refreshDocuments() {
                if (documentRequest) {
                    documentRequest.always(documents_list);
                } else {
                    documents_list();
                }
            }

            $('[data-student-page="student-edit"]').on('click', '.delete-document', function(event) {
                event.preventDefault();
                deleteDocument(this.dataset.id);
            });
            $('[data-retry-documents]').on('click', documents_list);
            $('#step6-tab').on('shown.bs.tab', documents_list);
            if (requestedTab === 6) documents_list();
            $('.next').on('click', function(event) {
                event.preventDefault();
                if (this.classList.contains('disabled')) return;
                var spinner = this.querySelector('.spinner-grow');
                spinner.classList.remove('d-none');
                $('.next').addClass('disabled');
                var activeTab = document.querySelector('.tab-pane.fade.show.active');
                var activeForm = activeTab.querySelector('form');
                const summary = activeForm.querySelector('[data-step-errors]');
                if (summary) summary.hidden = true;
                for (const message of activeForm.querySelectorAll('span.text-danger')) message.textContent = '';
                for (const field of activeForm.querySelectorAll('[aria-invalid="true"]')) field.removeAttribute('aria-invalid');
                var formData = new FormData(activeForm);
                formData.append('subject_input', $('#lead-subject_input').val());
                setupCSRF();
                $.ajax({
                    url: '{{route('student/student-store')}}',
                    type: 'post',
                    data: formData,
                    headers: { Accept: 'application/json' },
                    contentType: false,
                    processData: false
                }).done(response => {
                    if (response.status) {
                        Swal.fire({
                            title: 'Success',
                            text: response.success,
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                    spinner.classList.add('d-none');
                    $('.next').removeClass('disabled');
                    activeForm.dispatchEvent(new Event('student-form-saved', { bubbles: true }));
                    if (!this.hasAttribute('data-save-only')) handleNext();
                }).fail(xhr => {
                    spinner.classList.add('d-none');
                    $('.next').removeClass('disabled');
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
                    first?.focus();
                });
            });
            function get_school_attendend(){
                var student_id = $('.last_attended').attr('student-id');
                $.get(`{{ route('student.get-school-attendaned') }}?student_id=${student_id}`, function(response) {
                    $('.last-attended-school').empty();
                    response.school_attendend.forEach((data,i)=> {
                        $('.last-attended-school').append(`
                            <tr>
                                <td>${i+1}</td>
                                <td>${data.documents?.name ?? null}</td>
                                <td>${data.student?.first_name ?? null}</td>
                                <td>${data.primary_language ?? null}</td>
                                <td>${data.attended_from ?? null}</td>
                                <td>${data.attended_to ?? null}</td>
                                <td>${data.degree_awarded ?? null}</td>
                                <td>${data.degree_awarded_on ?? null}</td>
                                <td>${data.country?.name ?? null}</td>
                                <td>${data.province?.name ?? null}</td>
                                <td>${data.city ?? null}</td>
                                <td>${data.address ?? null}</td>
                                <td>${data.postal_zip ?? null}</td>
                                <td>${data.grading_scheme_id ?? null}</td>
                                <td>${data.grading_average ?? null}</td>
                                <td>
                                    <div class="last_attended" data-tour="search"
                                        data-bs-toggle="offcanvas" data-bs-target="#viewlead"
                                        aria-controls="viewlead"
                                        student-id="${data.id}">
                                            <i class="las la-pen"></i>
                                    </div>
                                </td>
                                <td><a href="javascript:void(0)" class="text-danger delete-attendance" data-id="${data.id}"><i class="fa-solid fa-trash"></i></a></td>
                            </tr>
                        `);
                    });
                    checkEducationAttended();
                });
            }
            get_school_attendend();
            $('.education_level_id').change(function() {
                $.post('{{ url('admin/check-student-attendend') }}', {
                    'program_level_id': $(this).val(),
                    'student_id': $('.last_attended').attr('student-id')
                }, function(response) {
                    response.success ? get_school_attendend() : $('.last-attended-school').empty();
                });
            });
            $('[data-student-page="student-edit"]').on('click', '.last_attended', function(event){
                event.preventDefault();
                var student_id = $(this).attr('student-id');
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You want to edit this page!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, edit it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        lead_education_level_id_edit();
                        setupCSRF();
                        $.ajax({
                            url: '{{ url('student/get-student-attendence')}}/'+student_id,
                            type: 'GET',
                            success: function(response){
                                console.log(response.school_attended);
                                var selectedValues = response.school_attended?.documents;
                                if (!Array.isArray(selectedValues)) {
                                    selectedValues = selectedValues ? [selectedValues] : [];
                                }
                                selectedValues.forEach(function(value) {
                                    $('.lead_documents_id option[value="' + value + '"]').prop('disabled', false);
                                });
                                $('.lead_documents_id').val(selectedValues);
                                $('#institue_name').val(response.school_attended?.name);
                                $('#primary_language').val(response.school_attended?.primary_language);
                                $('#attended_from').val(response.school_attended?.attended_from);
                                $('#attended_to').val(response.school_attended?.attended_to);
                                $('#degree_awarded').val(response.school_attended?.degree_awarded);
                                $('#degree_awarded_on').val(response.school_attended?.degree_awarded_on);
                                $('#country_id').val(response.school_attended?.country_id);
                                fetchStates(response.school_attended?.country_id);
                                $('#province_id').val(response.school_attended?.province_id);
                                $('#postal_zip').val(response.school_attended?.postal_zip);
                                $('#city').val(response.school_attended?.city);
                                $('#address').val(response.school_attended?.address);
                                $('#grading_scheme_id').val(response.school_attended?.grading_scheme_id);
                                $('#lead-grading_number').val(response.school_attended?.grading_average);
                            }
                        });
                    }
                })
            });
            function lead_education_level_id_edit(){
                $.get(`{{ route('student.fetch-documents') }}?program_level_id=${$('.education_level_id').val()}`, function({documents}) {
                    $('.lead_documents_id').html(`<option disabled>--Select Document--</option>${documents.map(({id, name}) => `<option value="${id}">${name}</option>`).join('')}`);
                });
            }
            $('[data-student-page="student-edit"]').on('click', '.delete-attendance', function(){
                var id = $(this).data('id');
                Swal.fire({
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        school_data();
                        setupCSRF();
                        $.ajax({
                            url: '{{ url('student/delete-student-attendence')}}/'+id,
                            type: 'GET',
                            success: function(response){
                                Swal.fire(
                                    'Deleted!',
                                    'Schools Attended deleted successfully.',
                                    'success'
                                );
                                get_school_attendend();
                                lead_education_level_id();
                                checkEducationAttended();
                            }
                        });
                    }
                })
            });
            $('.last_attendence').on('click', function(event) {
                var document_id =$('.lead_documents_id').val();
                var program_level_id = $('.education_level_id').val();
                if(!document_id){
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops...',
                        text: 'Please Select Document  level'
                    });
                    return false;
                }
                var spinner = this.querySelector('.spinner-grow');
                spinner.classList.remove('d-none');
                var student_id = $('.last_attended').attr('student-id');
                var formData = $('#myForm').serialize();
                formData += '&student_id=' + student_id + '&program_level_id=' + program_level_id;
                setupCSRF();
                $('.last_attendence').addClass('disabled');
                $.ajax({
                    url: '{{ route('update-attended-school') }}',
                    type: 'post',
                    data: formData,
                    success: function(response) {
                        spinner.classList.add('d-none');
                        school_data();
                        if (response.status) {
                            Swal.fire(
                                'Updated!',
                                response.success,
                                'success'
                            );
                            // setTimeout(() => {
                            //     location.reload();
                            // }, 1000);
                        }
                        get_school_attendend();
                        lead_education_level_id();
                        $('.last_attendence').removeClass('disabled');
                        $('#myForm')[0].reset();
                    },
                    error: function(xhr) {
                        $('.last_attendence').removeClass('disabled');
                        spinner.classList.add('d-none');
                        lead_education_level_id();
                        var response = JSON.parse(xhr.responseText);
                        Swal.fire({
                            icon: 'error',
                            title: 'Oops...',
                            text: response.message
                        });
                    }
                });
            });
            const testStep = document.getElementById('step4');
            const panelIds = ['gre_exam', 'gmat', 'testscrores', 'testscroresedit'];
            for (const id of panelIds) {
                const panel = document.getElementById(id);
                panel.className = 'panel mt-3';
                panel.hidden = true;
                panel.removeAttribute('tabindex');
                panel.querySelector('[data-bs-dismiss="offcanvas"]')?.addEventListener('click', event => {
                    event.preventDefault();
                    panel.hidden = true;
                });
                testStep.append(panel);
            }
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
                    button.addClass('disabled');
                    showTestErrors(form);
                    setupCSRF();
                    $.ajax({
                        url, type: 'POST', data: new FormData(form),
                        headers: { Accept: 'application/json' },
                        processData: false, contentType: false,
                    }).done(() => {
                        form.dispatchEvent(new Event('student-form-saved', { bubbles: true }));
                        student_test_score();
                        form.closest('.panel').hidden = true;
                        if (id === 'testscore') form.reset();
                    }).fail(xhr => showTestErrors(form, xhr))
                      .always(() => button.removeClass('disabled'));
                });
            }

            $('[data-student-page="student-edit"]').on('click', '.test-score-edit', function(){
                var id = $(this).data('id');
                $.ajax({
                    url: '{{ url('student/edit-test-score')}}/'+id,
                    type: 'GET',
                    success: function(response){
                        $('#lead_type_edit').html('<option value="'+response.type+'">'+response.type+'</option>');
                        $('#lead_exam_date_edit').val(response.exam_date);
                        $('#lead_listening_score_edit').val(response.listening_score);
                        $('#lead_writing_score_edit').val(response.writing_score);
                        $('#lead-reading_score_edit').val(response.reading_score);
                        $('#lead_speaking_score_edit').val(response.speaking_score);
                        $('#lead_average_score_edit').val(response.average_score);
                        $('#lead-total_score_edit').val(response.total_score);
                        $('#test_score_id').val(response.id).change();
                        if (response.english_marks_check == 1) {
                            $('#english_marks_check').prop('checked', true);
                        } else {
                            $('#english_marks_check').prop('checked', false);
                        }
                        if (response.moi == 1) {
                            $('#moi').prop('checked', true);
                        } else {
                            $('#moi').prop('checked', false);
                        }
                        $('#english_marks').val(response.english_marks);
                        if (response.ielts_waiver == 1) {
                            $('#ielts_waiver1_edit').prop('checked', true);
                            $('#ielts_waiver0_edit').prop('checked', false);
                            $('.eng_prof_level_details_edit').hide();
                            $('.ielts_waiver_details').show();
                        } else if (response.ielts_waiver == 0) {
                            $('#ielts_waiver_edit').prop('checked', true);
                            $('#ielts_waiver1_edit').prop('checked', false);
                            $('.eng_prof_level_details_edit').show();
                            $('.ielts_waiver_details').hide();
                        }
                        if (response.eng_prof_level_result == 1) {
                            $('#eng_prof_level_result1_edit').prop('checked', true);
                            $('#eng_prof_level_result0_edit').prop('checked', false);
                            $('.eng_prof_level_details_edit').show();
                        } else if (response.ielts_waiver == 0) {
                            $('#eng_prof_level_result0_edit').prop('checked', true);
                            $('#eng_prof_level_result1_edit').prop('checked', false);
                            $('.eng_prof_level_details_edit').show();
                        }
                    }
                });
            });

            const documentForm = document.getElementById('document');
            const documentType = documentForm.elements.visa_document_type;
            const documentLabel = documentForm.querySelector('[data-document-label]');
            const documentErrors = documentForm.querySelector('[data-document-errors]');
            const documentFile = document.getElementById('lead-document');
            const syncDocumentType = () => {
                documentLabel.hidden = documentType.value !== 'additional_documents';
                documentLabel.querySelector('input').required = !documentLabel.hidden;
            };
            documentType.addEventListener('change', syncDocumentType);
            $('.documentForm').on('click', function(event) {
                event.preventDefault();
                const button = $(this);
                if (button.hasClass('disabled')) return;
                button.addClass('disabled');
                documentErrors.hidden = true;
                documentForm.querySelectorAll('[data-document-field]').forEach(node => node.textContent = '');
                documentFile.removeAttribute('aria-invalid');
                documentType.removeAttribute('aria-invalid');
                documentForm.elements.doc_label.removeAttribute('aria-invalid');
                setupCSRF();
                $.ajax({
                    url: '{{ route('student/student-store') }}',
                    type: 'POST',
                    data: new FormData(documentForm),
                    headers: { Accept: 'application/json' },
                    processData: false,
                    contentType: false,
                }).done(() => {
                    documentFile.value = '';
                    documentForm.elements.doc_label.value = '';
                    documentForm.dispatchEvent(new Event('student-form-saved', { bubbles: true }));
                    refreshDocuments();
                    Swal.fire('Saved', 'Document uploaded', 'success');
                }).fail(xhr => {
                    const errors = xhr.responseJSON?.errors || {};
                    documentErrors.textContent = xhr.status === 419
                        ? 'Your session expired, please log in again.'
                        : Object.values(errors).flat().join(' ') || (xhr.status === 0
                            ? "Couldn't save, check your connection. Select Upload to retry."
                            : "Couldn't upload this document. Please try again.");
                    documentErrors.hidden = false;
                    for (const field of documentForm.querySelectorAll('[data-document-field]')) {
                        const key = Object.keys(errors).find(name => name.split('.')[0] === field.dataset.documentField);
                        if (key) field.textContent = errors[key][0];
                    }
                    const invalid = errors.doc_label ? documentForm.elements.doc_label
                        : errors.visa_document_type ? documentType : documentFile;
                    invalid.setAttribute('aria-invalid', 'true');
                    invalid.focus();
                }).always(() => button.removeClass('disabled'));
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
            toggleDetails('ielts_waiver', 'ielts_waiver', 'eng_prof_level_details');
            toggleDetails('eng_prof_level_result', 'eng_prof_level_result1', 'eng_prof_level_details');
            toggleDetails('eng_prof_level_result_edit', 'eng_prof_level_result1_edit', 'eng_prof_level_details_edit');
            toggleDetails('ielts_waiver_edit', 'ielts_waiver_edit', 'eng_prof_level_details_edit');
            $('input[name="eng_prof_level_result"], input[name="ielts_waiver"]').on('change', function () {
                var engProfValue = $('input[name="eng_prof_level_result"]:checked').val();
                var ieltsWaiverValue = $('input[name="ielts_waiver"]:checked').val();
                if (engProfValue == 1 && ieltsWaiverValue == 1) {
                    $(this).attr('name') === 'eng_prof_level_result'
                        ? $('input[name="ielts_waiver"][value="0"]').prop('checked', true)
                        : $('input[name="eng_prof_level_result"][value="0"]').prop('checked', true);
                    }
                var engProfValue = $('input[name="eng_prof_level_result"]:checked').val();
                var ieltsWaiverValue = $('input[name="ielts_waiver"]:checked').val();
                if (ieltsWaiverValue == 1) {
                    $('.ielts_waiver_details').show();
                    $('.ielts_waiver_details').removeClass('d-none');
                } else {
                    $('.ielts_waiver_details').hide();
                    $('.ielts_waiver_details').addClass('d-none');
                }
                if (engProfValue == 1) {
                    $('.ielts_waiver_details').addClass('d-none');
                    $('.ielts_waiver_details').hide();
                } else {
                    $('.ielts_waiver_details').show();
                }

            });
            $('input[name="eng_prof_level_result_edit"], input[name="ielts_waiver_edit"]').on('change', function () {
                var engProfValue = $('input[name="ielts_waiver_edit"]:checked').val();
                var ieltsWaiverValue = $('input[name="eng_prof_level_result_edit"]:checked').val();
                if (engProfValue == 1 && ieltsWaiverValue == 1) {
                    $(this).attr('name') === 'eng_prof_level_result_edit'
                        ? $('input[name="ielts_waiver_edit"][value="0"]').prop('checked', true)
                        : $('input[name="eng_prof_level_result_edit"][value="0"]').prop('checked', true);
                }
                var engProfValue = $('input[name="ielts_waiver_edit"]:checked').val();
                var ieltsWaiverValue = $('input[name="eng_prof_level_result_edit"]:checked').val();
                if (ieltsWaiverValue == 1) {
                    $('.ielts_waiver_details').hide();
                    $('.ielts_waiver_details').addClass('d-none');
                } else if(ieltsWaiverValue == 0) {
                    $('.ielts_waiver_details').show();
                    $('.ielts_waiver_details').removeClass('d-none');
                }
                if (engProfValue == 1) {
                    $('.ielts_waiver_details').removeClass('d-none');
                    $('.ielts_waiver_details').show();
                } else if(engProfValue == 0) {
                    $('.ielts_waiver_details').hide();
                }
            });
            function syncEnglishFields(form, suffix) {
                const selectedType = form.elements.namedItem('type' + suffix)?.value || '';
                const received = form.elements.namedItem('eng_prof_level_result' + suffix)?.value === '1';
                const waiver = form.elements.namedItem('ielts_waiver' + suffix)?.value === '1';
                const type = form.elements.namedItem('type' + suffix);
                const date = form.elements.namedItem('exam_date' + suffix);
                [type, date].forEach(input => {
                    if (input) $(input.closest('.col-12, .col-6')).toggle(!waiver);
                });
                for (const name of ['listening_score', 'reading_score', 'writing_score', 'speaking_score', 'average_score', 'total_score', 'exam_document']) {
                    const input = form.elements.namedItem(name + suffix);
                    if (!input) continue;
                    const visible = !waiver && received && (selectedType !== 'DET' || name === 'total_score' || name === 'exam_document');
                    $(input.closest('.col-12, .col-6')).toggle(visible);
                    input.disabled = !visible;
                }
            }
            for (const [id, suffix] of [['testscore', ''], ['testscoreedit', '_edit']]) {
                const form = document.getElementById(id);
                form.addEventListener('change', () => syncEnglishFields(form, suffix));
                syncEnglishFields(form, suffix);
            }
        });
    </script>
@endsection
