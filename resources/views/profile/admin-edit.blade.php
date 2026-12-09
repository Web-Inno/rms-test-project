@extends('admin.layouts.app')

@section('title', 'Profile | Admin Panel')
@section('page-title', 'Profile Settings')
@section('page-subtitle', 'Manage your account details, password, and security')

@section('content')
    <div class="space-y-6">
        {{-- Profile Banner --}}
        <section class="admin-glass-card flex flex-col items-start justify-between gap-4 p-6 sm:flex-row sm:items-center">
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-orange-500 text-xl font-bold text-white shadow-sm">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <h2 class="text-lg font-bold text-stone-900 dark:text-white">{{ $user->name }}</h2>
                    <p class="text-sm text-stone-500 dark:text-stone-400">{{ $user->email }}</p>
                </div>
            </div>
            <span class="inline-flex items-center rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-orange-700 dark:bg-orange-950/60 dark:text-orange-300">
                {{ ucfirst($user->role ?? 'admin') }}
            </span>
        </section>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="admin-glass-card p-6 sm:p-7">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="admin-glass-card p-6 sm:p-7">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="admin-glass-card border-red-200/70 p-6 sm:p-7 dark:border-red-900/40">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
@endsection
