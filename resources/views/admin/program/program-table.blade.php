@php
    $update = $tab === 'update';
    $pending = $tab === 'pending';
    $title = $update ? 'Programs that need an update' : ($pending ? 'Pending approval' : 'All Programs');
    $empty = $update ? 'All programs are up to date' : ($pending ? 'Nothing waiting for approval' : 'No programs match these filters');
    $review = $tab === 'rejected';
    if ($review) {
        $title = 'Rejected programs';
        $empty = 'No rejected programs';
    }
    $canApprove = auth()->user()->can('approve_program.approve_program_view');
    $canEdit = auth()->user()->can('programs.update');
@endphp
<div class="lh"><h2>{{ $title }}</h2><span class="cnt">{{ number_format($program->total()) }}</span></div>
@if ($program->isEmpty())
    <div class="empty">
        <b>{{ request()->anyFilled(['program_name','univerisity_name','user_id','from_date','to_date','approve_status','reason']) ? 'No programs match these filters' : $empty }}</b>
        <button class="btn" data-reset>Reset</button>
    </div>
@else
    @if ($update)
        <div class="info">These programs were last updated more than two months ago. Save a program to remove it from this list.</div>
    @endif
    <div class="tw {{ $review ? 'reviews' : '' }}">
    <table>
        <thead><tr>
            <th>#</th><th>Program</th><th>University</th>
            @if ($update)
                <th>What needs updating</th>
            @elseif ($review)
                <th>Reason</th>
            @else
                <th>Level</th><th>Scholarship</th>
            @endif
            <th>{{ $review ? 'Rejected' : 'Status' }}</th><th class="c-a">Actions</th>
        </tr></thead>
        <tbody>
        @foreach ($program as $item)
            @php
                $intake = $item->intake;
                if (is_numeric($intake) && $intake >= 1 && $intake <= 12) {
                    $intake = date('M', mktime(0, 0, 0, $intake, 1));
                }
                $approved = (bool) $item->is_approved;
                [$reason, $note] = $item->rejectionDetails();
                $rejected = !$approved && $item->rejection_reason !== null;
            @endphp
            <tr data-id="{{ $item->id }}">
                <td class="c-n">{{ $program->firstItem() + $loop->index }}</td>
                <td class="c-p"><div class="pn">{{ $item->name }}</div>
                    <div class="pm">{{ implode(' · ', array_filter([$item->length, trim($intake.' '.$item->year), $review ? 'added by '.($item->user->name ?? 'Unknown') : null])) }}</div>
                    @if ($update)
                        <div class="upd">Last updated {{ $item->updated_at->format('d M Y') }} · Added by {{ $item->user->name ?? 'Unknown' }}</div>
                    @endif
                </td>
                <td class="c-u"><div class="un">{{ $item->school->university_name ?? '—' }}</div></td>
                @if ($update)
                    <td class="c-l"><div class="why"><span>Not updated in 2+ months</span></div></td>
                @elseif ($review)
                    <td class="c-l rsn">
                        <b>{{ $reason }}</b>
                        @if ($note !== null)<p>{{ $note }}</p>@endif
                        @if ($canApprove)
                            <button class="lnk" data-act="reason">Change reason</button>
                        @endif
                    </td>
                @else
                    @php($level = $item->programLevel->name ?? '—')
                    <td class="c-l"><span class="tag {{ $level === 'Postgraduate' ? 't-pg' : ($level === 'Undergraduate' ? 't-ug' : 't-pro') }}">{{ $level }}</span></td>
                    <td class="c-s"><span class="tag {{ $item->scholarship_available ? 't-yes' : 't-no' }}">{{ $item->scholarship_available ? 'Yes' : 'No' }}</span></td>
                @endif
                <td class="c-st">
                    @if ($review)
                        <span class="st rej"><i></i>Rejected</span>
                        <small>{{ $item->rejected_at ? $item->rejected_at->format('Y-m-d').' · by '.($item->reviewer->name ?? 'Unknown') : 'Review details unavailable' }}</small>
                    @elseif ($pending && $canApprove)
                        <div class="pen-acts"><button class="btn sm ok" data-act="approve">Approve</button><button class="btn sm bad" data-act="reject">Reject</button></div>
                    @else
                        <div class="stc">
                            @if (!$update && $canApprove)
                                <button class="tgl" role="switch" data-act="toggle" aria-label="Program approval" aria-checked="{{ $approved ? 'true' : 'false' }}"></button>
                            @endif
                            @if ($rejected)
                                <span class="st rej" tabindex="0" title="{{ $reason }}" aria-describedby="why-{{ $item->id }}">Rejected</span>
                                <span id="why-{{ $item->id }}" role="tooltip">{{ $reason }}</span>
                            @else
                                <span class="st {{ $approved ? 'ok' : 'pen' }}">{{ $approved ? 'Approved' : 'Pending' }}</span>
                            @endif
                        </div>
                    @endif
                </td>
                <td class="c-a">
                    @if ($review)
                        <div class="acts">
                            @if ($canApprove)
                                <button class="btn sm ok" data-act="approve"><svg class="ic"><use href="#i-check"/></svg>Approve</button>
                            @endif
                            @if ($canEdit)
                                <a class="btn sm" href="{{ route('edit-program', [$item->id, 'resubmit' => 1]) }}"><svg class="ic"><use href="#i-edit"/></svg>Edit &amp; resubmit</a>
                            @endif
                        </div>
                    @elseif ($update && $canEdit)
                        <a class="btn pri sm" href="{{ route('edit-program', $item->id) }}">Update</a>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
@endif
<div class="pg">
    <span>{{ $program->firstItem() ?? 0 }}–{{ $program->lastItem() ?? 0 }} of {{ number_format($program->total()) }}</span>
    <select class="sel" id="pgSize" aria-label="Rows per page">
        @foreach ([25,50,100] as $size)
            <option @selected($program->perPage() === $size)>{{ $size }}</option>
        @endforeach
    </select>
    <div class="sp"></div>
    <nav aria-label="Pages">
        @php($page = $program->currentPage())
        <button data-page="{{ $page - 1 }}" aria-label="Previous" @disabled($page === 1)>‹</button>
        @for ($i = max(1, $page - 1); $i <= min($program->lastPage(), $page + 1); $i++)
            <button data-page="{{ $i }}" @if ($page === $i) aria-current="page" @endif>{{ $i }}</button>
        @endfor
        <button data-page="{{ $page + 1 }}" aria-label="Next" @disabled(!$program->hasMorePages())>›</button>
    </nav>
</div>
