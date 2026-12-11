<header class="sticky top-0 z-30 border-b border-orange-200/60 bg-white/75 backdrop-blur-xl transition-colors dark:border-orange-500/20 dark:bg-stone-900/75">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-2 px-3 sm:px-6 lg:px-8">
        <div class="flex min-w-0 items-center gap-2 sm:gap-3">
            <button
                type="button"
                id="mobile-category-trigger"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-stone-200 text-stone-700 transition hover:bg-stone-100 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:text-stone-200 dark:hover:bg-stone-800 lg:hidden"
                aria-label="Open menu categories"
                aria-controls="mobile-category-sidebar"
                aria-expanded="false"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            @php
                $siteName = \App\Models\Setting::siteName();
                $siteLogoUrl = \App\Models\Setting::siteLogoUrl();
            @endphp
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500 sm:gap-2.5">
                @if ($siteLogoUrl)
                    <img src="{{ $siteLogoUrl }}" alt="{{ $siteName }} logo" class="h-8 w-8 shrink-0 rounded-xl border border-stone-200/70 bg-white object-cover shadow-sm sm:h-9 sm:w-9 dark:border-stone-700">
                @else
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-orange-500 text-white shadow-sm sm:h-9 sm:w-9">
                        <svg class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 3v7a4 4 0 004 4v7M8 3v7M16 3v18M16 3c2.5 0 4 2.5 4 6s-1.5 5-4 5" />
                        </svg>
                    </span>
                @endif
                <span class="truncate text-base font-bold tracking-tight text-stone-900 dark:text-white sm:text-lg">{{ $siteName }}</span>
            </a>
        </div>

        <div class="flex shrink-0 items-center gap-1.5 sm:gap-2.5">
            <button
                type="button"
                id="client-theme-toggle"
                aria-label="Toggle dark mode"
                title="Toggle light/dark mode"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white/60 bg-gradient-to-br from-orange-500/85 via-amber-500/85 to-orange-600/85 text-white shadow-md shadow-orange-500/25 backdrop-blur-xl transition hover:from-orange-500 hover:to-orange-600 hover:shadow-orange-500/40 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-orange-300/25 dark:from-orange-500/75 dark:via-amber-500/75 dark:to-orange-600/75 dark:shadow-orange-950/50"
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
                href="{{ route('reservations.create') }}"
                aria-label="Reserve Table"
                title="Reserve Table"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-stone-200 bg-white text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500 dark:hover:bg-stone-700 md:w-auto md:px-3"
            >
                <svg class="h-4 w-4 shrink-0 text-orange-600 dark:text-orange-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span class="hidden md:inline">Reserve</span>
            </a>

            <a
                href="{{ route('orders.lookup') }}"
                aria-label="Track Order"
                title="Track Order"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-stone-200 bg-white text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:border-orange-500 dark:hover:bg-stone-700 md:w-auto md:px-3"
            >
                <svg class="h-4 w-4 shrink-0 text-orange-600 dark:text-orange-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
                <span class="hidden md:inline">Track Order</span>
            </a>

            <button
                type="button"
                id="header-order-status-pill"
                class="hidden h-9 shrink-0 items-center gap-1.5 rounded-xl border border-stone-200 bg-stone-50 px-2.5 text-xs font-semibold text-stone-700 transition hover:border-orange-300 hover:bg-orange-50 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 sm:px-3"
                aria-label="View current order status"
                title="View current order status"
            >
                <span id="header-order-status-dot" class="h-2 w-2 shrink-0 rounded-full bg-amber-500"></span>
                <span id="header-order-status-text" class="hidden max-w-[140px] truncate sm:inline">Pending</span>
            </button>

            <button
                type="button"
                id="cart-drawer-trigger"
                class="relative inline-flex h-9 shrink-0 items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-2.5 text-sm font-semibold text-stone-800 shadow-sm transition hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100 dark:hover:border-orange-500 dark:hover:bg-stone-700 sm:gap-2 sm:px-3.5"
                aria-label="Open order cart"
                aria-controls="cart-drawer"
                aria-expanded="false"
            >
                <svg class="h-4 w-4 shrink-0 text-orange-600 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-1.5 6h12.5M10 21a1 1 0 100-2 1 1 0 000 2zm7 0a1 1 0 100-2 1 1 0 000 2z" />
                </svg>
                <span class="hidden sm:inline">Cart</span>
                <span
                    id="header-cart-badge"
                    class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-orange-500 px-1.5 text-xs font-bold text-white"
                >
                    0
                </span>
            </button>
        </div>
    </div>
</header>
