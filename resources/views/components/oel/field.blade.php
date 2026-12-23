@props(['name','label','value'=>'','required'=>false,'hint'=>'','maxlength'=>null])
@php($current = old($name,$value))
<div class="fld {{ $errors->has($name) ? 'bad':'' }}">
    <label for="{{ $name }}">{{ $label }} @if($required)<em>*</em>@endif</label>
    @if($slot->isEmpty())
        <input {{ $attributes }} id="{{ $name }}" name="{{ $name }}" value="{{ $current }}" @required($required)
               aria-describedby="{{ $name }}-hint {{ $name }}-error" @if($maxlength) maxlength="{{ $maxlength }}" @endif>
    @else
        {{ $slot }}
    @endif
    <div class="hint" id="{{ $name }}-hint">
        <span>{{ $hint }}</span>
        @if($maxlength)<span data-count>{{ mb_strlen((string)$current) }}/{{ $maxlength }}</span>@endif
    </div>
    <span class="er" id="{{ $name }}-error" role="alert">{{ $errors->first($name) }}</span>
</div>
