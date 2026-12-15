@props([
    'categories',
    'activeCategory' => 'all',
])

@php
    $activeLabel = strtolower(trim((string) $activeCategory)) === 'all'
        ? 'All Categories'
        : $activeCategory;
@endphp

<div class="relative w-full sm:w-56" id="category-dropdown">
    <button
        type="button"
        id="category-dropdown-trigger"
        class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-left text-sm font-medium text-stone-700 shadow-sm transition hover:border-orange-300 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100"
        aria-haspopup="listbox"
        aria-expanded="false"
        aria-controls="category-dropdown-panel"
    >
        <span class="truncate" id="category-dropdown-label">{{ $activeLabel }}</span>
        <svg class="h-4 w-4 shrink-0 text-stone-400 dark:text-stone-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    <div
        id="category-dropdown-panel"
        class="absolute left-0 right-0 z-30 mt-2 hidden overflow-hidden rounded-xl border border-stone-200 bg-white shadow-lg dark:border-stone-700 dark:bg-stone-900"
        role="listbox"
        aria-label="Filter by category"
    >
        <div class="border-b border-stone-100 p-2 dark:border-stone-800">
            <label for="category-dropdown-search" class="sr-only">Search categories</label>
            <input
                id="category-dropdown-search"
                type="search"
                placeholder="Search category..."
                class="w-full rounded-lg border border-stone-200 bg-stone-50 px-3 py-1.5 text-sm text-stone-800 outline-none placeholder:text-stone-400 focus:border-orange-400 focus:bg-white focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100 dark:focus:bg-stone-800"
            />
        </div>

        <ul class="max-h-60 overflow-y-auto p-1.5" id="category-dropdown-list">
            <li data-category-option data-category-name="all categories">
                <button
                    type="button"
                    role="option"
                    data-category-filter="all"
                    data-category-label="All Categories"
                    aria-selected="{{ strtolower($activeCategory) === 'all' ? 'true' : 'false' }}"
                    class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 {{ strtolower($activeCategory) === 'all' ? 'bg-orange-500 text-white' : 'text-stone-600 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                >
                    <span class="truncate">All Categories</span>
                </button>
            </li>

            @foreach ($categories as $cat)
                @php
                    $catKey = strtolower(trim((string) $cat));
                    $isActive = strtolower(trim((string) $activeCategory)) === $catKey;
                @endphp
                <li data-category-option data-category-name="{{ $catKey }}">
                    <button
                        type="button"
                        role="option"
                        data-category-filter="{{ $catKey }}"
                        data-category-label="{{ $cat }}"
                        aria-selected="{{ $isActive ? 'true' : 'false' }}"
                        class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 {{ $isActive ? 'bg-orange-500 text-white' : 'text-stone-600 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                    >
                        <span class="truncate">{{ $cat }}</span>
                    </button>
                </li>
            @endforeach
        </ul>

        <p id="category-dropdown-empty" class="hidden px-3 py-3 text-center text-xs text-stone-500 dark:text-stone-400">
            No matching categories
        </p>
    </div>
</div>
