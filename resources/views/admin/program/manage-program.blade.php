@extends('admin.include.app')
@section('style')
<link rel="stylesheet" href="{{ asset('assets/css/oel-programs.css') }}?v={{ filemtime(public_path('assets/css/oel-programs.css')) }}">
@endsection
@section('main-content')
<div class="oel-prg" data-url="{{ route('manage-program') }}" data-toggle-url="{{ route('toggle.approval') }}"
     data-read="{{ route('get-program-commission') }}" data-save="{{ route('update-program-commission') }}">
  @if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
  <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
  <symbol id="i-star" viewBox="0 0 24 24"><path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></symbol>
  <symbol id="i-fee" viewBox="0 0 24 24"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/></symbol>
  <symbol id="i-edit" viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/></symbol>
  <symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
  <symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></symbol>
  <symbol id="i-filter" viewBox="0 0 24 24"><path d="M4 5h16l-6 8v5l-4 2v-7z"/></symbol>
  <symbol id="i-down" viewBox="0 0 24 24"><path d="M12 4v12M7 11l5 5 5-5M4 20h16"/></symbol>
  <symbol id="i-up" viewBox="0 0 24 24"><path d="M12 16V4M7 9l5-5 5 5M4 20h16"/></symbol>
  <symbol id="i-sort" viewBox="0 0 24 24"><path d="m8 9 4-4 4 4M8 15l4 4 4-4"/></symbol>
</svg>

  <div class="ph">
    <div><h1>Manage Program</h1><p>All programs, approvals and programs that need updating, in one place.</p></div>
    <div class="sp"></div>
    @can('programs.create')
    <a class="btn pri" aria-label="Add program" href="{{ route('add-program') }}"><svg class="ic"><use href="#i-plus"/></svg><span>Add program</span></a>
    @endcan
  </div>

  <div class="stats" id="stats">
    <button class="stat" data-tab="all" data-ap=""><small>Total programs</small><b id="sTot">{{ number_format($stats['total']) }}</b></button>
    <button class="stat" data-tab="all" data-ap="approve"><small><span class="dot" style="background:#22c55e"></span>Approved</small><b id="sApp" style="color:var(--ok)">{{ number_format($stats['approved']) }}</b></button>
    <button class="stat" data-tab="pending"><small><span class="dot" style="background:#f59e0b"></span>Pending approval</small><b id="sPen" style="color:var(--warn)">{{ number_format($stats['pending']) }}</b><em>Review →</em></button>
    <button class="stat w" data-tab="update"><small><span class="dot" style="background:#ea580c"></span>Needs update</small><b id="sUpd">{{ number_format($stats['update']) }}</b><em>Fix →</em></button>
  </div>

  <div class="fc" id="fc">
    <button class="btn ftog" id="fTog" type="button" aria-expanded="false" aria-controls="ff"><svg class="ic"><use href="#i-filter"/></svg>Filters<span id="fCount"></span></button>
    <form class="fg" id="ff" autocomplete="off">
      <label>Program name<input name="program_name" placeholder="e.g. MBA"></label>
      <label>University name<input name="univerisity_name" placeholder="e.g. FOM Hochschule"></label>
      <label id="rsnF" hidden>Reject reason<select name="reason" disabled><option value="">All reasons</option>
        @foreach (\App\Models\Program::REASONS as $reason)
          <option>{{ $reason }}</option>
        @endforeach
      </select></label>
      <label id="apF">Approval<select name="approve_status"><option value="">All</option><option value="approve">Approved</option><option value="unapprove">Unapproved</option><option value="rejected">Rejected</option><option value="unapprove_including_null">Unapproved (including unset)</option></select></label>
      <label>Added by<select name="user_id"><option value="">All users</option>
        @foreach ($users as $user)
          <option value="{{ $user->id }}">{{ $user->name }}</option>
        @endforeach
      </select></label>
      <label>From date<input type="date" name="from_date"></label>
      <label>To date<input type="date" name="to_date"></label>
    </form>
    <div class="fa"><small id="fNote"></small><button class="btn" id="fReset" type="button">Reset</button><button class="btn pri" id="fApply" type="submit" form="ff">Apply filters</button></div>
  </div>

  <div class="tabs" role="tablist">
    <button class="tab" role="tab" data-tab="all">All programs <span class="n" id="tAll">{{ number_format($stats['total']) }}</span></button>
    <button class="tab" role="tab" data-tab="pending">Pending approval <span class="n w" id="tPen">{{ number_format($stats['pending']) }}</span></button>
    <button class="tab" role="tab" data-tab="update">Needs update <span class="n w" id="tUpd">{{ number_format($stats['update']) }}</span></button>
    <button class="tab" role="tab" data-tab="rejected">Rejected <span class="n r" id="tRej">{{ number_format($stats['rejected']) }}</span></button>
  </div>

  <div class="card" id="results" aria-live="polite">Loading programs&hellip;</div>
  <template id="actions">
    <div class="acts">
      <a class="ib star" href="{{ route('edit-score-program', 'ROW') }}" data-tip="Score" aria-label="Score"><svg class="ic"><use href="#i-star"/></svg></a>
      <button class="ib" data-act="commission" data-tip="Commission" aria-label="Commission">$</button>
      @can('programs.update')
        <a class="ib" href="{{ route('edit-program', 'ROW') }}" data-tip="Edit" aria-label="Edit"><svg class="ic"><use href="#i-edit"/></svg></a>
      @endcan
    </div>
  </template>
  <dialog class="bx" id="rej" aria-labelledby="rejT">
    <form>
    <h3 id="rejT">Reject program</h3>
    <p id="rejSub"></p>
    <div class="fld"><label for="rejR">Reason *</label>
      <select id="rejR" required><option value="">Choose a reason</option>@foreach (\App\Models\Program::REASONS as $reason)
          <option>{{ $reason }}</option>
        @endforeach</select></div>
    <div class="fld"><label for="rejN">Note (optional)</label><textarea id="rejN" maxlength="950"></textarea></div>
      <div class="mf"><button type="button" class="btn" data-close>Cancel</button><button class="btn bad">Reject</button></div>
    </form>
  </dialog>
  <dialog class="bx" id="commission" aria-labelledby="commissionTitle">
    <h3 id="commissionTitle">Program commission</h3>
    <form>
      <input type="hidden" name="program_commission_id">
      @foreach ([
        'commission' => 'Program commission',
        'commission_for_program_payment_to_franchise' => 'Franchise when student pays',
        'commission_for_added_program_payment_to_franchise' => 'Franchise for added program or university',
        'commission_for_program_payment_to_counselor' => 'Counselor for added program or university',
      ] as $field => $label)
        <label class="fld">{{ $label }} (%)<input type="number" step="any" name="{{ $field }}"></label>
      @endforeach
      <p role="alert"></p>
      <div class="mf"><button type="button" class="btn" data-close>Cancel</button><button class="btn pri">Save</button></div>
    </form>
  </dialog>
  <div class="toast" id="programToast" role="status"><span id="tMsg"></span><button id="tUndo" hidden>Undo</button></div>
</div>
@endsection
@section('scripts')
<script defer src="{{ asset('assets/js/oel-programs.js') }}?v={{ filemtime(public_path('assets/js/oel-programs.js')) }}"></script>
@endsection
