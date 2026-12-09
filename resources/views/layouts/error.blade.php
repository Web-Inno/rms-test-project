<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') · @yield('title') | RestoMenu</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-stone-50 px-4 py-12 font-sans text-stone-900 antialiased">
    <main class="w-full max-w-lg rounded-3xl border border-stone-200 bg-white p-8 text-center shadow-sm sm:p-10">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-orange-50 text-orange-600">
            @yield('icon')
        </div>

        <p class="mt-5 text-xs font-bold uppercase tracking-widest text-orange-600">
            Error @yield('code')
        </p>

        <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">
            @yield('title')
        </h1>

        <p class="mt-3 text-sm leading-relaxed text-stone-600">
            @yield('message')
        </p>

        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <a
                href="{{ url('/') }}"
                class="inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2"
            >
                Back to Menu
            </a>

            @auth
                @if (auth()->user()?->role === 'admin')
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-stone-200 bg-white px-5 py-2.5 text-sm font-medium text-stone-700 transition hover:bg-stone-50"
                    >
                        Admin Dashboard
                    </a>
                @endif
            @endauth

            @yield('extra_actions')
        </div>
    </main>
</body>
</html>
