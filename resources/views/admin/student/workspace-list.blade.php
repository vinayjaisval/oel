@php
    use App\Support\StudentWorkspace;
    $journey = auth()->user()->can('oel_360.view') && auth()->user()->can('oel_apply.view');
    $page = $student_profile->currentPage();
    $last = $student_profile->lastPage();
@endphp
<div class="tw">
<table>
    <thead><tr><th>Student</th><th>Phone</th><th>Stage</th><th>Progress</th><th>Payment</th><th>Counsellor</th><th>Updated</th><th></th></tr></thead>
    <tbody>
    @forelse ($student_profile as $item)
        @php
            $name = trim($item->first_name.' '.$item->last_name);
            $initials = mb_strtoupper(mb_substr($item->first_name, 0, 1).mb_substr($item->last_name ?? '', 0, 1));
            $target = $journey && $item->profile_complete && $item->status_threesixty ? 'journey' : 'overview';
        @endphp
        <tr role="link" tabindex="0" data-student="{{ $item->user_id }}" data-tab="{{ $target }}" aria-label="Open {{ $name }}">
            <td class="c-w"><div class="who"><span class="av">{{ $initials }}</span><span><b>{{ $name }}</b><small>{{ $item->email }}</small></span></div></td>
            <td class="c-ph"><span class="ph-n">{{ $item->phone_number }}</span></td>
            <td class="c-s"><span class="pill {{ StudentWorkspace::COLORS[$item->stage] }}">{{ StudentWorkspace::label($item->stage, $item->steps) }}</span></td>
            <td class="c-p"><div class="prog"><span class="bar"><i style="width:{{ 10 * $item->steps }}%"></i></span><small>{{ $item->steps }}/10</small></div></td>
            <td class="c-y"><div class="pay"><span class="pill {{ StudentWorkspace::COLORS[$item->pay_state] }}">{{ StudentWorkspace::PAYMENTS[$item->pay_state] }}</span>
                @if ($item->paid)<small>&#8377;{{ number_format($item->paid, fmod($item->paid, 1) ? 2 : 0) }} paid</small>@endif
            </div></td>
            <td class="c-c">{{ $item->counsellor?->name ?? '-' }}</td>
            <td class="c-u">{{ $item->updated_at?->format('d M Y') }}</td>
            <td class="c-g"><svg class="ic go"><use href="#i-chev"/></svg></td>
        </tr>
    @empty
        <tr><td colspan="8" class="empty">No students match these filters.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
<div class="pg" data-current="{{ $page }}">
    <span>{{ $student_profile->firstItem() ?? 0 }}&ndash;{{ $student_profile->lastItem() ?? 0 }} of {{ number_format($student_profile->total()) }} students</span>
    <select class="sel" name="size" aria-label="Rows per page">
        @foreach ([25, 50, 100] as $size)
            <option @selected($student_profile->perPage() === $size)>{{ $size }}</option>
        @endforeach
    </select>
    <div class="sp"></div>
    <nav aria-label="Pages">
        <button data-page="{{ $page - 1 }}" @disabled($page <= 1)>Prev</button>
        @for ($i = max(1, $page - 1); $i <= min($last, $page + 1); $i++)
            <button data-page="{{ $i }}" @if ($i === $page) aria-current="page" @endif>{{ $i }}</button>
        @endfor
        <button data-page="{{ $page + 1 }}" @disabled($page >= $last)>Next</button>
    </nav>
</div>
