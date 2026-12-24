@php
    $progress = $summary;
    $saved = [
        filled($progress->college ?? null), filled($progress->courses ?? null),
        filled($progress->application ?? null), filled($progress->cource_details ?? null),
        filled($progress->fee_amount ?? null), filled($progress->visa_apply_date ?? null),
        ($progress->visa_application ?? null) === 'Accepted', filled($progress->flight_no ?? null),
        filled($progress->hand_holding ?? null), filled($progress->hostel ?? null),
    ];
    $current = array_search(false, $saved, true);
    $current = $current === false ? 11 : $current + 1;
    $permissions = ['universities.create', 'courses.create', 'application_status.create', 'offer_details.create', 'fee_details.create', 'visa_application.create', 'visa_status.create', 'flight_details.create', 'take_off.create', 'boarding.create', 'boarding.create'];
    $activeStep = auth()->user()->hasRole('visa') ? 6 : $current;
    if ($step && auth()->user()->can($permissions[$step - 1]) && ($step <= $current || ($saved[$step - 1] ?? false))) {
        $activeStep = $step;
    }
    $number = 0;
    $steps = $selected->profile_complete ? $current - 1 : 0;
    $stage = match (true) {
        !$selected->profile_complete => 'incomplete',
        !$steps => 'ready',
        $steps === 10 => 'done',
        $steps >= 5 => 'visa',
        default => 'progress',
    };
@endphp
<div class="card">
    <div class="hero">
        <span class="av">{{ mb_strtoupper(mb_substr($selected->first_name ?? '?', 0, 1).mb_substr($selected->last_name ?? '', 0, 1)) }}</span>
        <div>
            <h1>{{ $selected->first_name }} {{ $selected->last_name }}</h1>
            <div class="meta"><a href="mailto:{{ $selected->email }}">{{ $selected->email }}</a> &middot; <a href="tel:{{ $selected->phone_number }}">{{ $selected->phone_number }}</a></div>
            <div class="tags">
                <span class="pill {{ $selected->profile_complete ? 'p-ok' : 'p-warn' }}">{{ $selected->profile_complete ? 'Profile completed' : 'Profile incomplete' }}</span>
                <span class="pill {{ \App\Support\StudentWorkspace::COLORS[$stage] }}">{{ \App\Support\StudentWorkspace::label($stage, $steps) }}</span>
                <span class="pill p-grey">Counsellor: {{ $owner?->name ?? '-' }}</span>
            </div>
        </div>
        <div class="sp"></div>
        <div class="acts">
                @if($selected->phone_number)<a class="btn" href="tel:{{ $selected->phone_number }}"><svg class="ic"><use href="#i-phone"/></svg>Call</a>@endif
                @if($account && $account->email && $account->password && !session()->has('admin_user') && auth()->user()->hasAnyRole(['Administrator','visa','agent','sub_agent','Application Punching']))<a class="btn" href="{{ route('impersonate', $account) }}"><svg class="ic"><use href="#i-login"/></svg>Login as student</a>@endif
                @can('application.view')<button type="button" class="btn pri" data-case-tab="payments"><svg class="ic"><use href="#i-link"/></svg>Payment link</button>@endcan
            </div></div>
            <div class="kpis" aria-label="Case summary">
                <div class="kpi"><small>Progress</small><b>{{ $steps }} / 10 steps</b></div>
                <div class="kpi"><small>Universities</small><b>{{ $universities->count() }}</b></div>
                <div class="kpi"><small>Paid to OEL</small><b>&#8377;{{ number_format($totals->paid ?? 0, 2) }}</b></div>
                <div class="kpi"><small>Due</small><b>&#8377;{{ number_format($totals->due ?? 0, 2) }}</b></div>
            </div>
            </div>
