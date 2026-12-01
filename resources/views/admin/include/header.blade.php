@php
    $user = Auth::user();
    $franchise = $user->hasRole('agent') ? DB::table('agents')->where('email', $user->email)->first() : null;
@endphp

<!-- ================== HEADER START ================== -->
<div class="header">

    <div class="header-left">
        <a href="{{ url('/') }}" class="logo2">
            <img src="{{ asset('assets/img/loo.png') }}" width="40%" alt="Logo">
        </a>
    </div>

    <a id="toggle_btn" href="javascript:void(0);">
        <span class="bar-icon"><span></span><span></span><span></span></span>
    </a>

    <div class="page-title-box">
        <h3>Overseas Education Lane</h3>
    </div>

    <a id="mobile_btn" class="mobile_btn" href="#sidebar">
        <i class="fa-solid fa-bars"></i>
    </a>

    <ul class="nav user-menu crm-header-menu">

        <li>
            <a href="{{ route('online-meetings') }}" class="nav-link">
                <i class="fa-solid fa-video"></i>
                @if(isset($todayMeetingCount))
                <span style="margin-left:10px; font-size:13px; color:#fff; background:#212529; padding:8px 10px; border-radius:8px;">
                    Today: {{ $todayMeetingCount }} scheduled
                </span>
                @endif
            </a>

        </li>


        <li>
            <a href="{{ url('/') }}" class="nav-link">
                <i class="fa-solid fa-globe"></i>

            </a>
        </li>

        @include('admin.notifications.bell')

        <!-- User -->
        <li class="nav-item dropdown has-arrow main-drop">
            <a href="#" class="dropdown-toggle nav-link" data-bs-toggle="dropdown">
                <span>{{ ucfirst($user->name) }} - {{ $user->roles->pluck('name')->join(', ') }}</span>
            </a>

            <div class="dropdown-menu">
                @if($franchise)
                <a class="dropdown-item" href="{{ url('franchise/edit-franchise/'.$franchise->id) }}">My Profile</a>
                @endif
                <a class="dropdown-item" href="{{ route('logout') }}">Logout</a>
            </div>
        </li>

    </ul>
</div>
