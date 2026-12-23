@props(['name'=>'name','placeholder'=>'Search by name'])
<form class="fbar" data-filters method="get">
    <label class="srch">
        <x-oel.icon name="search"/>
        <input type="search" data-search name="{{ $name }}" value="{{ request($name) }}"
               placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
    </label>
    {{ $slot }}
</form>
