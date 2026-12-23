<aside class="acct no-print" aria-label="Student account">
    <div class="card">
        <div class="card-h"><h2>Student account</h2></div>
        <div class="acct-b">
            <div class="who">
                <span class="av" aria-hidden="true">{{ collect(preg_split('/\s+/', trim($student->name)))->take(2)->map(fn($word)=>mb_strtoupper(mb_substr($word,0,1)))->join('') }}</span>
                <div><b>{{ $student->name }}</b><small>{{ $student->email }}</small></div>
            </div>
            <div class="acct-k">
                <div><small>Total paid</small><b><x-oel.money :amount="$payment->total_paid"/></b></div>
                <div class="due"><small>Due</small><b><x-oel.money :amount="$payment->total_due"/></b></div>
            </div>
            <h3>Services taken ({{ $ledger->count() }})</h3>
            <ul class="led">
                @foreach($ledger as $entry)
                    <li class="{{ $entry->id == $payment->id ? 'on':'' }}">
                        <a href="{{ route('view-student-invoice',[$student->id,'payment'=>$entry->id,'return'=>parse_url($back, PHP_URL_PATH).'?'.parse_url($back, PHP_URL_QUERY)]) }}"
                           @if($entry->id == $payment->id) aria-current="page" @endif>
                            <span><b>{{ $entry->service }}</b><small>{{ $entry->created_at->format('d M Y') }} · {{ $number }}</small></span>
                            <span class="r">
                                <b><x-oel.money :amount="$entry->panding > 0 ? $entry->panding : $entry->amount"/></b>
                                <span class="pill {{ $entry->is_due ? 'p-warn':'p-ok' }}">{{ $entry->is_due ? 'Due':'Paid' }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            @if($staff)
                <div class="acct-a">
                    <a class="btn" href="{{ route('student-list',['student'=>$student->id,'tab'=>'payments']) }}">Open in Students</a>
                    @if($payment->total_due > 0)
                        @php($pending = $ledger->where('successful',1)->where('panding','>',0)->unique('link_id'))
                        <form action="{{ route('resend-payment-link') }}" method="post" data-reminder>
                            @csrf
                            @if($pending->count()>1)
                                <select name="payment_id" class="sel" aria-label="Outstanding service">
                                    @foreach($pending as $link)
                                        <option value="{{ $link->link_id }}">{{ $link->service }} · {{ $link->created_at->format('d M Y') }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="hidden" name="payment_id" value="{{ $pending->first()->link_id }}">
                            @endif
                            <button type="submit" class="btn pri">Send payment link</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>
</aside>
