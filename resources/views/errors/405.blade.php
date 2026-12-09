@extends('layouts.error')

@section('code', '405')
@section('title', 'Method Not Allowed')
@section('message', 'This action or HTTP method is not supported for the requested URL.')

@section('icon')
    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636l-12.728 12.728M5.636 5.636l12.728 12.728" />
    </svg>
@endsection
