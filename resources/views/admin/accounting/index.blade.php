@extends('admin.include.app')
@section('style')
<link rel="stylesheet" href="{{ asset('assets/css/oel-accounting.css') }}?v={{ filemtime(public_path('assets/css/oel-accounting.css')) }}">
<script defer src="{{ asset('assets/js/oel-accounting.js') }}?v={{ filemtime(public_path('assets/js/oel-accounting.js')) }}"></script>
@endsection
@section('main-content')
<div class="oel-ui finance">
    <x-oel.page-header crumb="Finance" title="Accounting" subtitle="Money collected from students, by service and month.">
        <x-slot:actions>
            <form method="get">
                <select name="year" class="sel" aria-label="Monthly collection year" data-chart-year>
                    @foreach(range(max($year,now()->year),min($year,now()->year-10)) as $option)
                        <option @selected($option==$year)>{{ $option }}</option>
                    @endforeach
                </select>
            </form>
        </x-slot:actions>
    </x-oel.page-header>
    <div class="kpis">
        <x-oel.kpi class="hero" label="Total collected" detail="All time · Across eight services"><x-oel.money :amount="array_sum($totals)"/></x-oel.kpi>
        <x-oel.kpi class="due" label="Due amount">
            <x-oel.money :amount="$due"/>
            <x-slot:detail><a href="{{ route('student-review',['status'=>'due']) }}">See who owes →</a></x-slot:detail>
        </x-oel.kpi>
        <x-oel.kpi label="This month" :detail="now()->format('F Y')"><x-oel.money :amount="$current"/></x-oel.kpi>
    </div>
    <div class="grid2">
        <div class="card">
            <div class="card-h"><h2>Monthly collection · {{ $year }}</h2><span class="sp"></span>
                <button type="button" class="linkbtn" data-chart-switch aria-expanded="false" aria-controls="monthly-table">Show as table</button>
            </div>
            <div class="legend">
                @foreach($services as $id=>$label)
                    <span><i style="background:{{ $colors[$id] }}"></i>{{ $label }}</span>
                @endforeach
            </div>
            @php
                $peak = max(1,max(array_map('array_sum',$monthly)));
            @endphp
            <div class="chart">
                <svg viewBox="0 0 600 315" role="group" aria-label="Monthly collections in rupees">
                    @foreach(range(0,4) as $tick)
                        <path d="M10 {{ 260-$tick*60 }}h580" stroke="#e7eaf3"/>
                    @endforeach
                    @foreach($monthly as $m=>$values)
                        @php
                            $x = 15+48*($m-1);
                            $y = 260;
                            $total = array_sum($values);
                            $height = $total*240/$peak;
                            $name = date('M',mktime(0,0,0,$m,1));
                            $segments = array_filter($values,fn($v)=>$v>0);
                        @endphp
                        <g tabindex="0" data-month="{{ $m }}" aria-label="{{ $name }} ₹{{ $total }}" aria-describedby="tip-{{ $m }}">
                            <rect x="{{ $x }}" width="46" height="300" fill="transparent"/>
                            <clipPath id="cap-{{ $m }}"><rect x="{{ $x+7 }}" y="{{ 260-$height }}" width="32" height="{{ $height+6 }}" rx="5"/></clipPath>
                            @foreach($segments as $id=>$value)
                                @php
                                    $h = $value*240/$peak;
                                    $y -= $h;
                                @endphp
                                <rect clip-path="url(#cap-{{ $m }})" x="{{ $x+7 }}" y="{{ $y }}" width="32"
                                      height="{{ $loop->first ? $h : max($h/2,$h-2) }}" fill="{{ $colors[$id] }}"/>
                            @endforeach
                            <text x="{{ $x+23 }}" y="285" text-anchor="middle" fill="#64748b">{{ $name }}</text>
                        </g>
                    @endforeach
                </svg>
                @foreach($monthly as $m=>$values)
                    <div class="tip" role="tooltip" id="tip-{{ $m }}">
                        <b>{{ date('F',mktime(0,0,0,$m,1)) }} {{ $year }}</b>
                        @foreach($services as $id=>$label)
                            <div><span><i style="background:{{ $colors[$id] }}"></i>{{ $label }}</span><x-oel.money :amount="$values[$id]"/></div>
                        @endforeach
                        <div class="t"><span>Total</span><x-oel.money :amount="array_sum($values)"/></div>
                    </div>
                @endforeach
            </div>
            <div id="monthly-table" hidden>
                @foreach($monthly as $m=>$values)
                    <details open><summary>{{ date('F',mktime(0,0,0,$m,1)) }} · <x-oel.money :amount="array_sum($values)"/></summary>
                        <table><tbody>
                            @foreach($services as $id=>$label)
                                <tr><th scope="row">{{ $label }}</th><td class="n"><x-oel.money :amount="$values[$id]"/></td></tr>
                            @endforeach
                        </tbody></table>
                    </details>
                @endforeach
            </div>
        </div>
        <div class="card"><div class="card-h"><h2>By service</h2></div>
            <ul class="svc">
                @foreach($services as $id=>$label)
                    <li class="{{ $totals[$id] ? '' : 'zero' }}">
                        <span class="sw" style="background:{{ $totals[$id] ? $colors[$id] : '#e2e8f0' }}"></span>
                        <span class="nm">{{ $label }}</span><span class="v"><x-oel.money :amount="$totals[$id]"/></span>
                        @if($totals[$id])
                            <span class="bar"><i style="background:{{ $colors[$id] }};width:{{ 100*$totals[$id]/max(1,max($totals)) }}%"></i></span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="card">
        <div class="card-h"><h2>Recent invoices</h2><span class="sp"></span><a href="{{ route('student-review') }}">View all →</a></div>
        <x-oel.table :empty="$recent->isEmpty()" columns="5" message="No recent invoices">
            <x-slot:head><th>Date</th><th>Student</th><th>Service</th><th>Amount</th><th>Action</th></x-slot:head>
            <x-slot:rows>
                @foreach($recent as $row)
                    <tr>
                        <td>{{ $row->created_at->format('d M Y') }}</td><td data-l="Student">{{ $row->student_name }}</td>
                        <td data-l="Service">{{ $row->paymentLink?->master_services?->name ?? '—' }}</td>
                        <td data-l="Amount"><x-oel.money :amount="$row->amount"/></td>
                        <td>@if(auth()->user()->can('accounting.view') && auth()->user()->can('student_amount.view'))<a href="{{ route('view-student-invoice',[$row->lead_id,'payment'=>$row->id]) }}">View</a>@endif</td>
                    </tr>
                @endforeach
            </x-slot:rows>
        </x-oel.table>
    </div>
</div>
@endsection
