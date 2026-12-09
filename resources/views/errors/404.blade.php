@extends('layouts.error')

@section('code', '404')
@section('title', 'Page Not Found')
@section('message', 'The page, menu item, or table link you are looking for could not be found.')

@section('icon')
    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
    </svg>
@endsection
