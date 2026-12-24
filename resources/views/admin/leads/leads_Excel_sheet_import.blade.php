@extends('admin.leads.layout')

@section('main-content')
<div class="oel-leads">
    <main>
        <div class="ph">
            <h1>Bulk upload</h1>
            <a href="{{ asset('leads.xlsx') }}" class="btn" download>Download template</a>
        </div>

        <form id="lead-bulk-upload" class="card tb lead-form-card" action="{{ route('excel-sheet-leads') }}" enctype="multipart/form-data" method="POST">
            @csrf
            <div class="drop" data-drop-zone>
                <b>Drop a CSV or Excel file here</b>
                <span class="hint" id="lead-upload-hint">Accepted formats: .csv, .xlsx, .xls. Use the download template for column headings.</span>
                <label class="btn navy" for="lead-upload-file">Choose file</label>
                <input class="sr" id="lead-upload-file" type="file" name="file" accept=".csv,.xlsx,.xls"
                       aria-describedby="lead-upload-hint lead-upload-feedback" required
                       @error('file') aria-invalid="true" @enderror>
            </div>
            <div id="lead-upload-feedback" class="lead-upload-feedback" aria-live="polite">
                @if(session('success'))
                    <div class="note n-ok" role="status">{{ session('success') }}</div>
                @endif
                @foreach($errors->all() as $error)
                    <div class="note n-warn" role="alert" data-upload-server-error>{{ $error }}</div>
                @endforeach
                <div class="note n-warn" data-file-error role="alert" hidden></div>
                <div class="hint" data-selected-file></div>
            </div>
            <div class="fnav">
                <button type="submit" class="btn go">Upload</button>
                <span class="hint" data-upload-status role="status"></span>
            </div>
            <div class="note n-info">Rows without a name or phone number and rows with an existing email are skipped. A matching phone number can update an existing lead.</div>
        </form>
    </main>
</div>
@endsection

@section('scripts')
<script defer src="{{ asset('assets/js/lead-bulk-upload.js') }}"></script>
@endsection
