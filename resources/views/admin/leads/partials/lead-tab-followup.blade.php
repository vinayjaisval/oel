@php
    $months = ['01'=>'January','02'=>'February','03'=>'March','04'=>'April','05'=>'May','06'=>'June','07'=>'July','08'=>'August','09'=>'September','10'=>'October','11'=>'November','12'=>'December'];
    $currentYear = date('Y');
@endphp

<div class="fu">
    <form id="ld-followup-form" class="card" style="padding:16px;display:flex;flex-direction:column;gap:12px" novalidate
        data-endpoint="{{ route('add-user-follow-up') }}">
        <h3 style="margin:0;font-size:16px">Add follow-up</h3>
        <input type="hidden" name="student_id" value="{{ $lead->id }}">

        <div class="g">
            <div class="fld">
                <label for="fu-status" class="req">Lead status</label>
                <select class="inp" aria-describedby="fu-status-error" id="fu-status" name="lead_status" required>
                    <option value="">Select</option>
                    @foreach($leadStatuses as $status)
                        <option value="{{ $status->id }}" @selected($lead->lead_status == $status->id)>{{ $status->name }}</option>
                    @endforeach
                </select>
                <div class="err" id="fu-status-error" data-followup-error="lead_status"></div>
            </div>
            <div class="fld">
                <label for="fu-next">Next calling date</label>
                <input class="inp" aria-describedby="fu-next-error" id="fu-next" type="datetime-local" name="next_calling_date" value="{{ $lead->next_calling_date ? \Illuminate\Support\Carbon::parse($lead->next_calling_date)->format('Y-m-d\TH:i') : '' }}">
                <div class="hint">Leave empty for Closed or Not Useful.</div>
                <div class="err" id="fu-next-error" data-followup-error="next_calling_date"></div>
            </div>
            <div class="fld">
                <label for="fu-intake">Intake month</label>
                <select class="inp" id="fu-intake" name="intake">
                    <option value="">Select</option>
                    @foreach($months as $val => $label)
                        <option value="{{ $val }}" @selected($lead->intake == $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fld">
                <label for="fu-year">Intake year</label>
                <select class="inp" id="fu-year" name="intake_year">
                    <option value="">Select</option>
                    @for($y = $currentYear; $y <= $currentYear + 3; $y++)
                        <option value="{{ $y }}" @selected($lead->intake_year == $y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>
        </div>

        <div id="ld-paybox">
            @include('admin.leads.partials.lead-paybox', ['closed' => $lead->lead_status == 7])
        </div>

        <div class="fld">
            <label for="fu-comment" @class(['req' => $lead->lead_status == 7])>What happened on the call?</label>
            <textarea class="inp" aria-describedby="fu-comment-error" id="fu-comment" name="comment" placeholder="e.g. Interested in UK MSc, wants fee details" @required($lead->lead_status == 7)></textarea>
            <div class="err" id="fu-comment-error" data-followup-error="comment"></div>
        </div>
        <div class="err" id="ld-fuerr" role="alert" tabindex="-1" hidden></div>

        <div><button class="btn go" type="submit">Save follow-up</button></div>
    </form>

    <div>
        <h3 style="margin:0 0 12px;font-size:16px">History</h3>
        @if($paymentsLedger->isNotEmpty())
            <div class="note {{ $paymentTotals['failed'] ? 'n-warn' : 'n-info' }}" style="margin-bottom:12px">
                {{ $paymentsLedger->count() }} {{ Str::plural('payment entry', $paymentsLedger->count()) }} &middot; received &#8377;{{ number_format($paymentTotals['received']) }}
                @if($paymentTotals['due']) &middot; due &#8377;{{ number_format($paymentTotals['due']) }} @endif
                &mdash; <a href="{{ route('manage-lead', $lead->id) }}?tab=payments" data-tab-url="{{ route('manage-lead', $lead->id) }}?tab=payments">see Payments</a>
            </div>
        @endif
        @if($followUps->isEmpty())
            <div class="note n-info">No follow-ups yet. Log the first call on the left.</div>
        @else
            <ol class="tl">
                @foreach($followUps as $f)
                    @php
                        $statusName = $leadStatuses->firstWhere('id', $f->status)->name ?? null;
                        $statusPillClass = ['New'=>'s-New','Warm'=>'s-Warm','Hot'=>'s-Hot','Cold'=>'s-Cold','Not Useful'=>'s-NotUseful','Future Lead'=>'s-Future','Closed'=>'s-Closed'][$statusName] ?? 's-New';
                    @endphp
                    <li>
                        <div class="when">{{ \Illuminate\Support\Carbon::parse($f->created_at)->format('j M, g:i A') }}</div>
                        <div><span class="pill {{ $statusPillClass }}">{{ $statusName ?? '—' }}</span></div>
                        <p>{{ $f->comment }}</p>
                        @if($f->payment_line)
                            <div class="hint">Payment: {{ $f->payment_line }}</div>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</div>
