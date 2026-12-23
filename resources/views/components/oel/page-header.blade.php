@props(['title','subtitle'=>'','crumb'=>''])
<div class="ph">
    <div>
        <div class="crumb">{{ $crumb }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $subtitle }}</p>
    </div>
    <div class="sp"></div>
    @isset($actions)<div class="acts">{{ $actions }}</div>@endisset
</div>
