@props(['empty'=>false,'columns'=>1,'message'=>'No results found'])
<div class="tw cards">
    <table>
        <thead><tr>{{ $head }}</tr></thead>
        <tbody>
        @if($empty)
            <tr><td colspan="{{ $columns }}"><div class="empty">{{ $emptyState ?? $message }}</div></td></tr>
        @else
            {{ $rows }}
        @endif
        </tbody>
    </table>
</div>
