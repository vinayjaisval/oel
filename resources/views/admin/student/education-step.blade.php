@php
    $paths = \App\Support\StudentEducation::PATHS;
    $saved = array_values(array_filter(explode(',', (string) ($education_history->program_sub_level ?? ''))));
    $selected = null;
    foreach ($saved as $candidate) {
        if (isset($paths[$candidate]) && (int) $paths[$candidate][0] === (int) ($education_history->education_level_id ?? 0)) {
            $selected = (int) $candidate;
            break;
        }
    }
    $rows = collect($student_attendence)->values();
    $matched = collect($educationCards)->map(fn ($card) => $rows->first(fn ($row) => in_array((string) $row->getRawOriginal('documents'), $card[2], true)));
    if (!$selected && (int) ($education_history->education_level_id ?? 0) === 4 && $matched['12']) {
        $selected = 13;
    }
    $diplomaInstead = $matched['diploma'] && !$matched['12'] && !in_array($selected, [2, 3], true);
    $alsoClass12 = $matched['12'] && in_array($selected, [2, 3], true);
    $activeCards = app(\App\Support\StudentEducation::class)->path($selected ?? 0, (bool) $diplomaInstead, (bool) $alsoClass12);
    $mapped = $matched->only($activeCards)->filter()->pluck('id')->all();
    $hasBachelor = $selected === 13 && $matched['ug'];
