@php
    $currentYear = date('Y');
    $months = ['01'=>'January','02'=>'February','03'=>'March','04'=>'April','05'=>'May','06'=>'June','07'=>'July','08'=>'August','09'=>'September','10'=>'October','11'=>'November','12'=>'December'];
    $selectedProvince = $lead->province_id ? \Illuminate\Support\Facades\DB::table('province')->where('id', $lead->province_id)->first() : null;
@endphp

<div id="ld-edit-form" data-endpoint="{{ route('add-leadData-tab') }}" data-states-endpoint="{{ route('states.get') }}">
    <ol class="steps" aria-label="Edit lead steps" style="list-style:none;margin:0 0 16px;padding:0">
        <li><button type="button" data-step-goto="1" aria-current="step" class="cur"><span class="n">1</span>Personal</button></li>
        <li><button type="button" data-step-goto="2" aria-current="false"><span class="n">2</span>Basic</button></li>
        <li><button type="button" data-step-goto="3" aria-current="false"><span class="n">3</span>Education</button></li>
        <li><button type="button" data-step-goto="4" aria-current="false"><span class="n">4</span>Intake</button></li>
    </ol>

    {{-- Step 1: Personal --}}
    <form id="ld-edit-step-1" class="ld-edit-step g" data-tab="tab1">
        <input type="hidden" name="id" value="{{ $lead->id }}">
        <input type="hidden" name="tab1" value="tab1">
        <div class="fld">
            <label for="e-source" class="req">Source</label>
            <select class="inp" id="e-source" name="source">
                <option value="">Select</option>
                @foreach($sources as $s)<option value="{{ $s->name }}" @selected($lead->source === $s->name)>{{ $s->name }}</option>@endforeach
            </select>
            <div class="err" data-err="source"></div>
        </div>
        <div class="fld">
            <label for="e-status">Lead status</label>
            <select class="inp" id="e-status" name="lead_status">
                <option value="">Select</option>
                @foreach($leadStatuses as $st)<option value="{{ $st->id }}" @selected($lead->lead_status == $st->id)>{{ $st->name }}</option>@endforeach
            </select>
        </div>
        <div class="fld">
            <label for="e-first" class="req">First name</label>
            <input class="inp" id="e-first" name="first_name" value="{{ $lead->name }}">
            <div class="err" data-err="first_name"></div>
        </div>
        <div class="fld">
            <label for="e-middle">Middle name</label>
            <input class="inp" id="e-middle" name="middle_name" value="{{ $lead->middle_name }}">
        </div>
        <div class="fld">
            <label for="e-last">Last name</label>
            <input class="inp" id="e-last" name="last_name" value="{{ $lead->last_name }}">
        </div>
        <div class="fld">
            <label for="e-father">Father name</label>
            <input class="inp" id="e-father" name="father_name" value="{{ $lead->father_name }}">
        </div>
        <div class="fld">
            <label for="e-email" class="req">Email</label>
            <input class="inp" id="e-email" type="email" name="email" value="{{ $lead->email }}">
            <div class="err" data-err="email"></div>
        </div>
        <div class="fld">
            <label for="e-phone" class="req">Phone</label>
            <input class="inp" id="e-phone" name="phone_number" value="{{ $lead->phone_number }}" oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)">
            <div class="err" data-err="phone_number"></div>
        </div>
        <div class="fld">
            <label for="e-dob">Date of birth</label>
            <input class="inp" id="e-dob" type="date" name="dob" value="{{ $lead->dob }}">
        </div>
        <div class="fnav" style="grid-column:1/-1">
            <button type="button" class="btn" disabled>&larr; Previous</button>
            <button type="submit" class="btn go">Save &amp; continue &rarr;</button>
        </div>
    </form>

    {{-- Step 2: Basic --}}
    <form id="ld-edit-step-2" class="ld-edit-step g" data-tab="tab2" hidden>
        <input type="hidden" name="id" value="{{ $lead->id }}">
        <input type="hidden" name="tab2" value="tab2">
        <div class="fld">
            <label for="e-work">Working type</label>
            <select class="inp" id="e-work" name="cand_working">
                <option value="">Select</option>
                <option value="student" @selected($lead->cand_working === 'student')>Student</option>
                <option value="working" @selected($lead->cand_working === 'working')>Working</option>
                <option value="student+working" @selected($lead->cand_working === 'student+working')>Student + Working</option>
            </select>
        </div>
        <div class="fld">
            <label for="e-gender">Gender</label>
            <select class="inp" id="e-gender" name="caste">
                <option value="">Select</option>
                @foreach($castes as $c)<option value="{{ $c->id }}" @selected($lead->caste == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="fld">
            <label for="e-country">Country</label>
            <select class="inp" id="e-country" name="country_id">
                <option value="">Select</option>
                @foreach($countries as $c)<option value="{{ $c->id }}" @selected($lead->country_id == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="fld">
            <label for="e-province">State / province</label>
            <select class="inp" id="e-province" name="province_id">
                @if($selectedProvince)<option value="{{ $selectedProvince->id }}" selected>{{ $selectedProvince->name }}</option>@endif
            </select>
        </div>
        <div class="fld">
            <label for="e-zip">PIN code</label>
            <input class="inp" id="e-zip" name="zip" value="{{ $lead->zip }}" oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,6)">
        </div>
        <div class="fnav" style="grid-column:1/-1">
            <button type="button" class="btn" data-step-goto="1">&larr; Previous</button>
            <button type="submit" class="btn go">Save &amp; continue &rarr;</button>
        </div>
    </form>

    {{-- Step 3: Education --}}
    <form id="ld-edit-step-3" class="ld-edit-step g" data-tab="tab3" hidden>
        <input type="hidden" name="id" value="{{ $lead->id }}">
        <input type="hidden" name="tab3" value="tab3">
        <div class="fld">
            <label for="e-level">Highest level of program</label>
            <select class="inp" id="e-level" name="program_label">
                <option value="">Select</option>
                @foreach($progLabel as $p)<option value="{{ $p->id }}" @selected($lead->program_label == $p->id)>{{ $p->name }}</option>@endforeach
            </select>
        </div>
        <div class="fld">
            <label for="e-subject">Subject</label>
            <select class="inp" id="e-subject" name="subject">
                <option value="">Select</option>
                @foreach($subjects as $s)<option value="{{ $s->id }}" @selected($lead->subject == $s->id)>{{ $s->name }}</option>@endforeach
            </select>
        </div>
        <div class="fld">
            <label for="e-stream">Stream</label>
            <input class="inp" id="e-stream" name="stream" value="{{ $lead->stream }}">
        </div>
        <div class="fld">
            <label for="e-study">Study status</label>
            <select class="inp" id="e-study" name="status_study">
                <option value="">Select</option>
                <option value="completed" @selected($lead->status_study === 'completed')>Completed</option>
                <option value="pursuing" @selected($lead->status_study === 'pursuing')>Pursuing</option>
            </select>
        </div>
        <div class="fld">
            <label for="e-board">Board / university</label>
            <select class="inp" id="e-board" name="board_university">
                <option value="">Select</option>
                @foreach(['ICGSE','CBSE','ISCE','IB','UP','OTHER','University'] as $b)
                    <option value="{{ $b }}" @selected($lead->board === $b)>{{ $b }}</option>
                @endforeach
            </select>
        </div>
        <div class="fld">
            <label for="e-interested">Interested in</label>
            <select class="inp" id="e-interested" name="interested">
                <option value="">Select</option>
                @foreach($interestedOptions as $i)<option value="{{ $i->id }}" @selected($lead->interested == $i->id)>{{ $i->name }}</option>@endforeach
            </select>
        </div>
        <div class="fld ld-programoption" @if($lead->interested != 2) hidden @endif>
            <label for="e-preflevel">Preferred program level</label>
            <select class="inp" id="e-preflevel" name="preferred_program_label">
                <option value="">Select</option>
                @foreach($preproLabel as $p)<option value="{{ $p->id }}" @selected($lead->preferred_program_label == $p->id)>{{ $p->name }}</option>@endforeach
            </select>
        </div>
        <div class="fld ld-programoption" @if($lead->interested != 2) hidden @endif>
            <label for="e-course">Course</label>
            <input class="inp" id="e-course" name="course" value="{{ $lead->course }}">
        </div>
        <div class="fld ld-programoption" @if($lead->interested != 2) hidden @endif>
            <label for="e-prefcountry">Preferred country</label>
            <select class="inp" id="e-prefcountry" name="preferred_country_id">
                <option value="">Select</option>
                @foreach($countries as $c)<option value="{{ $c->id }}" @selected($lead->preferred_country_id == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="fld ld-programoption" @if($lead->interested != 2) hidden @endif>
            <label for="e-school">Preferred institute / university</label>
            <input class="inp" id="e-school" name="school" value="{{ $lead->school }}">
        </div>
        <div class="fnav" style="grid-column:1/-1">
            <button type="button" class="btn" data-step-goto="2">&larr; Previous</button>
            <button type="submit" class="btn go">Save &amp; continue &rarr;</button>
        </div>
    </form>

    {{-- Step 4: Intake --}}
    <form id="ld-edit-step-4" class="ld-edit-step g" data-tab="tab4" hidden>
        <input type="hidden" name="id" value="{{ $lead->id }}">
        <input type="hidden" name="tab4" value="tab4">
        <div class="fld">
            <label for="e-next">Next calling date</label>
            <input class="inp" id="e-next" type="datetime-local" name="next_calling_date" value="{{ $lead->next_calling_date ? \Illuminate\Support\Carbon::parse($lead->next_calling_date)->format('Y-m-d\TH:i') : '' }}">
        </div>
        <div class="fld">
            <label for="e-interestedin">Interested in (notes)</label>
            <input class="inp" id="e-interestedin" name="interested_in" value="{{ $lead->interested_in }}">
        </div>
        <div class="fld">
            <label for="e-intakemonth">Intake month</label>
            <select class="inp" id="e-intakemonth" name="intakeMonth">
                <option value="">Select</option>
                @foreach($months as $val => $label)<option value="{{ $val }}" @selected($lead->intake == $val)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="fld">
            <label for="e-intakeyear">Intake year</label>
            <select class="inp" id="e-intakeyear" name="year">
                <option value="">Select</option>
                @for($y = $currentYear - 2; $y <= $currentYear + 5; $y++)
                    <option value="{{ $y }}" @selected($lead->intake_year == $y)>{{ $y }}</option>
                @endfor
            </select>
        </div>
        <div class="fld">
            <label for="e-profile">Profile create</label>
            <select class="inp" id="e-profile" name="profile_create">
                <option value="">Select</option>
                <option value="no" @selected($lead->profile_created === 'no')>No</option>
                <option value="yes" @selected($lead->profile_created === 'yes')>Yes</option>
            </select>
        </div>
        <div class="fld" style="grid-column:1/-1">
            <label for="e-comment">Comment</label>
            <textarea class="inp" id="e-comment" name="comment">{{ $lead->student_comment }}</textarea>
        </div>
        <div class="fnav" style="grid-column:1/-1">
            <button type="button" class="btn" data-step-goto="3">&larr; Previous</button>
            <button type="submit" class="btn go">Save lead</button>
        </div>
    </form>
</div>
