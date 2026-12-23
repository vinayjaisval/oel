@props(['name','label','value','options','required'=>true])
<div class="fld {{ $errors->has($name) ? 'bad':'' }}" role="radiogroup" aria-label="{{ $label }}">
    <label>{{ $label }} @if($required)<em>*</em>@endif</label>
    <div class="radio-cards">
        @foreach($options as $key=>$option)
            <label>
                <input type="radio" name="{{ $name }}" value="{{ $key }}" @required($required)
                    @checked((string)old($name,$value)===(string)$key)>
                <span><b>{{ $option[0] }}</b><small>{{ $option[1] ?? '' }}</small></span>
            </label>
        @endforeach
    </div>
    <span class="er" role="alert">{{ $errors->first($name) }}</span>
</div>
