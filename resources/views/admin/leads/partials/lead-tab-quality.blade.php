@include('admin.leads.partials.lead-quality-score', ['leadQuality' => $leadQuality])
<form id="ld-quality-form" data-endpoint="{{ route('lead-quality-store') }}" style="display:flex;flex-direction:column;gap:16px">
    <input type="hidden" name="student_id" value="{{ $lead->id }}">
    <div>
        @php
            $qQuestions = [
                ['name', 'Name confirmed', [['1','Yes'],['0','No']]],
                ['phone', 'Phone works', [['1','Yes'],['0','No']]],
                ['father_working', 'Father working', [['1','Yes'],['0','No']]],
                ['mother_working', 'Mother working', [['1','Yes'],['0','No']]],
                ['age', 'Age', [['0.25','18-25'],['0.50','26-35'],['0.75','36-45'],['1','46-55']]],
                ['english_efficiency', 'English efficiency', [['0.25','Bad'],['0.50','Good'],['0.75','Intermediate'],['1','Advanced']]],
                ['sibling', 'Sibling abroad', [['1','Yes'],['0','No']]],
                ['financial_condition', 'Financially ready', [['1','Yes'],['0','No']]],
                ['education', 'Education fits', [['1','Yes'],['0','No']]],
                ['intrested', 'Interested', [['1','Yes'],['0','No']]],
            ];
        @endphp
        @foreach($qQuestions as [$key, $label, $options])
            <div class="qrow">
                <span>{{ $label }}</span>
                <div class="seg" role="radiogroup" aria-label="{{ $label }}">
                    @foreach($options as [$val, $optLabel])
                        <label>
                            <input type="radio" name="{{ $key }}" value="{{ $val }}" @checked($leadQuality && (string)$leadQuality->$key === $val)>{{ $optLabel }}
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    <div><button type="submit" class="btn go">Save quality</button></div>
</form>
