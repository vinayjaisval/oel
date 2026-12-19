@php
    $total = $leadQuality->total_status ?? null;
    $band = $total === null ? null : ($total > 7.5 ? 'High' : ($total > 5 ? 'Medium' : 'Low'));
    $bandClass = ['High' => 's-Closed', 'Medium' => 's-Warm', 'Low' => 's-Future'][$band] ?? 's-Future';
@endphp
<div class="score" id="ld-quality-score">
    @if($total !== null)
        <b>{{ rtrim(rtrim(number_format($total, 2), '0'), '.') }}/10</b>
        <span class="tr"><i style="width:{{ min(100, max(0, $total * 10)) }}%"></i></span>
        <span class="pill {{ $bandClass }}">{{ $band }} quality</span>
    @else
        <span class="note n-info">Not scored yet — answer the questions below and save.</span>
    @endif
</div>
