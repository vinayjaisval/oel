@php
    $kv = function ($pairs) {
        $html = '';
        foreach ($pairs as [$label, $value]) {
            $html .= '<div><span>' . e($label) . '</span><span>' . e($value !== null && $value !== '' ? $value : '—') . '</span></div>';
        }
        return $html;
    };
    $highestLevel = $progLabel->firstWhere('id', $lead->program_label)->name ?? null;
@endphp

<h4 class="kvh">Personal</h4>
<div class="kv">{!! $kv([
    ['Name', trim($lead->name . ' ' . $lead->last_name)],
    ['Father name', $lead->father_name],
    ['Gender', optional($lead->caste_data)->name],
    ['Date of birth', $lead->dob],
    ['Email', $lead->email],
    ['Phone', $lead->phone_number],
]) !!}</div>

<h4 class="kvh">Location</h4>
<div class="kv">{!! $kv([
    ['Country', optional($lead->country)->name],
    ['State', optional($lead->state)->name],
    ['PIN code', $lead->zip],
]) !!}</div>

<h4 class="kvh">Education</h4>
<div class="kv">{!! $kv([
    ['Highest level', $highestLevel],
    ['Subject', optional($lead->subject)->subject_name],
    ['Study status', $lead->status_study],
    ['Board', $lead->board],
]) !!}</div>

<h4 class="kvh">Lead</h4>
<div class="kv">{!! $kv([
    ['Source', $lead->source],
    ['Created', optional($lead->created_at)->format('j M Y')],
    ['Assigned to', optional($lead->assigned_to_user)->name],
    ['Intake', $lead->intake ? $lead->intake . ' ' . $lead->intake_year : null],
    ['Comments', $lead->student_comment],
]) !!}</div>
