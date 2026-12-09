@extends('layouts.error')

@section('code', '419')
@section('title', 'Session Expired')
@section('message', 'Your page session has expired for security reasons. Please refresh and try again.')

@section('icon')
    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
    </svg>
@endsection

@section('extra_actions')
    <button
        type="button"
        onclick="window.location.reload()"
        class="inline-flex items-center justify-center rounded-xl border border-stone-200 bg-white px-5 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-stone-50"
    >
        Refresh Page
    </button>
@endsection
