@props(['items','sizes'=>[25,50,100]])
@php
    $items->withQueryString();
    $current = $items->currentPage();
    $start = max(1, min($current - 2, $items->lastPage() - 4));
@endphp
<div class="pg">
    <span aria-live="polite">{{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} of {{ $items->total() }}</span>
    <span class="sp"></span>
    <select class="sel" data-size aria-label="Rows per page">
        @foreach($sizes as $size)
            <option value="{{ $size }}" @selected($items->perPage() == $size)>{{ $size }} per page</option>
        @endforeach
    </select>
    <nav aria-label="Pagination">
        <button data-page="{{ $items->previousPageUrl() }}" @disabled($items->onFirstPage())>Prev</button>
        @for($i=$start; $i<=min($start+4,$items->lastPage()); $i++)
            <button data-page="{{ $items->url($i) }}" @if($current==$i) aria-current="page" @endif>{{ $i }}</button>
        @endfor
        <button data-page="{{ $items->nextPageUrl() }}" @disabled(!$items->hasMorePages())>Next</button>
    </nav>
</div>
