@php
    $statusPill = fn ($status) => 'p-' . ucfirst($status ?: 'Link');
    $waPhone = preg_replace('/\D/', '', $lead->phone_number ?? '');
@endphp

<div class="facts" style="padding:0">
    <div class="fact"><span>Received</span><b>&#8377;{{ number_format($paymentTotals['received']) }}</b></div>
    <div class="fact"><span>Due (links not paid)</span><b>&#8377;{{ number_format($paymentTotals['due']) }}</b></div>
    <div class="fact"><span>Failed links</span><b>{{ $paymentTotals['failed'] }}</b></div>
</div>

@if($paymentsLedger->isEmpty())
    <div class="note n-info">No payments yet. Mark the lead Closed in Follow-up to take a payment or send a link.</div>
@else
    <div class="tw">
        <table class="stack">
            <thead>
                <tr><th>Date</th><th>Service</th><th style="text-align:right">Amount</th><th>Mode</th><th>Link status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @foreach($paymentsLedger as $p)
                    @php
                        $isOnline = $p->payment_mode === 'Online';
                        $isPaid = !$isOnline || $p->link_status === 'paid';
                        $isFailed = in_array($p->link_status, ['failed', 'bounced'], true);
                    @endphp
                    <tr>
                        <td data-l="Date">{{ \Illuminate\Support\Carbon::parse($p->created_at)->format('j M Y') }}</td>
                        <td data-l="Service">{{ $p->service_name ?? 'Payment' }}</td>
                        <td data-l="Amount" style="text-align:right;white-space:nowrap">
                            &#8377;{{ number_format($p->amount) }}
                            @if($p->discount > 0)
                                <span class="sub" style="display:block;font-size:12px;color:var(--muted)">
                                    @if($p->gross_amount !== null) Gross &#8377;{{ number_format($p->gross_amount) }} &middot; @endif
                                    &#8377;{{ number_format($p->discount) }} off
                                </span>
                            @endif
                        </td>
                        <td data-l="Mode">{{ $isOnline ? 'Payment link' : ($p->payment_mode ?? '—') }}</td>
                        <td data-l="Link status">
                            <span class="pill {{ $isPaid ? 's-Closed' : $statusPill($p->link_status) }}">{{ $isPaid ? 'Paid' : ucfirst($p->link_status ?? 'pending') }}</span>
                        </td>
                        <td data-l="Actions">
                            @if($isOnline && !$isPaid)
                                <div class="payment-actions">
                                    <button type="button" class="btn sm ld-resend" data-id="{{ $p->id }}">Resend email</button>
                                    @if($waPhone)
                                        <a class="btn sm" target="_blank" rel="noopener" href="https://wa.me/{{ $waPhone }}?text={{ rawurlencode('Here is your payment link: ' . $p->pay_url) }}">WhatsApp</a>
                                    @endif
                                    <button type="button" class="btn sm ld-copylink" data-link="{{ $p->pay_url }}">Copy link</button>
                                    <button type="button" class="btn sm ld-markpaid" data-id="{{ $p->id }}">Mark paid</button>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @if($isFailed)
                        <tr><td colspan="6" style="border-top:0">
                            <div class="note n-warn" style="margin:0">
                                @if($p->link_status === 'bounced')
                                    The email to <b>{{ $lead->email }}</b> bounced.
                                @else
                                    The link could not be sent.
                                @endif
                                Check the email address in <a href="{{ route('edit-lead', $lead->id) }}" data-tab-url="{{ route('edit-lead', $lead->id) }}">Edit</a>, or resend on WhatsApp / copy the link and share it directly.
                            </div>
                        </td></tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
@endif
