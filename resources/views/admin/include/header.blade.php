<header class="header oel-hd" data-feed="{{ route('notification-center.feed') }}"
        data-read="{{ route('notification-center.read-all') }}">
    <button class="ibtn sb-toggle" aria-haspopup="true" id="menuBtn" type="button" aria-label="Toggle menu" aria-controls="staff-menu" aria-expanded="true"><svg class="ic"><use href="#i-menu"/></svg></button>
    <div class="hd-title"><div class="hd-crumb" id="hCrumb">{{ $section }} › {{ $title }}</div><div class="hd-t" id="pTitle">{{ $title }}</div></div>

    @unless($student)
    <div class="gs" id="gs" data-url="{{ route('header.search') }}"
         data-students="{{ route('student-list') }}" data-leads="{{ route('leads-filter') }}"
         data-programs="{{ $user->can('manage_program.manage_program_view') ? route('manage-program') : '' }}"
         data-lead="{{ route('manage-lead', 'ID') }}" data-course="{{ route('course-details', 'ID') }}"
         data-university="{{ route('view-university', 'ID') }}">
      <svg class="ic" aria-hidden="true"><use href="#i-search"/></svg>
      <input id="gsq" role="combobox" aria-haspopup="listbox" aria-expanded="false" aria-keyshortcuts="Control+k" maxlength="100" type="search" placeholder="Search students, leads, programs…" autocomplete="off" aria-label="Search students, leads, programs and universities" aria-controls="gsPop">
      <kbd>Ctrl K</kbd>
      <button class="ibtn gs-x" id="gsX" type="button" aria-label="Close search"><svg class="ic"><use href="#i-x"/></svg></button>
      <div class="gs-pop" id="gsPop" role="listbox"></div>
    </div>

    @endunless
    <div class="hd-r">
      @unless($student)
      <button class="ibtn gs-m" id="gsOpen" type="button" aria-label="Search" aria-haspopup="listbox" aria-controls="gsPop" aria-expanded="false"><svg class="ic"><use href="#i-search"/></svg></button>
      @if($actions)
      <div class="pop-w staff">
        <button class="btn-new" type="button" data-pop="new" aria-label="New" aria-haspopup="menu" aria-expanded="false"><svg class="ic"><use href="#i-plus"/></svg><span>New</span></button>
        <div class="pop" id="pop-new" role="menu">

          @foreach($actions as [$icon, $label, $url])
            <a class="mi" href="{{ $url }}" role="menuitem"><svg class="ic"><use href="#i-{{ $icon }}"/></svg>{{ $label }}</a>
          @endforeach
        </div>
      </div>
      @endif
      <div class="pop-w">
        <button class="sched {{ $meetings->isNotEmpty() ? 'has' : '' }}" type="button" data-pop="sched" aria-haspopup="dialog" aria-expanded="false" aria-label="Today, {{ $meetings->count() }} scheduled">
          <svg class="ic"><use href="#i-cal"/></svg><span class="lbl">Today</span><b>{{ $meetings->count() }}</b>
        </button>
        <div class="pop wide" id="pop-sched" role="dialog" aria-label="Today's schedule">
          <div class="pop-h">Today’s schedule <span class="link">{{ now('Asia/Kolkata')->format('D, j M') }}</span></div>
          @forelse($meetings as $meeting)
            <div class="ev">
              <time>{{ $meeting->time }}</time>
              <div><b>Online meeting</b><small>{{ $meeting->name }}</small></div>
              @if($meeting->phone)<a class="go" href="tel:{{ preg_replace('/[^0-9+]/', '', $meeting->phone) }}">Call</a>@endif
              @if($meeting->meeting_link)<a class="go join" href="{{ route('join.meeting', $meeting->id) }}">Join</a>@endif
            </div>
          @empty
            <div class="p-empty">No meetings scheduled today.</div>
          @endforelse
          <div class="pop-f"><a class="link" href="{{ route('online-meetings') }}">Open online meetings →</a></div>
        </div>
      </div>
      <div class="pop-w hd-globe-w">
        <button class="ibtn" type="button" data-pop="lang" aria-haspopup="menu" aria-expanded="false" aria-label="Website"><svg class="ic"><use href="#i-globe"/></svg></button>
        <div class="pop" id="pop-lang" role="menu"><a class="mi" href="{{ url('/') }}" role="menuitem">Visit website</a></div>
      </div>
      @endunless
      <div class="pop-w">
        <button class="ibtn bell" type="button" data-pop="notif" aria-haspopup="dialog" aria-expanded="false" aria-label="Notifications, {{ $unread }} unread"><svg class="ic"><use href="#i-bell"/></svg><i id="bellN" @if(!$unread) hidden @endif>{{ $unread > 99 ? '99+' : $unread }}</i></button>
        <div class="pop wide" id="pop-notif" role="dialog" aria-label="Notifications">
          <div class="pop-h">Notifications <button class="link" id="markAll" type="button">Mark all as read</button></div>
          <div class="tabs" role="tablist" id="ntabs">
            <button class="tab" role="tab" aria-controls="nlist" data-t="all" aria-selected="true">All</button>
            @unless($student)<button class="tab staff" role="tab" aria-controls="nlist" data-t="lead" aria-selected="false">Leads</button>@endunless
            <button class="tab" role="tab" aria-controls="nlist" data-t="pay" aria-selected="false">Payments</button>
            <button class="tab" role="tab" aria-controls="nlist" data-t="doc" aria-selected="false">Documents</button>
          </div>

          <div class="nl" id="nlist" role="tabpanel" aria-live="polite"></div>
          <div class="pop-f"><a class="link" href="{{ route('notification-center.index') }}">View all notifications →</a></div>
        </div>
      </div>
      <div class="pop-w">
        <button class="who" type="button" data-pop="user" aria-haspopup="menu" aria-expanded="false" aria-label="Account menu">
          <span class="av" id="hAv">{{ $initials }}</span><span class="nm"><b id="hName">{{ $user->name }}</b><small id="hRole">{{ $role }}</small></span><svg class="chev" aria-hidden="true"><use href="#i-chev"/></svg>
        </button>
        <div class="pop" id="pop-user" role="menu">
          <div class="uh"><span class="av" id="uhAv">{{ $initials }}</span><div><b id="uhName">{{ $user->name }}</b><small id="uhMail">{{ $role }} · {{ $user->email }}</small></div></div>
          <div class="sep"></div>
          <a class="mi" href="{{ $profile }}" role="menuitem"><svg class="ic"><use href="#i-user"/></svg>My profile</a>
          <a class="mi staff" href="{{ route('profile.edit') }}#current_password" role="menuitem" ><svg class="ic"><use href="#i-key"/></svg>Change password</a>
          <div class="mi"><svg class="ic"><use href="#i-sun"/></svg>Sidebar colour<div class="seg" id="seg"><button type="button" data-theme="navy">Navy</button><button type="button" data-theme="light">Light</button></div></div>

          @unless($student)<a class="mi lang-row" href="{{ url('/') }}" role="menuitem"><svg class="ic"><use href="#i-globe"/></svg>Visit website</a>@endunless
          <button class="mi" type="button" id="kbBtn" aria-expanded="false" aria-controls="hdKeys"><svg class="ic"><use href="#i-key"/></svg>Keyboard shortcuts<small>?</small></button>
          <div id="hdKeys" class="p-empty" hidden>
            @unless($student)<kbd>Ctrl K</kbd> Global search<br>@endunless
            <kbd>/</kbd> Search menu<br><kbd>Esc</kbd> Close
          </div>
          @if(session()->has('admin_user'))
            <a class="mi" href="{{ route('revert_to_admin') }}" role="menuitem"><svg class="ic"><use href="#i-revert"/></svg>Revert to Admin</a>
          @endif
          <div class="sep"></div>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="mi danger" type="submit" role="menuitem"><svg class="ic"><use href="#i-out"/></svg>Log out</button>
          </form>
        </div>
      </div>
    </div>
    @if($todayLead > 0)
      <audio id="leadSound" preload="none" src="{{ asset('assets/noti.mp3') }}"></audio>
      <div class="lead-reminder" role="status" hidden>
        <a href="{{ route('leads-filter', ['lead_status' => 1]) }}">{{ $todayLead }} new {{ Str::plural('lead', $todayLead) }}</a>
        <button class="ibtn" type="button" aria-label="Dismiss reminder"><svg class="ic"><use href="#i-x"/></svg></button>
      </div>
    @endif
</header>
