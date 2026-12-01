@php
    $chipDefs = [
        ['', 'All', $chipCounts['all']],
        ['chip=pending', 'Pending', $chipCounts['pending']],
        ['uppcoming_leads=1', 'Upcoming', $chipCounts['upcoming']],
        ['missed_leads=1', 'Missed', $chipCounts['missed']],
        ['profile=created', 'Profile created', $chipCounts['profile_created']],
        ['profile=not_created', 'No profile', $chipCounts['no_profile']],
        ['link_status=failed', 'Link failed', $chipCounts['link_failed']],
    ];
    foreach ($lead_status as $status) {
        $chipDefs[] = ['lead_status=' . $status->id, $status->name, $chipCounts['by_status'][$status->id] ?? 0];
    }
    $extraChips = [
        'lead_quality' => ['Low' => 'Quality: Low', 'Medium' => 'Quality: Medium', 'High' => 'Quality: High'],
        'assigned_status' => ['allocated' => 'Assigned', 'notallocated' => 'Non-allocated'],
    ];
    $activeExtraChips = [];
    foreach ($extraChips as $key => $values) {
        $value = request()->query($key);
        if (is_string($value) && isset($values[$value])) {
            $activeExtraChips[$key] = $values[$value];
        }
    }
    // Keep dashboard status filters visible even if a status is absent from the lookup.
    $statusId = request()->query('lead_status');
    if (is_scalar($statusId) && $statusId && !$lead_status->contains('id', $statusId)) {
        $activeExtraChips['lead_status'] = [1 => 'New', 2 => 'Warm', 3 => 'Hot', 4 => 'Cold', 5 => 'Not useful', 6 => 'Future', 7 => 'Closed'][$statusId] ?? 'Lead status';
    }
    $activeChips = collect($chipDefs)->filter(function ($chip) {
        if ($chip[0] === '') {
            return false;
        }
        parse_str($chip[0], $filter);
        $key = array_key_first($filter);
        $value = request()->query($key);

        return in_array($key, ['uppcoming_leads', 'missed_leads'], true)
            ? (bool) $value
            : is_scalar($value) && (string) $value === (string) $filter[$key];
    })->pluck(0);
    $moreFilters = ['email', 'phone_number', 'zip', 'country_id', 'province_id', 'intakeMonth', 'intake_year',
        'source', 'from_date', 'to_date', 'agent', 'sub_agent', 'assigned_status'];
    $moreOpen = request()->anyFilled($moreFilters);
    $pillClass = fn ($name) => 's-' . str_replace(' ', '', explode(' ', trim($name ?? ''))[0] ?: 'New');
@endphp

<div class="ph">
    <div><h1>Leads list</h1><p>Click a lead to view, edit or log a follow-up.</p></div>
    <div class="trow">
        <a class="btn" href="{{ route('leads-filter', array_merge(request()->except('page'), ['export' => 1])) }}">Export to Excel</a>
        <a class="btn go" href="{{ route('admin.create_new_lead') }}">+ Add lead</a>
    </div>
</div>

