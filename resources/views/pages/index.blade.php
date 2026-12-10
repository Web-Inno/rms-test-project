@php
    $resolvedCategories = collect($categories ?? [])->filter(fn ($cat) => filled($cat))->values();
    if ($resolvedCategories->isEmpty()) {
        $items = $menus instanceof \Illuminate\Pagination\AbstractPaginator ? collect($menus->items()) : collect($menus);
        $resolvedCategories = $items->pluck('category')->filter(fn ($cat) => filled($cat))->unique()->sort()->values();
    }
    $activeCategory = $category ?? 'all';
    $activeSort = $sort ?? request()->query('sort', 'newest');
@endphp

<x-menu-layout :menus="$menus">
    {{-- Hero Section --}}
    <section class="border-b border-orange-200/60 bg-gradient-to-br from-orange-500/10 via-amber-500/5 to-transparent backdrop-blur-sm dark:border-orange-500/20 dark:from-orange-500/15 dark:via-amber-500/5 dark:to-transparent">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <div class="grid items-center gap-8 lg:grid-cols-12">
                <div class="min-w-0 lg:col-span-7">
                    <span class="inline-flex items-center gap-2 rounded-full border border-orange-200 bg-orange-50 px-3.5 py-1 text-xs font-semibold uppercase tracking-wider text-orange-700 dark:border-orange-500/30 dark:bg-orange-500/10 dark:text-orange-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>
                        Freshly Prepared Daily
                    </span>

                    <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-stone-900 dark:text-white sm:text-4xl lg:text-5xl">
                        Crafted dishes, served <span class="text-orange-600 dark:text-orange-400">warm &amp; fresh</span>.
                    </h1>

                    <p class="mt-4 max-w-2xl text-base leading-relaxed text-stone-600 dark:text-stone-300 sm:text-lg">
                        Explore our seasonal selection of appetizers, chef specials, drinks, and desserts. Filter by category, view dish details, and build your order in seconds.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a
                            href="#menu-listing"
                            class="inline-flex items-center gap-2 rounded-xl bg-orange-500 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2"
                        >
                            Explore Menu
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </a>
                    </div>
                </div>

                <div class="grid min-w-0 grid-cols-2 gap-4 lg:col-span-5">
                    <div class="client-glass-card p-5">
                        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Menu Items</p>
                        <p class="mt-2 text-2xl font-bold text-stone-900 dark:text-white">
                            {{ $menus instanceof \Illuminate\Pagination\AbstractPaginator ? $menus->total() : $menus->count() }}
                        </p>
                        <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">Curated dishes</p>
                    </div>

                    <div class="client-glass-card p-5">
                        <p class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Categories</p>
                        <p class="mt-2 text-2xl font-bold text-orange-600 dark:text-orange-400">
                            {{ $resolvedCategories->count() }}
                        </p>
                        <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">Browse by taste</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Menu Listing --}}
    <main id="menu-listing" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <section class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-stone-900 dark:text-white sm:text-3xl">Our Menu</h2>
                <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">Browse dishes, inspect details, and build your order.</p>
            </div>

            <div class="flex w-full flex-col gap-2.5 lg:w-auto lg:flex-row lg:items-center">
                <x-category-dropdown :categories="$resolvedCategories" :active-category="$activeCategory" />

                <div class="relative w-full sm:w-64">
                    <label for="menu-search-input" class="sr-only">Search menu items</label>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z" />
                    </svg>
                    <input
                        id="menu-search-input"
                        type="search"
                        placeholder="Search dishes..."
                        class="w-full rounded-xl border border-stone-200 bg-white py-2.5 pl-10 pr-9 text-sm text-stone-900 shadow-sm outline-none transition placeholder:text-stone-400 focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100 dark:placeholder:text-stone-500"
                    />
                    <button
                        type="button"
                        id="menu-search-clear"
                        class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 rounded-md p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700 focus:outline-none focus:ring-2 focus:ring-orange-500"
                        aria-label="Clear search"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="w-full sm:w-48">
                    <label for="menu-sort-select" class="sr-only">Sort menu items</label>
                    <select
                        id="menu-sort-select"
                        data-server-sort="{{ $menus instanceof \Illuminate\Pagination\AbstractPaginator ? 'true' : 'false' }}"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm font-medium text-stone-700 shadow-sm outline-none transition focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-200"
                    >
                        <option value="newest" @selected($activeSort === 'newest')>Newest First</option>
                        <option value="oldest" @selected($activeSort === 'oldest')>Oldest First</option>
                        <option value="price_asc" @selected($activeSort === 'price_asc')>Price: Low to High</option>
                        <option value="price_desc" @selected($activeSort === 'price_desc')>Price: High to Low</option>
                        <option value="name_asc" @selected($activeSort === 'name_asc')>Name: A to Z</option>
                    </select>
                </div>
            </div>
        </section>

        <x-sidebar :categories="$resolvedCategories" :active-category="$activeCategory" />

        <section id="menu-grid-column" class="w-full min-w-0" aria-label="Menu items">
            @if ($menus->isNotEmpty())
                <div id="menu-cards-grid" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($menus as $menu)
                        <x-menu-card :menu="$menu" />
                    @endforeach
                </div>

                <div
                    id="menu-filter-empty"
                    class="client-glass-card hidden border-dashed p-10 text-center"
                >
                    <p class="text-base font-semibold text-stone-800 dark:text-white">No dishes match your filter</p>
                    <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">Try clearing your search or selecting another category.</p>
                    <button
                        type="button"
                        data-reset-filters
                        data-category-filter="all"
                        data-category-label="All Categories"
                        class="mt-4 inline-flex items-center rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500"
                    >
                        Show All Items
                    </button>
                </div>
            @else
                <div class="client-glass-card p-10 text-center">
                    <p class="text-base font-semibold text-stone-800 dark:text-white">No menu items are available right now.</p>
                    <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">Please check back shortly.</p>
                </div>
            @endif

            @if ($menus instanceof \Illuminate\Pagination\AbstractPaginator && $menus->hasPages())
                <div class="mt-8">
                    {{ $menus->links() }}
                </div>
            @endif
        </section>

        <x-cart-modal />
    </main>
</x-menu-layout>
