@extends('admin.layouts.app')

@section('title', 'General Settings | Admin Panel')
@section('page-title', 'Restaurant Settings')
@section('page-subtitle', 'Public-facing restaurant name, logo, and contact information')

@section('content')
    <div class="mx-auto w-full max-w-6xl">
        @include('admin.settings._nav')

        <section class="admin-glass-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">General &amp; Site Identity</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Shown in the public menu header, footer, and page titles.</p>

            <form method="POST" action="{{ route('admin.settings.general.update') }}" enctype="multipart/form-data" class="mt-5 grid gap-5 sm:grid-cols-2">
                @csrf
                <div class="sm:col-span-2">
                    <label for="site_name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Restaurant Name <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="site_name"
                        name="site_name"
                        type="text"
                        maxlength="80"
                        value="{{ old('site_name', $siteName) }}"
                        required
                        class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="logo" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Restaurant Logo (PNG, JPG, WEBP · max 2 MB)
                    </label>
                    <div class="admin-glass-subcard flex flex-col gap-4 p-4 sm:flex-row sm:items-center">
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-stone-200 bg-white dark:border-stone-700 dark:bg-stone-900">
                            @if ($siteLogoUrl)
                                <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }} logo" class="h-full w-full object-cover">
                            @else
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-orange-500 text-sm font-bold text-white">R</span>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1 space-y-2">
                            <input
                                id="logo"
                                name="logo"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full rounded-xl border border-stone-300/80 bg-white/75 px-3 py-2 text-xs text-stone-800 file:mr-3 file:rounded-lg file:border-0 file:bg-orange-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-orange-700 hover:file:bg-orange-200 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                            >
                            @if ($siteLogoPath)
                                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-red-600 dark:text-red-400">
                                    <input type="checkbox" name="remove_logo" value="1" class="rounded border-stone-300 text-red-600 focus:ring-red-500">
                                    <span>Remove custom logo (use default icon)</span>
                                </label>
                            @endif
                        </div>
                    </div>
                </div>

                <div>
                    <label for="contact_phone" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Contact Phone
                    </label>
                    <input
                        id="contact_phone"
                        name="contact_phone"
                        type="text"
                        maxlength="40"
                        placeholder="e.g. 09-123456789"
                        value="{{ old('contact_phone', $contactPhone) }}"
                        class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                </div>

                <div>
                    <label for="contact_email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Contact Email
                    </label>
                    <input
                        id="contact_email"
                        name="contact_email"
                        type="email"
                        maxlength="120"
                        placeholder="e.g. hello@restomenu.com"
                        value="{{ old('contact_email', $contactEmail) }}"
                        class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="contact_address" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                        Restaurant Address
                    </label>
                    <input
                        id="contact_address"
                        name="contact_address"
                        type="text"
                        maxlength="255"
                        placeholder="e.g. No. 12, Pyay Road, Yangon"
                        value="{{ old('contact_address', $contactAddress) }}"
                        class="w-full rounded-xl border border-stone-300/80 bg-white/75 px-3.5 py-2.5 text-sm text-stone-900 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label class="flex items-start gap-3 rounded-xl border border-stone-200/80 bg-white/60 p-3.5 dark:border-stone-700/80 dark:bg-stone-800/50">
                        <input
                            type="checkbox"
                            name="auth_otp_enabled"
                            value="1"
                            @checked(old('auth_otp_enabled', $loginOtpEnabled))
                            class="mt-0.5 h-4 w-4 rounded border-stone-300 text-orange-600 focus:ring-orange-500"
                        >
                        <span>
                            <span class="block text-sm font-semibold text-stone-800 dark:text-stone-100">Require Email OTP on Staff &amp; Admin Login (2FA)</span>
                            <span class="mt-0.5 block text-xs text-stone-500 dark:text-stone-400">
                                Sends a 6-digit one-time verification code to the user's email after password sign-in.
                            </span>
                        </span>
                    </label>
                </div>

                <div class="sm:col-span-2 flex justify-end">
                    <button type="submit" class="admin-btn-primary px-5 py-2.5 text-sm">
                        Save Site Identity
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
