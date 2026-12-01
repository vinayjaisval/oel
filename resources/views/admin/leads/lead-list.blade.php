@extends('admin.leads.layout')

@section('main-content')
<div class="oel-leads"
     data-list-endpoint="{{ route('leads-filter', ['action' => 'data']) }}"
     data-assign-endpoint="{{ route('assign-leads') }}">
    <main>
        <p class="err" id="ll-error" hidden>Couldn't load the list. Try again.</p>
        <div id="ll-body">
            @include('admin.leads.partials.lead-list-table')
        </div>
    </main>
    <dialog class="card ll-assignment" id="ll-assignment" aria-labelledby="ll-assignment-title" aria-describedby="ll-assignment-message">
        <h2 id="ll-assignment-title">Confirm assignment</h2>
        <p id="ll-assignment-message"></p>
        <p class="err" id="ll-assignment-error" role="alert" hidden></p>
        <div class="ll-assignment-actions">
            <button type="button" class="btn" id="ll-assignment-cancel" autofocus>Cancel</button>
            <button type="button" class="btn go" id="ll-assignment-confirm">Confirm assignment</button>
        </div>
    </dialog>
    <div class="toast" id="toast" role="status"></div>
</div>
@endsection

@section('scripts')
<script defer src="{{ asset('assets/js/leads-list.js') }}?v={{ filemtime(public_path('assets/js/leads-list.js')) }}"></script>
@endsection
