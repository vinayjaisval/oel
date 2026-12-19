@extends('admin.student.portal')

@section('student-content')
    @if (!$journey)
        <section class="card sec">
            <div class="empty">Your counsellor will start your OEL 360 journey after your application is confirmed.</div>
        </section>
    @else
        @php
            $university = $program?->university_name;
            $subtitle = collect([$university?->university_name, $university?->country?->name, $journey->joining_date ? 'Intake '.$journey->joining_date : null])->filter()->implode(' · ');
            $titles = collect($timeline['steps'])->flatten(1)->pluck(0);
            $total = $titles->count();
            $current = $timeline['current'];
            $number = $current ? $titles->search($current) + 1 : $total;
            $progress = (int) round($timeline['completed'] / $total * 100);
        @endphp
        <div class="card hero">
            <span class="av" aria-hidden="true">{{ $university ? mb_strtoupper(mb_substr($university->university_name, 0, 2)) : 'OEL' }}</span>
            <div class="journey-title">
                <h2>{{ $program?->name ?? 'Your application journey' }}</h2>
                @if ($subtitle)<div class="sub">{{ $subtitle }}</div>@endif
            </div>
            @include('admin.student.profile-meter', ['percent' => $progress, 'label' => $current ? "Step $number of $total · $current" : 'Journey complete'])
        </div>
        @if ($timeline['visaRejected'])
            <div class="note n-bad" role="status">Your visa application was rejected. Contact your counsellor about your next steps.</div>
        @endif
        <div class="journey">
            <div class="card">
                @php($index = 0)
                @foreach ($timeline['steps'] as $group => $steps)
                    <section class="tl" aria-label="{{ $group }}">
                        <h4>{{ strtoupper($group) }}</h4>
                        <ol class="journey-list">
                            @foreach ($steps as [$title, $detail, $done])
                                @php(++$index)
                                <li @class(['done' => $done, 'cur' => $title === $current, 'up' => !$done && $title !== $current, 'last' => $loop->last])>
                                    <span class="dot" aria-hidden="true">{{ $done ? '✓' : $index }}</span>
                                    <div>
                                        <div class="t">{{ $title }} @if ($title === $current)<span class="pill p-info">Now</span>@endif</div>
                                        <div class="d">{{ $detail ?? ($done ? 'Complete' : ($title === $current ? 'Awaiting an update' : 'Upcoming')) }}</div>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endforeach
            </div>
            <div class="items">
                <section class="card sec">
                    <div class="hd"><b>What’s next</b></div>
                    <p>{{ $current ? 'Your counsellor will contact you about '.$current.'.' : 'Your OEL 360 journey is complete.' }}</p>
                </section>
                <section class="card sec">
                    <div class="hd">
                        <b>Payments</b>
                        @if ($ledger->isNotEmpty())
                            @if ($ledger->contains('paid', false))
                                <span class="pill p-warn">Due</span>
                            @else
                                <span class="pill p-ok">Paid</span>
                            @endif
                        @endif
                    </div>
                    @forelse ($ledger as $line)
                        <div class="kv2">
                            <span>{{ $line['service'] }}</span>
                            <span>{{ is_numeric($line['amount']) ? '₹'.number_format($line['amount'], 2) : '' }}
                                <span @class(['pill', 'p-ok' => $line['paid'], 'p-warn' => !$line['paid']])>{{ $line['paid'] ? 'Paid' : 'Due' }}</span>
                            </span>
                        </div>
                        @if (!$line['paid'] && $line['payUrl'])
                            <a class="btn go" href="{{ $line['payUrl'] }}">Pay now</a>
                        @endif
                    @empty
                        <p>No service payments are listed yet.</p>
                    @endforelse
                    @if ($ledger->isNotEmpty())
                        <div class="kv2">
                            <span><b>Paid / due</b></span>
                            <span>₹{{ number_format($ledger->where('paid', true)->sum('amount'), 2) }} / ₹{{ number_format($ledger->where('paid', false)->sum('amount'), 2) }}</span>
                        </div>
                    @endif
                    <a class="btn" href="{{ route('applied-program') }}" data-student-tab="applied-program">View application payments</a>
                </section>
                @include('admin.student.journey-counsellor')
            </div>
        </div>
    @endif
    @if (!$journey)
        @include('admin.student.journey-counsellor')
    @endif
@endsection
