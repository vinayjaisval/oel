@props(['action','cancel','save'=>'Save','method'=>'POST'])
<form {{ $attributes->class(['card','form-card']) }} action="{{ $action }}" method="post" data-save novalidate>
    @csrf
    @method($method)
    <div class="form-b">{{ $slot }}</div>
    <div class="form-f">
        <a class="btn" href="{{ $cancel }}">Cancel</a>
        <button class="btn pri" type="submit">{{ $save }}</button>
    </div>
</form>
