@if ($fileUrl = \App\Support\StudentDocumentFile::publicUrl($path))
    <a href="{{ $fileUrl }}" target="_blank" rel="noopener">View file</a>
@else
    <span class="miss">{{ filled($path) ? 'File unavailable' : 'Not uploaded' }}</span>
@endif