<div class="card dcard">
            <nav class="tabs" role="tablist" aria-label="Profile sections">
                @can('oel_360.view')
                    @if($selected->profile_complete && $selected->status_threesixty && auth()->user()->can('oel_apply.view'))<button type="button" class="tab" role="tab" aria-selected="{{ $tab === 'journey' ? 'true' : 'false' }}" data-case-tab="journey">OEL 360 journey</button>@else<span class="tab workspace-tab-disabled" aria-disabled="true">OEL 360 journey</span>@endif
                @endcan
                @can('application.view')<button type="button" class="tab" role="tab" aria-selected="{{ $tab === 'payments' ? 'true' : 'false' }}" data-case-tab="payments">Payments <span class="n">{{ $totals->entries ?? 0 }}</span></button>@endcan
                @can('oel_360.view')<button type="button" class="tab" role="tab" aria-selected="{{ $tab === 'documents' ? 'true' : 'false' }}" data-case-tab="documents">Documents</button>@endcan
                @can('application.view')<button type="button" class="tab" role="tab" aria-selected="{{ $tab === 'apps' ? 'true' : 'false' }}" data-case-tab="apps">Applications &amp; Visa</button>@endcan
                <button type="button" class="tab" role="tab" aria-selected="{{ $tab === 'overview' ? 'true' : 'false' }}" data-case-tab="overview">Overview</button>
            </nav>
            <div class="oel360 body" data-tab-content="{{ $tab }}">
            @unless($selected->profile_complete)<p class="note n-warn">Profile incomplete. Complete the student profile before starting OEL 360.</p>@endunless
            @if($tab === 'journey' && $journeyData)

            @include('admin.student.workspace-rail')
            @include('admin.student.workspace-journey-form', array_merge($journeyData, ['step' => $activeStep, 'current' => $current]))
            </div>
            @elseif($tab === 'overview')
            <div class="ov">
                <div class="card"><h4>Contact</h4>
                    <div class="kv"><span>Email</span><span>{{ $selected->email ?: '—' }}</span></div>
                    <div class="kv"><span>Phone</span><span>{{ $selected->phone_number ?: '—' }}</span></div>
                    <div class="kv"><span>Pincode</span><span>{{ $selected->zip ?: '—' }}</span></div>
                    <div class="kv"><span>Counsellor</span><span>{{ $owner?->name ?? '—' }}</span></div>
                </div>
                <div class="card"><h4>Admission</h4>
                    <div class="kv"><span>Universities</span><span>{{ $universities->join(', ') ?: '—' }}</span></div>
                    <div class="kv"><span>Offer</span><span>{{ $latestApplication?->status ?? '—' }}</span></div>
                    <div class="kv"><span>Joining</span><span>{{ $summary?->joining_date ?: '—' }}</span></div>
                </div>
                <div class="card"><h4>Visa &amp; travel</h4>
                    <div class="kv"><span>Visa</span><span>{{ $summary?->visa_application ?: '—' }}</span></div>
                    <div class="kv"><span>Flight</span><span>{{ trim(($summary?->flight_name ?? '').' '.($summary?->flight_no ?? '')) ?: '—' }}</span></div>
                    <div class="kv"><span>Stay</span><span>{{ $summary?->hostel ?: '—' }}</span></div>
                </div>
            </div>
            @elseif($tab === 'documents')
            <div class="tw"><table class="stack">
                <thead><tr><th>Document</th><th>File</th></tr></thead>
                <tbody>@forelse($details as $entry)
                <tr><td data-l="Document">{{ $entry->name ?: 'Student document' }}</td><td data-l="File">{!! $entry->image_url ? '<a href="' . asset($entry->image_url) . '" target="_blank">View</a>' : '—' !!}</td></tr>
                @empty <tr><td colspan="2" class="empty">No documents available.</td></tr> @endforelse</tbody>
            </table></div>
            @elseif($tab === 'apps')
            <div class="tw"><table class="stack">
                <thead><tr><th>Program</th><th>University</th><th>Application</th><th>Visa</th></tr></thead>
                <tbody>@forelse($details as $entry)
                <tr>
                    <td data-l="Program">{{ optional($entry->program)->name ?: 'Program unavailable' }}</td>
                    <td data-l="University">{{ optional(optional($entry->program)->university_name)->university_name ?: 'University unavailable' }}</td>
                    <td data-l="Application">{{ optional($courseStatuses->get($entry->program_id))->course_remarks ?: 'N/A' }}</td>
                    <td data-l="Visa">{{ optional($visaStatuses->get($entry->program_id))->visa_application ?: 'N/A' }}</td>
                </tr>
                @empty <tr><td colspan="4" class="empty">No applications available.</td></tr> @endforelse</tbody>
            </table></div>
            @elseif($tab === 'payments')
            @php
                $statusLabels = ['success' => ['Paid', 'p-ok'], 'free' => ['Free', 'p-grey'], 'pending' => ['Pay later', 'p-warn'], 'failed' => ['Failed', 'p-bad']];
                $sbaIdForPay = $selected->user_id;
            @endphp
            <form data-add-payment-form class="pgrid" data-sba-id="{{ $sbaIdForPay }}" novalidate>
                <div class="pay-add"><h3>Add payment</h3>
                <div class="g2">
                    <div class="fld"><label for="psvc" class="req">Service</label>
                        <select class="inp" id="psvc" name="master_service" data-pay-service required>
                            <option value="">Choose a service</option>
                            @foreach($masterServices as $service)
                                <option value="{{ $service->id }}" data-price="{{ $service->amount }}" data-paid="{{ $details->where('payment_status', 'success')->contains('master_service_id', $service->id) ? '1' : '0' }}" data-name="{{ $service->name }}">{{ $service->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fld"><label for="pamt" class="req">Amount (&#8377;)</label><input class="inp" id="pamt" name="amount" type="number" min="0.01" step="0.01" required>
                        <div class="price-hint" hidden><span></span><button type="button" data-standard>Use standard price</button></div>
                    </div>
                    <div class="fld"><label for="pdisc">Discount (&#8377;)</label><input class="inp" id="pdisc" name="discount" type="number" min="0" step="1" placeholder="0"></div>
                    <div class="fld"><label for="pmode" class="req">Payment mode</label>
                        <select class="inp" id="pmode" name="paymentMode" required>
                            <option value="">Choose mode</option>
                            <option value="UPI">UPI</option>
                            <option value="Card">Card</option>
                            <option value="Bank transfer">Bank transfer</option>
                            <option value="Cash">Cash</option>
                            <option value="Pay later">Pay later</option>
                        </select>
                    </div>
                    <div class="fld" data-pay-university-field hidden><label for="psvcuni" class="req">University</label>
                        <select class="inp" id="psvcuni" name="selected_university" data-pay-university>
                            <option value="">Select</option>
                            @foreach($paymentUniversities as $uni)
                                <option value="{{ $uni->id }}" data-program="{{ $uni->program_id }}" data-program-name="{{ $uni->program_name }}">{{ $uni->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="fld" data-pay-program-field hidden><label for="psvcprog" class="req">Program</label>
                        <input class="inp" id="psvcprog" type="text" readonly>
                        <input type="hidden" name="selected_program" data-pay-program>
                    </div>
                </div>
                <div class="fld"><label for="prem">Remark</label><textarea class="inp" id="prem" name="remarks" maxlength="1000" placeholder="Optional"></textarea></div>
                <div class="note n-warn" data-duplicate hidden>This service is already paid. Check payment history.</div>
                <div class="note n-bad" role="alert" data-pay-error hidden></div>
                <input type="hidden" name="student_id" value="{{ $sbaIdForPay }}">
                <div class="foot"><button class="btn" type="reset">Clear</button><button class="btn go" type="submit"><svg class="ic"><use href="#i-plus"/></svg>Add payment</button></div>
                </div>
                <aside class="sum" aria-live="polite">
                    <h3>Payment summary</h3>
                    <dl>
                        <dt>Amount</dt><dd data-amount>&#8377;0</dd>
                        <dt>Discount</dt><dd data-discount>&#8377;0</dd>
                        <dt class="tot">Total</dt><dd data-total>&#8377;0</dd>
                    </dl>
                    <p data-mode>Choose a payment mode.</p>
                </aside>
            </form>
            <h3>Payment history</h3>
            @if(count($duplicatePaymentIds))
            <div class="note n-warn" style="margin-top:12px">Same service is marked paid twice &mdash; check for a duplicate entry.</div>
            @endif
            <div class="tw" style="margin-top:14px"><table class="stack" data-payment-table>
                <thead><tr><th>Service</th><th class="n">Amount</th><th>Mode</th><th>Date</th><th>Status</th><th></th></tr></thead>
                <tbody>@forelse($details as $entry)
                @php [$statusLabel, $statusClass] = $statusLabels[$entry->payment_status] ?? [ucfirst($entry->payment_status ?: 'Unknown'), 'p-new']; @endphp
                <tr data-payment-row="{{ $entry->id }}">
                    <td data-l="Service">{{ $entry->service_name ?: 'Unknown service' }}</td>
                    <td data-l="Amount" class="n">&#8377;{{ number_format((float) $entry->amount, 2) }}</td>
                    <td data-l="Mode">{{ $entry->payment_method ?: '—' }}</td>
                    <td data-l="Date">{{ $entry->created_at ?: '—' }}</td>
                    <td data-l="Status"><span class="pill {{ $statusClass }}">{{ $statusLabel }}</span>@if(in_array($entry->id, $duplicatePaymentIds)) <span class="pill p-warn">Possible duplicate</span>@endif</td>
                    <td data-l="">
                        @if($entry->payment_status === 'pending')<button type="button" class="btn" data-mark-paid="{{ $entry->id }}">Mark paid</button>@endif
                        <button type="button" class="btn" data-view-payment="{{ $entry->id }}">View</button>
                        <button type="button" class="btn" data-delete-payment="{{ $entry->id }}" aria-label="Delete entry">Delete</button>
                    </td>
                </tr>
                <tr data-payment-detail="{{ $entry->id }}" hidden><td colspan="6"><div class="note n-info">Remark: {{ $entry->remarks ?: '—' }} &middot; Discount: &#8377;{{ number_format((float) ($entry->discount ?? 0), 2) }} &middot; Entry #{{ $entry->id }}</div></td></tr>
                @empty <tr><td colspan="6" class="empty">No payments yet.</td></tr> @endforelse</tbody>
            </table></div>

            @endif
            </div></div>
