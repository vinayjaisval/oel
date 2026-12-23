@props(['amount'])
@php
    [$whole,$fraction] = explode('.', number_format(abs($amount),2,'.',''));
    $prefix = substr($whole,0,-3);
    $groups = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $prefix);
@endphp
{{ $amount < 0 ? '-' : '' }}₹{{ ($prefix !== '' ? $groups.',' : '').substr($whole,-3).'.'.$fraction }}
