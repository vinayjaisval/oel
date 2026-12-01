@extends('admin.include.app')

@push('admin-styles')
<link rel="stylesheet" href="{{ asset('assets/css/leads.css') }}?v={{ filemtime(public_path('assets/css/leads.css')) }}">
@endpush
