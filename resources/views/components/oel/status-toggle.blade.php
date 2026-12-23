@props(['url','label','value','name'=>'status','on'=>1,'off'=>0])
@php($active = (string)$value === (string)$on)
<div class="stc">
    <form method="post" action="{{ $url }}" data-toggle-status>
        @csrf
        {{ $slot }}
        <input type="hidden" name="{{ $name }}" value="{{ $active ? $off : $on }}">
        <button class="tgl" role="switch" aria-checked="{{ $active ? 'true':'false' }}"
                title="Toggle status" aria-label="{{ $label }} active"
                data-field="{{ $name }}" data-previous="{{ $value }}"></button>
    </form>
    <span class="pill {{ $active ? 'p-ok':'p-off' }}">{{ $active ? 'Active':'Inactive' }}</span>
</div>
