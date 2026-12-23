@props(['label','view'=>null,'edit'=>null,'delete'=>null,'method'=>'DELETE'])
<div class="acts-c">
    @foreach(['View'=>[$view,'eye'],'Edit'=>[$edit,'edit']] as $action=>[$url,$icon])
        @if($url)
            <a class="ib" href="{{ $url }}" aria-label="{{ $action }} {{ $label }}" title="{{ $action }}"><x-oel.icon :name="$icon"/></a>
        @endif
    @endforeach
    @if($delete)
        <form action="{{ $delete }}" method="{{ $method === 'GET' ? 'get':'post' }}" data-delete="{{ $label }}">
            @if($method !== 'GET')
                @csrf
                @method($method)
            @endif
            <button class="ib del" title="Delete" aria-label="Delete {{ $label }}"><x-oel.icon name="trash"/></button>
        </form>
    @endif
</div>
