@extends('admin.student.portal')

@section('main-content')
    @if (!$journey)
        <div class="card sec">
            <div class="empty">Your counsellor will start your OEL 360 journey after your application is confirmed.</div>
        </div>
    @else
        <section class="card sec" aria-label="Journey details">
            <div class="hd"><b>Journey details</b></div>
            @if ($journey->joining_date)
                <div class="kv2"><span>Joining date</span><span>{{ $journey->joining_date }}</span></div>
            @endif
            @if (in_array($journey->visa_application, ['In Progress', 'Completed', 'Rejected'], true))
                <div class="kv2"><span>Visa status</span><span>{{ $journey->visa_application }}</span></div>
            @endif
        </section>
    @endif
@endsection
