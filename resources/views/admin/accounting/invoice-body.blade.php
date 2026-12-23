<article class="inv">
    <div class="inv-top">
        <div class="brand">
            <img width="90" src="{{ $pdfMode ? 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('frontend/img/oel (1) 1.png'))) : asset('frontend/img/oel (1) 1.png') }}" alt="OEL">
            <div><b>{{ $company['name'] }}</b>
                <small>{{ $company['address'] }}<br>GSTIN {{ $company['gstin'] }} · {{ $company['email'] }}</small>
            </div>
        </div>
        <div class="inv-meta">
            <h2>TAX INVOICE</h2>
            <b>{{ $number }}</b><br>{{ $payment->created_at->format('d M Y') }}<br>
            <span class="pill {{ $due ? 'p-warn':'p-ok' }}">{{ $due ? 'Due':'Paid' }}</span>
        </div>
    </div>
    <div class="parties">
        <div>
            <h4>Billed to</h4>
            <strong>{{ $student->name }}</strong><br>
            {{ $student->email }}<br>{{ $student->phone_number }}<br>
            {{ implode(', ', array_filter([$profile?->address,$profile?->city,$state])) }}
        </div>
        <div>
            <h4>Details</h4>
            Branch · {{ $company['branch'] ?? '—' }}<br>
            Counsellor · {{ $student->assigned_to_user?->name ?? '—' }}<br>
            Place of supply · {{ $state ?: 'Unknown' }} {{ $code ? '('.$code.')' : '' }}<br>
            @foreach($lines as $line)
                Payment · {{ $line['mode'] }} {{ $line['reference'] }} · {{ $line['date'] }}<br>
            @endforeach
        </div>
    </div>
    <table class="items">
        <thead><tr><th>#</th><th>Particulars</th><th class="n">Amount</th><th class="n">Discount</th><th class="n">Total</th></tr></thead>
        <tbody>
            @foreach($lines as $line)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td><strong>{{ $line['service'] }}</strong>
                        <ul class="svc-sub" id="tags-{{ $loop->index }}">
                            @foreach($line['tags'] as $tag)
                                <li class="{{ !$pdfMode && $loop->index>=3 ? 'h':'' }}">{{ $tag }}</li>
                            @endforeach
                        </ul>
                        @if(!$pdfMode && $line['tags']->count()>3)
                            <button class="more" data-more aria-controls="tags-{{ $loop->index }}">+{{ $line['tags']->count()-3 }} more</button>
                        @endif
                    </td>
                    <td class="n" data-l="Amount"><x-oel.money :amount="$line['amount']"/></td>
                    <td class="n" data-l="Discount"><x-oel.money :amount="$line['discount']"/></td>
                    <td class="n" data-l="Total"><x-oel.money :amount="$line['total']"/></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="totals">
        <div><span>Taxable amount</span><b><x-oel.money :amount="$tax['base']"/></b></div>
        @foreach($tax['parts'] as $label=>$value)
            <div><span>{{ $label }} {{ $tax['rate'] }}%</span><b><x-oel.money :amount="$value"/></b></div>
        @endforeach
        <div class="g"><span>{{ $due ? 'Total payable' : 'Total paid' }}</span><b><x-oel.money :amount="$tax['total']"/></b></div>
    </div>
    <p class="words">{{ $words }}</p>
    <div class="inv-note">
        @if(!$code)State unavailable or unrecognized. IGST applied.<br>@endif
        @foreach($lines as $line)
            @if($line['settled'])
                Payment received{{ $line['mode'] === '—' ? '' : ' through '.$line['mode'] }}{{ $line['reference'] ? ' in our Razorpay account' : '' }} on {{ $line['date'] }}.<br>
            @else
                Payment pending.<br>
            @endif
        @endforeach
        {{ config('oel.invoice_disclaimer') }}
    </div>
    <div class="inv-foot">Computer-generated invoice</div>
</article>