<section class="card">
    <div class="tools">
        <div class="trow">
            <label class="sr" for="ll-q">Search leads</label>
            <input class="inp" id="ll-q" type="search" name="name" placeholder="Search by name" value="{{ request('name') }}" style="flex:1 1 260px">
            <button type="button" class="btn" id="ll-morebtn" aria-expanded="{{ $moreOpen ? 'true' : 'false' }}">More filters</button>
        </div>
        <div class="chips" role="group" aria-label="Quick filters">
            @foreach($chipDefs as [$query, $label, $count])
                <button type="button" class="chip" data-chip-query="{{ $query }}" aria-pressed="{{ ($query === '' ? $activeChips->isEmpty() && !$activeExtraChips && !$moreOpen : $activeChips->contains($query)) ? 'true' : 'false' }}">{{ $label }}<em>{{ $count }}</em></button>
            @endforeach
            @foreach($activeExtraChips as $key => $label)
                <button type="button" class="chip" data-remove-chip="{{ $key }}" aria-pressed="true" aria-label="Remove {{ $label }} filter">{{ $label }} <span aria-hidden="true">&times;</span></button>
            @endforeach
        </div>
        <div class="more" id="ll-more" @if(!$moreOpen) hidden @endif>
            <div class="fld"><label for="ll-f-email">Email</label><input class="inp" id="ll-f-email" data-f="email" value="{{ request('email') }}"></div>
            <div class="fld"><label for="ll-f-phone">Phone</label><input class="inp" id="ll-f-phone" data-f="phone_number" value="{{ request('phone_number') }}"></div>
            <div class="fld"><label for="ll-f-zip">Pincode</label><input class="inp" id="ll-f-zip" data-f="zip" value="{{ request('zip') }}"></div>
            <div class="fld"><label for="ll-f-country">Country</label>
                <select class="inp" id="ll-f-country" data-f="country_id"><option value="">All</option>
                    @foreach($countries as $country)<option value="{{ $country->id }}" @selected(request('country_id') == $country->id)>{{ $country->name }}</option>@endforeach
                </select>
            </div>
            <div class="fld"><label for="ll-f-source">Source</label>
                <select class="inp" id="ll-f-source" data-f="source"><option value="">All</option>
                    @foreach($source as $s)<option value="{{ $s->name }}" @selected(request('source') == $s->name)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="fld"><label for="ll-f-assigned">Assigned</label>
                <select class="inp" id="ll-f-assigned" data-f="assigned_status"><option value="">All</option>
                    <option value="allocated" @selected(request('assigned_status') == 'allocated')>Allocated</option>
                    <option value="notallocated" @selected(request('assigned_status') == 'notallocated')>Not allocated</option>
                </select>
            </div>
            <div class="fld"><label for="ll-f-agent">Agent / Franchise</label>
                <select class="inp" id="ll-f-agent" data-f="agent"><option value="">All</option>
                    @foreach($agents as $a)<option value="{{ $a->id }}" @selected(request('agent') == $a->id)>{{ $a->name }}</option>@endforeach
                </select>
            </div>
            <div class="fld"><label for="ll-f-subagent">Sub agent</label>
                <select class="inp" id="ll-f-subagent" data-f="sub_agent"><option value="">All</option>
                    @foreach($sub_agents as $a)<option value="{{ $a->id }}" @selected(request('sub_agent') == $a->id)>{{ $a->name }}</option>@endforeach
                </select>
            </div>
            <div class="fld"><label for="ll-f-intake">Intake month</label><input class="inp" id="ll-f-intake" data-f="intakeMonth" value="{{ request('intakeMonth') }}"></div>
            <div class="fld"><label for="ll-f-intakeyear">Intake year</label><input class="inp" id="ll-f-intakeyear" data-f="intake_year" value="{{ request('intake_year') }}"></div>
            <div class="fld"><label for="ll-f-from">Created from</label><input class="inp" type="date" id="ll-f-from" data-f="from_date" value="{{ request('from_date') }}"></div>
            <div class="fld"><label for="ll-f-to">Created to</label><input class="inp" type="date" id="ll-f-to" data-f="to_date" value="{{ request('to_date') }}"></div>
            <div class="fld" style="align-self:end"><button type="button" class="btn ghost" id="ll-clearf">Clear filters</button></div>
        </div>
    </div>

    <div class="bulkbar" id="ll-bulkbar" hidden>
        <b id="ll-bulk-count">0 selected</b>
        @if($assignmentOptions->isNotEmpty())
            <select class="inp" id="ll-bassign" aria-label="Assign selected leads to" style="width:auto;height:36px">
                <option value="">Assign to&hellip;</option>
                @foreach($assignmentOptions as $assignee)
                    <option value="{{ $assignee->id }}">{{ $assignee->name }}</option>
                @endforeach
            </select>
        @endif
        <button type="button" class="btn sm ghost" id="ll-bclear">Clear</button>
    </div>

    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th><input type="checkbox" id="ll-selall" aria-label="Select all on page"></th>
                    <th>Lead</th>
                    <th>Status</th>
                    <th>Phone</th>
                    <th>Next call</th>
                    <th class="hide-m">Source</th>
                    <th class="hide-m">Intake</th>
                    <th class="hide-m">Agent / sub agent</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lead_list as $lead)
                    @php
                        $next = $lead->next_calling_date ? \Illuminate\Support\Carbon::parse($lead->next_calling_date) : null;
                        $dueCls = $next ? ($next->isPast() ? 'due-late' : ($next->isToday() ? 'due-today' : '')) : '';
                        $dueTxt = $next ? ($next->isPast() ? 'Missed &middot; ' . $next->format('j M') : ($next->isToday() ? 'Today' : $next->format('j M'))) : '&mdash;';
                        $agentName = optional($lead->added_by_user)->name;
                        $subAgentName = ($lead->assigned_to && $lead->assigned_to != $lead->added_by_agent_id) ? optional($lead->assigned_to_user)->name : null;
                    @endphp
                    <tr data-open="{{ route('manage-lead', $lead->id) }}" tabindex="0">
                        <td data-l="Select"><input type="checkbox" data-sel="{{ $lead->id }}" aria-label="Select {{ $lead->name }}"></td>
                        <td data-l="Lead">
                            <span class="nm">{{ $lead->name }}</span>
                            <span class="sub">{{ $lead->email }}</span>
                            <span style="display:flex;gap:4px;margin-top:3px;flex-wrap:wrap">
                                @if($lead->student_user_id)<span class="bdg bdg-ok">Profile &check;</span>@endif
                                @if($lead->link_failed)<span class="bdg bdg-bad">Link failed</span>@endif
                            </span>
                        </td>
                        <td data-l="Status"><span class="pill {{ $pillClass(optional($lead->lead_status_data)->name) }}">{{ optional($lead->lead_status_data)->name ?? '&mdash;' }}</span></td>
                        <td data-l="Phone"><a href="tel:{{ $lead->phone_number }}">{{ $lead->phone_number }}</a></td>
                        <td data-l="Next call" class="{{ $dueCls }}">{!! $dueTxt !!}</td>
                        <td data-l="Source" class="hide-m">{{ $lead->source }}</td>
                        <td data-l="Intake" class="hide-m">{{ $lead->intake }} {{ $lead->intake_year }}</td>
                        <td data-l="Agent / sub agent" class="hide-m">{{ $agentName ?? '&mdash;' }}{{ $subAgentName ? ' / ' . $subAgentName : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No leads match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">
        <span>Showing {{ $lead_list->firstItem() ?? 0 }}&ndash;{{ $lead_list->lastItem() ?? 0 }} of {{ $lead_list->total() }}</span>
        <span class="trow">
            <button class="btn sm" type="button" data-page="{{ $lead_list->currentPage() - 1 }}" {{ $lead_list->onFirstPage() ? 'disabled' : '' }}>&larr; Prev</button>
            <span style="align-self:center">Page {{ $lead_list->currentPage() }} of {{ $lead_list->lastPage() }}</span>
            <button class="btn sm" type="button" data-page="{{ $lead_list->currentPage() + 1 }}" {{ $lead_list->hasMorePages() ? '' : 'disabled' }}>Next &rarr;</button>
        </span>
    </div>
</section>