@endphp
<div class="body" data-education-editor data-save-url="{{ route('student/student-store') }}" data-document-url="{{ route('get-student-document') }}">
    <div class="fh">
        <h2>2. Education</h2>
        @include('admin.student.profile-status', ['complete' => $completion['steps']['Education']])
    </div>
    <form class="items" data-education-form>
        <input type="hidden" name="tab2" value="tab2">
        <input type="hidden" name="education_level_id" value="{{ $paths[$selected][0] ?? '' }}">
        <div class="note n-bad" role="alert" data-education-error hidden></div>
        <div class="fld">
            <label class="req" for="education-highest">Highest education you have completed (or are completing)</label>
            <select class="inp" required id="education-highest" name="program_sub_level[]">
                <option value="">Select</option>
                @foreach (collect($paths)->map(fn ($path, $id) => [$id, $path])->groupBy(fn ($option) => $option[1][1]) as $group => $options)
                    <optgroup label="{{ $group }}">
                        @foreach ($options as [$id, $path])
                            @if(isset($educationSublevels[$id]))
                                <option value="{{ $id }}" data-parent="{{ $path[0] }}" data-chain="{{ implode(',', $path[2]) }}" @selected($selected === $id)>{{ $educationSublevels[$id]->name }}</option>
                            @endif
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <div class="hint">We’ll ask for each level up to this one.</div>
        </div>
        @if(!$selected && ($education_history->education_level_id ?? null))
            <div class="note n-info">Choose your highest education. Your existing school records are below.</div>
        @endif
        @if($hasBachelor)
            <div class="note n-info" data-bachelor-note>We found a Bachelor's record — is your highest education Bachelor's?
                <button class="btn sm" type="button" data-select-bachelor>Choose Bachelor's</button>
            </div>
        @endif
        <label class="chk" data-path-option="diploma_instead" hidden>
            <input type="checkbox" name="diploma_instead" value="1" @checked($diplomaInstead)> I did a Diploma after Class 10 instead of Class 12
        </label>
        <label class="chk" data-path-option="also_class12" hidden>
            <input type="checkbox" name="also_class12" value="1" @checked($alsoClass12)> I did Class 12 too
        </label>
        <div class="note n-info" data-education-path hidden></div>
        <div class="items" data-education-cards>
        @foreach($educationCards as $key => [$title, $canonical, $aliases])
            @php
                $record = $matched[$key];
                $certificate = $student_document->first(fn ($file) => in_array((string) $file->document_type, $aliases, true));
                $prefix = "schools[{$key}]";
            @endphp
            <section class="panel" data-education-card="{{ $key }}" data-card-title="{{ $title }}" data-certificate-types="{{ json_encode($aliases) }}" @if(!in_array((string) $key, $activeCards, true)) hidden @endif>
                <div class="ttl">
                    <b><span data-level-number></span>{{ $title }}</b>
                    @include('admin.student.profile-status', ['complete' => $completion['schools'][$key] ?? false])
                </div>
                <div class="g">
                    @foreach ([
                        'name' => [in_array((string) $key, ['10', '12'], true) ? 'School name' : 'College / university name', 'text'],
                        'board_university' => [in_array((string) $key, ['10', '12'], true) ? 'Board' : 'Affiliated university', 'text'],
                        'degree_awarded' => ['Degree / course', 'text'],
                        'attended_from' => ['From', 'date'],
                        'attended_to' => ['To', 'date'],
                        'max_score' => ['Maximum score', 'number'],
                        'grading_average' => ['Score', 'number'],
                        'city' => ['City', 'text'],
                    ] as $field => [$label, $type])
                        @continue($field === 'degree_awarded' && in_array((string) $key, ['10', '12'], true))
                        <div class="fld">
                            <label for="school-{{ $key }}-{{ $field }}" @class(['req' => $field !== 'city'])>{{ $label }}</label>
                            <input class="inp" type="{{ $type }}" @if($type === 'number') step="any" @endif @required($field !== 'city') id="school-{{ $key }}-{{ $field }}" name="{{ $prefix }}[{{ $field }}]" value="{{ $record->$field ?? '' }}">
                            <div class="err" data-field-error="schools.{{ $key }}.{{ $field }}"></div>
                        </div>
                    @endforeach
                    <div class="fld">
                        <label class="req" for="scheme-{{ $key }}">Grading scheme</label>
                        <select class="inp" required name="{{ $prefix }}[grading_scheme_id]" id="scheme-{{ $key }}">
                            <option value="">Select</option>
                            @foreach($gradingSchemes as $scheme)
                                <option value="{{ $scheme->id }}" @selected(($record->grading_scheme_id ?? null) == $scheme->id)>{{ $scheme->name }}</option>
                            @endforeach
                        </select>
                        <div class="err" data-field-error="schools.{{ $key }}.grading_scheme_id"></div>
                    </div>
                    <div class="fld">
                        <label for="country-{{ $key }}">Country</label>
                        <select class="inp" name="{{ $prefix }}[country_id]" id="country-{{ $key }}">
                            <option value="">Select</option>
                            @foreach($countries as $country)
                                <option value="{{ $country->id }}" @selected(($record->country_id ?? null) == $country->id)>{{ $country->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <details>
                    <summary>More details</summary>
                    <div class="g">
                        @foreach(['address' => 'Address', 'postal_zip' => 'Postal code'] as $field => $label)
                            <div class="fld">
                                <label for="{{ $field }}-{{ $key }}">{{ $label }}</label>
                                <input class="inp" id="{{ $field }}-{{ $key }}" name="{{ $prefix }}[{{ $field }}]" value="{{ $record->$field ?? '' }}">
                            </div>
                        @endforeach
                    </div>
                </details>
                <div class="fld">
                    <label class="req" for="certificate-{{ $key }}">{{ $title }} certificate</label>
                    <div class="fnav">
                        <a class="btn sm" data-certificate-link href="{{ $certificate ? route('student-view-document', $certificate->id) : '#' }}" target="_blank" rel="noopener" @unless($certificate) hidden @endunless>View certificate</a>
                        <button class="btn sm danger delete-document" type="button" data-certificate-delete data-id="{{ $certificate?->id }}" @unless($certificate) hidden @endunless>Remove certificate</button>
                    </div>
                    @if($canonical)
                        <input type="file" id="certificate-{{ $key }}" data-certificate="{{ $canonical }}" accept=".pdf,.jpg,.jpeg,.png">
                    @else
                        <p class="hint">This certificate type has not been added to the document master yet.</p>
                    @endif
                    <div class="err" data-field-error="schools.{{ $key }}.certificate"></div>
                </div>
            </section>
        @endforeach
        </div>
        <div class="saved" data-education-saved role="status"></div>
        <div class="fnav">
            <button class="btn" type="button" data-profile-step="1">Back</button>
            <div class="r">
                <button class="btn" type="submit" value="save">Save</button>
                <button class="btn go" type="submit" value="continue">Save &amp; continue</button>
            </div>
        </div>
    </form>
    @if($rows->isNotEmpty())
        <div class="items" data-other-schools>
            <h3>Other schools</h3>
            @foreach($rows as $row)
                @php($cardKey = $matched->search(fn ($record) => $record && $record->id === $row->id))
                <article class="item" data-other-school="{{ $cardKey !== false ? $cardKey : '' }}" @if(in_array($row->id, $mapped, true)) hidden @endif>
                    <div>
                        <div class="t">{{ $row->name ?: 'School name missing' }}</div>
                        <div class="m @unless(isset($documentNames[(string) $row->getRawOriginal('documents')])) miss @endunless">{{ $documentNames[(string) $row->getRawOriginal('documents')] ?? 'Document type missing — choose one' }}</div>
                    </div>
                    <div class="a">
                        <button type="button" class="btn sm" data-school-edit>Edit</button>
                        <button type="button" class="btn sm danger" data-school-remove="{{ route('delete-student-attendence', $row->id) }}">Remove</button>
                    </div>
                    <form class="g full w-100" action="{{ route('update-attended-school') }}" data-other-school-form hidden>
                        <input type="hidden" name="school_attended_id" value="{{ $row->id }}">
                        @foreach(['name' => 'School name', 'board_university' => 'Board or affiliated university', 'degree_awarded' => 'Degree or course'] as $field => $label)
                            <div class="fld">
                                <label for="other-{{ $row->id }}-{{ $field }}">{{ $label }}</label>
                                <input class="inp" id="other-{{ $row->id }}-{{ $field }}" name="{{ $field }}" value="{{ $row->$field ?? '' }}">
                            </div>
                        @endforeach
                        <div class="fld">
                            <label class="req" for="other-document-{{ $row->id }}">Document type</label>
                            <select class="inp" id="other-document-{{ $row->id }}" name="lead_documents_id">
                                <option value="">Choose one</option>
                                @foreach($documentNames as $id => $name)
                                    <option value="{{ $id }}" @selected($id == $row->getRawOriginal('documents'))>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="note n-bad full" role="alert" data-other-school-error hidden></div>
                        <div class="full"><button class="btn go" type="submit">Save school</button></div>
                    </form>
                </article>
            @endforeach
        </div>
    @endif
</div>
