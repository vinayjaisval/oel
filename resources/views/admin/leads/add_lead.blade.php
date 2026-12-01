@extends('admin.leads.layout')

@section('style')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.12.2/dist/sweetalert2.min.css">
@endsection

@section('main-content')
<div class="oel-leads">
    <main id="add-lead" data-states-url="{{ route('states.get') }}" data-list-url="{{ route('leads-filter') }}">
        <div class="crumb"><a href="{{ route('leads-filter') }}">Lead list</a> / Add lead</div>
        <div class="ph"><h1>Add lead</h1></div>
        <div class="card tb lead-form-card">
            <ol class="steps" aria-label="Form steps">
                <li><button type="button" data-add-step="1" aria-controls="add-lead-step-1" class="cur" aria-current="step"><span class="n">1</span>Personal</button></li>
                <li><button type="button" data-add-step="2" aria-controls="add-lead-step-2" disabled><span class="n">2</span>Basic</button></li>
                <li><button type="button" data-add-step="3" aria-controls="add-lead-step-3" disabled><span class="n">3</span>Education</button></li>
                <li><button type="button" data-add-step="4" aria-controls="add-lead-step-4" disabled><span class="n">4</span>Intake</button></li>
            </ol>
            <form class="lead-form" id="add-lead-step-1" data-step="1" action="{{ route('add-leadData-tab') }}" method="POST" novalidate>
                @csrf
                <input type="hidden" name="tab1" value="tab1">
                <input type="hidden" name="id" value="{{ old('id') }}">
                <div class="g">
                    <div class="fld">
                        <label for="add-lead-source" class="req">Source</label>
                        <select class="inp" id="add-lead-source" name="source" aria-describedby="add-lead-source-error" @error('source') aria-invalid="true" @enderror required>
                            <option value="">-- Select Source --</option>
                            @foreach ($source as $item)
                                <option value="{{$item->name}}" @selected((string) old('source') === (string) $item->name)>{{$item->name}}</option>
                            @endforeach
                        </select>
                        <div class="err" id="add-lead-source-error" data-field-error="source">@error('source'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-lead_status">Lead status</label>
                        <select class="inp" id="add-lead-lead_status" name="lead_status" aria-describedby="add-lead-lead_status-error" @error('lead_status') aria-invalid="true" @enderror>
                            <option value="">-- Lead Status --</option>
                            @foreach ($lead_status as $data)
                                <option value="{{$data->id}}" @selected((string) old('lead_status') === (string) $data->id)>{{$data->name}}</option>
                            @endforeach
                        </select>
                        <div class="err" id="add-lead-lead_status-error" data-field-error="lead_status">@error('lead_status'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-first_name" class="req">First name</label>
                        <input class="inp" id="add-lead-first_name" name="first_name" aria-describedby="add-lead-first_name-error" @error('first_name') aria-invalid="true" @enderror type="text" value="{{ old('first_name') }}" required>
                        <div class="err" id="add-lead-first_name-error" data-field-error="first_name">@error('first_name'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-middle_name">Middle name</label>
                        <input class="inp" id="add-lead-middle_name" name="middle_name" aria-describedby="add-lead-middle_name-error" @error('middle_name') aria-invalid="true" @enderror type="text" value="{{ old('middle_name') }}">
                        <div class="err" id="add-lead-middle_name-error" data-field-error="middle_name">@error('middle_name'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-last_name">Last name</label>
                        <input class="inp" id="add-lead-last_name" name="last_name" aria-describedby="add-lead-last_name-error" @error('last_name') aria-invalid="true" @enderror type="text" value="{{ old('last_name') }}">
                        <div class="err" id="add-lead-last_name-error" data-field-error="last_name">@error('last_name'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-father_name">Father name</label>
                        <input class="inp" id="add-lead-father_name" name="father_name" aria-describedby="add-lead-father_name-error" @error('father_name') aria-invalid="true" @enderror type="text" value="{{ old('father_name') }}">
                        <div class="err" id="add-lead-father_name-error" data-field-error="father_name">@error('father_name'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-email" class="req">Email</label>
                        <input class="inp" id="add-lead-email" name="email" aria-describedby="add-lead-email-error" @error('email') aria-invalid="true" @enderror type="email" value="{{ old('email') }}" required>
                        <div class="err" id="add-lead-email-error" data-field-error="email">@error('email'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-phone_number" class="req">Phone</label>
                        <input class="inp" id="add-lead-phone_number" name="phone_number" aria-describedby="add-lead-phone_number-error" @error('phone_number') aria-invalid="true" @enderror type="tel" value="{{ old('phone_number') }}" inputmode="numeric" maxlength="10" data-digits required>
                        <div class="err" id="add-lead-phone_number-error" data-field-error="phone_number">@error('phone_number'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-phone_number1">Alternate phone</label>
                        <input class="inp" id="add-lead-phone_number1" name="phone_number1" aria-describedby="add-lead-phone_number1-error" @error('phone_number1') aria-invalid="true" @enderror type="tel" value="{{ old('phone_number1') }}" inputmode="numeric" maxlength="10" data-digits>
                        <div class="err" id="add-lead-phone_number1-error" data-field-error="phone_number1">@error('phone_number1'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-dob">Date of birth</label>
                        <input class="inp" id="add-lead-dob" name="dob" aria-describedby="add-lead-dob-error" @error('dob') aria-invalid="true" @enderror type="date" value="{{ old('dob') }}" max="{{ now()->toDateString() }}">
                        <div class="err" id="add-lead-dob-error" data-field-error="dob">@error('dob'){{ $message }}@enderror</div>
                    </div>
                </div>
                <div class="note n-warn" data-form-error role="alert" tabindex="-1" hidden></div>
                <div class="fnav">
                    <button type="button" class="btn" disabled>&larr; Previous</button>
                    <div class="lead-form-actions">
                        <button type="submit" class="btn" data-save-only>Save</button>
                        <button type="submit" class="btn go">Save &amp; continue &rarr;</button>
                    </div>
                </div>
            </form>
            <form class="lead-form" id="add-lead-step-2" data-step="2" action="{{ route('add-leadData-tab') }}" method="POST" novalidate hidden>
                @csrf
                <input type="hidden" name="tab2" value="tab2">
                <input type="hidden" name="id" value="{{ old('id') }}">
                <div class="g">
                    <div class="fld">
                        <label for="add-lead-cand_working">Working type</label>
                        <select class="inp" id="add-lead-cand_working" name="cand_working" aria-describedby="add-lead-cand_working-error" @error('cand_working') aria-invalid="true" @enderror>
                            <option value="">-- Select Candidate Working --</option>
                            <option value="student" @selected((string) old('cand_working') === (string) 'student')>Student </option>
                            <option value="working" @selected((string) old('cand_working') === (string) 'working')>Working </option>
                            <option value="student+working" @selected((string) old('cand_working') === (string) 'student+working')>Student +Working </option>
                        </select>
                        <div class="err" id="add-lead-cand_working-error" data-field-error="cand_working">@error('cand_working'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-caste">Gender</label>
                        <select class="inp" id="add-lead-caste" name="caste" aria-describedby="add-lead-caste-error" @error('caste') aria-invalid="true" @enderror>
                            <option value="">-- Select Gender --</option>
                            @foreach ($castes as $item)
                                <option value="{{$item->id}}" @selected((string) old('caste') === (string) $item->id)>{{$item->name}}</option>
                            @endforeach
                        </select>
                        <div class="err" id="add-lead-caste-error" data-field-error="caste">@error('caste'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-country_id">Country</label>
                        <select class="inp" id="add-lead-country_id" name="country_id" aria-describedby="add-lead-country_id-error" @error('country_id') aria-invalid="true" @enderror>
                            <option value="">-- Select Country  --</option>
                            @foreach ($countries as $item)
                                <option value="{{$item->id}}" @selected((string) old('country_id') === (string) $item->id)>{{$item->name}}</option>
                            @endforeach
                        </select>
                        <div class="err" id="add-lead-country_id-error" data-field-error="country_id">@error('country_id'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-province_id">State / province</label>
                        <select class="inp" id="add-lead-province_id" name="province_id" aria-describedby="add-lead-province_id-error" @error('province_id') aria-invalid="true" @enderror data-selected="{{ old('province_id') }}">
                            <option value="">-State/Provision -</option>
                        </select>
                        <div class="err" id="add-lead-province_id-error" data-field-error="province_id">@error('province_id'){{ $message }}@enderror</div>
                        <div class="err" id="add-lead-states-error" role="alert" hidden>Could not load states. Change the country to try again.</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-zip">PIN code</label>
                        <input class="inp" id="add-lead-zip" name="zip" aria-describedby="add-lead-zip-error" @error('zip') aria-invalid="true" @enderror type="text" value="{{ old('zip') }}" inputmode="numeric" maxlength="6" data-digits>
                        <div class="err" id="add-lead-zip-error" data-field-error="zip">@error('zip'){{ $message }}@enderror</div>
                    </div>
                </div>
                <div class="note n-warn" data-form-error role="alert" tabindex="-1" hidden></div>
                <div class="fnav">
                    <button type="button" class="btn" data-add-step="1">&larr; Previous</button>
                    <div class="lead-form-actions">
                        <button type="submit" class="btn" data-save-only>Save</button>
                        <button type="submit" class="btn go">Save &amp; continue &rarr;</button>
                    </div>
                </div>
            </form>
            <form class="lead-form" id="add-lead-step-3" data-step="3" action="{{ route('add-leadData-tab') }}" method="POST" novalidate hidden>
                @csrf
                <input type="hidden" name="tab3" value="tab3">
                <input type="hidden" name="id" value="{{ old('id') }}">
                <div class="g">
                    <div class="fld">
                        <label for="add-lead-program">Highest level of program</label>
                        <select class="inp" id="add-lead-program" name="program" aria-describedby="add-lead-program-error" @error('program') aria-invalid="true" @enderror>
                            <option value="">-- Highest Level Program --</option>
                            @foreach ($progLabel as $item)
                                <option value="{{$item->id}}" @selected((string) old('program') === (string) $item->id)>{{$item->name}}</option>
                            @endforeach
                        </select>
                        <div class="err" id="add-lead-program-error" data-field-error="program">@error('program'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-subject">Subject</label>
                        <select class="inp" id="add-lead-subject" name="subject" aria-describedby="add-lead-subject-error" @error('subject') aria-invalid="true" @enderror>
                            <option value="">-- Subjects  --</option>
                            @foreach ($subjects as $item)
                                <option class="option" value="{{$item->id}}" @selected((string) old('subject') === (string) $item->id)>{{$item->name}}</option>
                            @endforeach
                        </select>
                        <div class="err" id="add-lead-subject-error" data-field-error="subject">@error('subject'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-stream">Stream</label>
                        <input class="inp" id="add-lead-stream" name="stream" aria-describedby="add-lead-stream-error" @error('stream') aria-invalid="true" @enderror type="text" value="{{ old('stream') }}">
                        <div class="err" id="add-lead-stream-error" data-field-error="stream">@error('stream'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-status_study">Study status</label>
                        <select class="inp" id="add-lead-status_study" name="status_study" aria-describedby="add-lead-status_study-error" @error('status_study') aria-invalid="true" @enderror>
                            <option value="">-- Status Study  --</option>
                            <option value="completed" @selected((string) old('status_study') === (string) 'completed')>Completed </option>
                            <option value="pursuing" @selected((string) old('status_study') === (string) 'pursuing')>Pursuing</option>
                        </select>
                        <div class="err" id="add-lead-status_study-error" data-field-error="status_study">@error('status_study'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-board_university">Board / university</label>
                        <select class="inp" id="add-lead-board_university" name="board_university" aria-describedby="add-lead-board_university-error" @error('board_university') aria-invalid="true" @enderror>
                            <option value="">-- Board University  --</option>
                            <option value="ICGSE" @selected((string) old('board_university') === (string) 'ICGSE')>ICGSE</option>
                            <option value="CBSE" @selected((string) old('board_university') === (string) 'CBSE')>CBSE</option>
                            <option value="ICGSE" @selected((string) old('board_university') === (string) 'ICGSE')>ICGSE</option>
                            <option value="ISCE" @selected((string) old('board_university') === (string) 'ISCE')>ISCE</option>
                            <option value="IB" @selected((string) old('board_university') === (string) 'IB')>IB</option>
                            <option value="UP" @selected((string) old('board_university') === (string) 'UP')>State Up</option>
                            <option value="OTHER" @selected((string) old('board_university') === (string) 'OTHER')>OTHER</option>
                            <option value="University" @selected((string) old('board_university') === (string) 'University')>University</option>
                        </select>
                        <div class="err" id="add-lead-board_university-error" data-field-error="board_university">@error('board_university'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-interested">Interested</label>
                        <select class="inp" id="add-lead-interested" name="interested" aria-describedby="add-lead-interested-error" @error('interested') aria-invalid="true" @enderror>
                            <option value="">-- Interested --</option>
                            @foreach ($interested as $item)
                                <option value="{{ $item->id }}" @selected((string) old('interested') === (string) $item->id)>{{ $item->name }}</option>
                            @endforeach
                        </select>
                        <div class="err" id="add-lead-interested-error" data-field-error="interested">@error('interested'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld" data-preference @if((string) old('interested') !== '2') hidden @endif>
                        <label for="add-lead-preferred_program_label">Preferred program level</label>
                        <select class="inp" id="add-lead-preferred_program_label" name="preferred_program_label" aria-describedby="add-lead-preferred_program_label-error" @error('preferred_program_label') aria-invalid="true" @enderror>
                            <option value="">--Preferred Program Level  --</option>
                            @foreach ($preproLabel as $item)
                                <option value="{{$item->id}}" @selected((string) old('preferred_program_label') === (string) $item->id)>{{$item->name}}</option>
                            @endforeach
                        </select>
                        <div class="err" id="add-lead-preferred_program_label-error" data-field-error="preferred_program_label">@error('preferred_program_label'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld" data-preference @if((string) old('interested') !== '2') hidden @endif>
                        <label for="add-lead-course">Course</label>
                        <input class="inp" id="add-lead-course" name="course" aria-describedby="add-lead-course-error" @error('course') aria-invalid="true" @enderror type="text" value="{{ old('course') }}">
                        <div class="err" id="add-lead-course-error" data-field-error="course">@error('course'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld" data-preference @if((string) old('interested') !== '2') hidden @endif>
                        <label for="add-lead-preferred_country_id">Preferred country</label>
                        <select class="inp" id="add-lead-preferred_country_id" name="preferred_country_id" aria-describedby="add-lead-preferred_country_id-error" @error('preferred_country_id') aria-invalid="true" @enderror>
                            <option value="">-- Country  --</option>
                            @foreach ($countries as $item)
                                <option value="{{$item->id}}" @selected((string) old('preferred_country_id') === (string) $item->id)>{{$item->name}}</option>
                            @endforeach
                        </select>
                        <div class="err" id="add-lead-preferred_country_id-error" data-field-error="preferred_country_id">@error('preferred_country_id'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld" data-preference @if((string) old('interested') !== '2') hidden @endif>
                        <label for="add-lead-school">Preferred institute / university</label>
                        <input class="inp" id="add-lead-school" name="school" aria-describedby="add-lead-school-error" @error('school') aria-invalid="true" @enderror type="text" value="{{ old('school') }}">
                        <div class="err" id="add-lead-school-error" data-field-error="school">@error('school'){{ $message }}@enderror</div>
                    </div>
                </div>
                <div class="note n-warn" data-form-error role="alert" tabindex="-1" hidden></div>
                <div class="fnav">
                    <button type="button" class="btn" data-add-step="2">&larr; Previous</button>
                    <div class="lead-form-actions">
                        <button type="submit" class="btn" data-save-only>Save</button>
                        <button type="submit" class="btn go">Save &amp; continue &rarr;</button>
                    </div>
                </div>
            </form>
            <form class="lead-form" id="add-lead-step-4" data-step="4" action="{{ route('add-leadData-tab') }}" method="POST" novalidate hidden>
                @csrf
                <input type="hidden" name="tab4" value="tab4">
                <input type="hidden" name="id" value="{{ old('id') }}">
                <div class="g">
                    <div class="fld">
                        <label for="add-lead-next_calling_date">Next calling date</label>
                        <input class="inp" id="add-lead-next_calling_date" name="next_calling_date" aria-describedby="add-lead-next_calling_date-error" @error('next_calling_date') aria-invalid="true" @enderror type="datetime-local" value="{{ old('next_calling_date', now()->format('Y-m-d\TH:i')) }}">
                        <div class="err" id="add-lead-next_calling_date-error" data-field-error="next_calling_date">@error('next_calling_date'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-interested_in">Interested in</label>
                        <input class="inp" id="add-lead-interested_in" name="interested_in" aria-describedby="add-lead-interested_in-error" @error('interested_in') aria-invalid="true" @enderror type="text" value="{{ old('interested_in') }}">
                        <div class="err" id="add-lead-interested_in-error" data-field-error="interested_in">@error('interested_in'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-intakeMonth">Intake month</label>
                        <select class="inp" id="add-lead-intakeMonth" name="intakeMonth" aria-describedby="add-lead-intakeMonth-error" @error('intakeMonth') aria-invalid="true" @enderror>
                            <option value="">Select Month</option>
                            <option value="01" @selected((string) old('intakeMonth') === (string) '01')>January</option>
                            <option value="02" @selected((string) old('intakeMonth') === (string) '02')>February</option>
                            <option value="03" @selected((string) old('intakeMonth') === (string) '03')>March</option>
                            <option value="04" @selected((string) old('intakeMonth') === (string) '04')>April</option>
                            <option value="05" @selected((string) old('intakeMonth') === (string) '05')>May</option>
                            <option value="06" @selected((string) old('intakeMonth') === (string) '06')>June</option>
                            <option value="07" @selected((string) old('intakeMonth') === (string) '07')>July</option>
                            <option value="08" @selected((string) old('intakeMonth') === (string) '08')>August</option>
                            <option value="09" @selected((string) old('intakeMonth') === (string) '09')>September</option>
                            <option value="10" @selected((string) old('intakeMonth') === (string) '10')>October</option>
                            <option value="11" @selected((string) old('intakeMonth') === (string) '11')>November</option>
                            <option value="12" @selected((string) old('intakeMonth') === (string) '12')>December</option>
                        </select>
                        <div class="err" id="add-lead-intakeMonth-error" data-field-error="intakeMonth">@error('intakeMonth'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-year">Intake year</label>
                        <select class="inp" id="add-lead-year" name="year" aria-describedby="add-lead-year-error" @error('year') aria-invalid="true" @enderror>
                            <option value="">Select Year</option>
                            <option value="2022" @selected((string) old('year') === (string) '2022')>2022</option>
                            <option value="2023" @selected((string) old('year') === (string) '2023')>2023</option>
                            <option value="2024" @selected((string) old('year') === (string) '2024')>2024</option>
                            <option value="2025" @selected((string) old('year') === (string) '2025')>2025</option>
                            <option value="2026" @selected((string) old('year') === (string) '2026')>2026</option>
                            <option value="2027" @selected((string) old('year') === (string) '2027')>2027</option>
                            <option value="2028" @selected((string) old('year') === (string) '2028')>2028</option>
                            <option value="2029" @selected((string) old('year') === (string) '2029')>2029</option>
                            <option value="2030" @selected((string) old('year') === (string) '2030')>2030</option>
                        </select>
                        <div class="err" id="add-lead-year-error" data-field-error="year">@error('year'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld">
                        <label for="add-lead-profile_create">Create profile</label>
                        <select class="inp" id="add-lead-profile_create" name="profile_create" aria-describedby="add-lead-profile_create-error" @error('profile_create') aria-invalid="true" @enderror>
                            <option value="">Profile Create</option>
                            <option value="no" @selected((string) old('profile_create') === (string) 'no')>No</option>
                            <option value="yes" @selected((string) old('profile_create') === (string) 'yes')>Yes</option>
                        </select>
                        <div class="err" id="add-lead-profile_create-error" data-field-error="profile_create">@error('profile_create'){{ $message }}@enderror</div>
                    </div>
                    <div class="fld lead-form-wide">
                        <label for="add-lead-comment">Comment</label>
                        <textarea class="inp" id="add-lead-comment" name="comment" aria-describedby="add-lead-comment-error" @error('comment') aria-invalid="true" @enderror>{{ old('comment') }}</textarea>
                        <div class="err" id="add-lead-comment-error" data-field-error="comment">@error('comment'){{ $message }}@enderror</div>
                    </div>
                </div>
                <div class="note n-warn" data-form-error role="alert" tabindex="-1" hidden></div>
                <div class="fnav">
                    <button type="button" class="btn" data-add-step="3">&larr; Previous</button>
                    <div class="lead-form-actions">
                        <button type="submit" class="btn go">Save lead</button>
                    </div>
                </div>
            </form>
        </div>
    </main>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.12.2/dist/sweetalert2.all.min.js"></script>
<script defer src="{{ asset('assets/js/add-lead.js') }}"></script>
@endsection
