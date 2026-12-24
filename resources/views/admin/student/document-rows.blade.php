<div class="note n-warn" data-required-document-count role="status" hidden></div>
<div class="dr no" data-education-summary>
    <span class="ic" aria-hidden="true">!</span>
    <div>
        <div class="t">Education certificates <span class="pill p-bad">Required</span></div>
        <div class="m" data-certificate-summary></div>
    </div>
    <div class="a"><button class="btn sm" type="button" data-go-education>Manage in Education</button></div>
</div>
<p class="hint">PDF, JPG or PNG · up to 5 MB each. The same file can't be uploaded twice.</p>
<div class="dl" data-document-rows data-list="{{ route('get-student-document') }}"
     data-delete="{{ route('delete-student-document') }}" data-passport="{{ (int) filled($about_student->passport_document ?? null) }}">
    @foreach (\App\Support\StudentDocumentUploads::CATEGORIES as $key => [$label, $limit, $aliases])
        @php($required = in_array($key, ['passport', 'english_scorecard', 'statement_of_purpose'], true))
        <form class="dr no" action="{{ route('student/student-store') }}" method="post" enctype="multipart/form-data"
              data-limit="{{ $limit }}" data-aliases="{{ json_encode([$key, ...$aliases]) }}" aria-label="{{ $label }}">
            @csrf
            <input type="hidden" name="tab6" value="tab6">
            <input type="hidden" name="visa_document_type" value="{{ $key }}">
            <span class="ic" aria-hidden="true">!</span>
            <div>
                <div class="t">{{ $label }} @if ($required)<span class="pill p-bad">Required</span>@endif</div>
                <div class="m" aria-live="polite">Loading…</div>
            </div>
            <div class="a">
                <button type="button" class="btn sm" data-pick disabled>Upload</button>
                <span class="pill p-info" hidden>Limit reached</span>
                <input type="file" name="document[]" hidden accept=".pdf,.jpg,.jpeg,.png" @if ($limit > 1 && $key !== 'additional_documents') multiple @endif>
            </div>
            @if ($key === 'additional_documents')
                <div class="files fld" data-name hidden>
                    <label for="other-name">Document name</label>
                    <input class="inp" name="doc_label" id="other-name" required maxlength="255" placeholder="e.g. Birth certificate, Gap certificate">
                </div>
            @endif
            <div class="files err" role="alert" hidden></div>
            <div class="files" data-saved hidden></div>
        </form>
    @endforeach
</div>
