@extends('admin.include.app')

@section('main-content')
    <section class="card p-4">
        <h1>OEL 360</h1>
        @if (!$journey)
            <p>Your counsellor will start your OEL 360 journey after your application is confirmed.</p>
        @else
            <dl>
                @if ($journey->joining_date)
                    <dt>Joining date</dt>
                    <dd>{{ $journey->joining_date }}</dd>
                @endif
                @if (in_array($journey->visa_application, ['In Progress', 'Completed', 'Rejected'], true))
                    <dt>Visa status</dt>
                    <dd>{{ $journey->visa_application }}</dd>
                @endif
            </dl>
        @endif
    </section>
@endsection
