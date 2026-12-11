<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print QR Code · Table {{ $table->name }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('adminTheme');
                if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 text-stone-900 antialiased transition-colors dark:bg-stone-950 dark:text-stone-100 print:bg-white print:text-stone-900">
    <div class="mx-auto max-w-xl px-4 py-8 print:max-w-none print:p-0">
        {{-- Top Actions (hidden when printing) --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a
                href="{{ route('admin.tables') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm font-medium text-stone-700 transition hover:bg-stone-50 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-200 dark:hover:bg-stone-800"
            >
                &larr; Back to Tables
            </a>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    id="print-theme-toggle"
                    aria-label="Toggle dark mode"
                    title="Toggle light/dark mode"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-stone-300 bg-white text-stone-700 transition hover:bg-stone-50 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-200 dark:hover:bg-stone-800"
                >
                    <svg class="hidden h-4 w-4 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
                    </svg>
                    <svg class="block h-4 w-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                </button>
                <a
                    href="{{ route('tables.qr', $table->public_token) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm font-medium text-stone-700 transition hover:bg-stone-50 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-200 dark:hover:bg-stone-800"
                >
                    Download PNG
                </a>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500"
                >
                    Print QR Code
                </button>
            </div>
        </div>

        {{-- Printable Table Tent Card --}}
        <main class="rounded-3xl border border-stone-200 bg-white p-8 text-center shadow-sm transition-colors dark:border-stone-800 dark:bg-stone-900 dark:shadow-black/40 print:border-2 print:border-stone-300 print:bg-white print:shadow-none">
            <div class="inline-flex items-center gap-2 rounded-full bg-orange-50 px-4 py-1.5 text-sm font-bold text-orange-600 dark:bg-orange-500/15 dark:text-orange-300 print:bg-orange-50 print:text-orange-600">
                {{ \App\Models\Setting::siteName() }}
            </div>

            <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-stone-900 dark:text-white print:text-stone-900">
                Table {{ $table->name }}
            </h1>
            <p class="mt-1 text-sm text-stone-500 dark:text-stone-400 print:text-stone-500">
                Seats {{ $table->capacity }} {{ $table->capacity === 1 ? 'guest' : 'guests' }}
            </p>

            <div class="mx-auto my-6 inline-block rounded-2xl border border-stone-200 bg-white p-4 shadow-sm dark:border-stone-700 print:border-stone-200 print:shadow-none">
                <img
                    src="{{ asset('storage/' . $table->qr_code_path) }}"
                    alt="QR code for Table {{ $table->name }}"
                    class="h-64 w-64 object-contain"
                />
            </div>

            <p class="text-base font-semibold text-stone-800 dark:text-stone-200 print:text-stone-800">
                Scan to view menu &amp; order
            </p>
            <p class="mt-1 break-all text-xs text-stone-400 dark:text-stone-500 print:text-stone-400">
                {{ $table->menu_url }}
            </p>
        </main>
    </div>

    <script>
        (function () {
            const btn = document.getElementById('print-theme-toggle');
            if (!btn) return;
            btn.addEventListener('click', function () {
                const isDark = document.documentElement.classList.toggle('dark');
                try {
                    localStorage.setItem('adminTheme', isDark ? 'dark' : 'light');
                } catch (e) {}
            });
        })();
    </script>
</body>
</html>
