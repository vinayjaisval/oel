        <div class="card filters">
            <x-oel.filter-bar name="q" placeholder="Name, email, phone or invoice no.">
                <select class="sel" name="year" aria-label="Year">
                    <option value="">All years</option>
                    @foreach($years->options() as $option)
                        <option @selected($filterYear && $year==$option)>{{ $option }}</option>
                    @endforeach
                </select>
                <input class="in" type="month" min="{{ $years->first }}-01" max="{{ $years->last }}-12" name="month" aria-label="Month" value="{{ $month }}">
                <input class="in" type="date" min="{{ $years->first }}-01-01" max="{{ $years->last }}-12-31" name="day" aria-label="Day" value="{{ $day }}">
                <select class="sel" name="status" aria-label="Status">
                    <option value="">All statuses</option>
                    <option value="paid" @selected(request('status')==='paid')>Paid</option>
                    <option value="due" @selected(request('status')==='due')>Due</option>
                </select>
                <a class="reset" href="{{ route('accounting',['tab'=>'invoices']) }}" data-period>Reset</a>
                @foreach(['first_name','email','phone_number'] as $legacy)
                    @if(request()->filled($legacy))
                        <a data-period href="{{ request()->fullUrlWithoutQuery([$legacy,'page']) }}">{{ request($legacy) }} ×</a>
                    @endif
                @endforeach
            </x-oel.filter-bar>
        </div>
        <div class="sumg">
            <div class="sc-col">
                @foreach($cards as $key=>[$caption,$summary])
                    <div class="sc {{ $loop->last ? 'act':'' }}" data-summary="{{ $key }}">
                        <small>{{ $caption }}
                            @if($key !== 'year' || request('year') || $month)
                                @php($clear = array_slice(['year','month','day','page'],array_search($key,['year','month','day'])))
                                <a class="x" data-period aria-label="Clear {{ $key }}" title="Clear {{ $key }}"
                                   href="{{ route('accounting',array_diff_key(array_merge(request()->query(),compact('year','month')),array_flip($clear))) }}">×</a>
                            @endif
                        </small>
                        <b><x-oel.money :amount="$summary->total"/></b>
                        <span>{{ $summary->invoices }} {{ Str::plural('invoice',$summary->invoices) }}</span>
                    </div>
                @endforeach
            </div>
            <div class="card daily">
                <div class="card-h"><h2>Daily collection · {{ $month ? \Carbon\Carbon::parse($month.'-01')->format('F Y') : $year }}</h2></div>
                @php($peak = max(1,$daily->max('total')))
                <ul>
                    @forelse($daily as $date)
                        @php($target = $date->day === $day ? null : $date->day)
                        <li><a data-period aria-current="{{ $target ? 'false':'date' }}"
                            href="{{ request()->fullUrlWithQuery(['year'=>$year,'month'=>substr($date->day,0,7),'day'=>$target,'page'=>null]) }}">
                            <span>{{ \Carbon\Carbon::parse($date->day)->format('d M') }}</span>
                            <span class="db"><i style="width:{{ 100*$date->total/$peak }}%"></i></span>
                            <span class="dv"><x-oel.money :amount="$date->total"/></span><span class="dc">{{ $date->invoices }}</span>
                        </a></li>
                    @empty
                        <li class="none">No collection in this period</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="card">
            <div class="card-h"><h2>{{ $title }}</h2><span class="cnt">{{ $students->total() }}</span></div>
            <x-oel.table :empty="$students->isEmpty()" columns="8" message="No invoices match these filters">
                <x-slot:head>
                    <th class="c-x">#</th><th>Date</th><th>Student</th><th>Phone</th><th>Invoice no.</th><th>Amount</th><th>Status</th><th>Actions</th>
                </x-slot:head>
                <x-slot:rows>
                    @foreach($students as $item)
                        @php($linked = $item->user_id && in_array((int)$item->user_id, [(int)$item->lead_id,(int)$item->student_user_id], true))
                        @php($viewable = $linked && auth()->user()->can('accounting.view') && auth()->user()->can('student_amount.view'))
                        @php($params = [$item->lead_id,'payment'=>$item->id,'return'=>request()->getRequestUri()])
                        <tr>
                            <td class="c-x">{{ $students->firstItem()+$loop->index }}</td>
                            <td>{{ $item->created_at->format('d M Y') }}<span class="sub">{{ $item->created_at->format('h:i A') }}</span></td>
                            <td>
                                @if($viewable)
                                    <a class="strong" href="{{ route('view-student-invoice',$params) }}">{{ $item->student_name }}</a>
                                @else
                                    <span class="strong">{{ $item->student_name }}</span>
                                @endif
                                <span class="sub">{{ $item->email }}</span></td>
                            <td data-l="Phone">{{ $item->phone_number }}</td>
                            <td data-l="Invoice">{{ $item->invoice }}<span class="sub">{{ $item->service }}</span></td>
                            <td data-l="Amount">
                                <x-oel.money :amount="$item->amount"/>
                                @if($item->balance > 0)
                                    <span class="sub">Due <x-oel.money :amount="$item->balance"/></span>
                                @endif
                            </td>
                            <td><span class="pill {{ $item->is_due ? 'p-warn':'p-ok' }}">{{ $item->is_due ? 'Due':'Paid' }}</span></td>
                            <td class="c-a">
                                @if($viewable)
                                    <a href="{{ route('view-student-invoice',$params) }}">View</a>
                                    <a href="{{ route('view-student-invoice',$params+['pdf'=>1]) }}">PDF</a>
                                @elseif(!$linked)
                                    <span class="sub">ID mismatch</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-slot:rows>
            </x-oel.table>
            <x-oel.pagination :items="$students" :sizes="[15,25,50,100]"/>
        </div>
