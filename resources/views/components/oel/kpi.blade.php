@props(['label','detail'=>''])
<div {{ $attributes->class('kpi') }}>
    <small>{{ $label }}</small><b>{{ $slot }}</b><div class="d">{{ $detail }}</div>
</div>
