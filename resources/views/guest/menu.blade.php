@php
    $resolvedCategories = collect($menus)
        ->pluck('category')
        ->filter(fn ($cat) => filled($cat))
        ->unique()
        ->sort()
        ->values();
@endphp

<x-menu-layout :menus="$menus" :table-name="$table->name" :table-token="$table->public_token">
    <main id="menu-listing" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <section class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <span class="mb-2 inline-flex items-center gap-1.5 rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-orange-500"></span>
                    Table {{ $table->name }}
                </span>
                <h1 class="text-2xl font-bold tracking-tight text-stone-900 dark:text-white sm:text-3xl">Our Menu</h1>
                <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">Browse dishes, inspect details, and build your order.</p>
            </div>

            <div class="flex w-full flex-col gap-2.5 lg:w-auto lg:flex-row lg:items-center">
                <x-category-dropdown :categories="$resolvedCategories" />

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
                        data-server-sort="false"
                        class="w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm font-medium text-stone-700 shadow-sm outline-none transition focus:border-orange-400 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-200"
                    >
                        <option value="newest" selected>Newest First</option>
                        <option value="oldest">Oldest First</option>
                        <option value="price_asc">Price: Low to High</option>
                        <option value="price_desc">Price: High to Low</option>
                        <option value="name_asc">Name: A to Z</option>
                    </select>
                </div>
            </div>
        </section>

        <x-sidebar :categories="$resolvedCategories" />

        <section id="menu-grid-column" class="w-full" aria-label="Menu items">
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
        </section>

        <x-cart-modal :table-name="$table->name" :table-token="$table->public_token" :has-active-session="$hasActiveSession ?? false" />
    </main>
</x-menu-layout>
