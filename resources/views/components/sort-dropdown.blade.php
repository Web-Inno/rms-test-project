@props([
    'activeSort' => 'newest',
    'serverSort' => false,
])

@php
    $sortOptions = [
        'newest' => 'Newest First',
        'oldest' => 'Oldest First',
        'price_asc' => 'Price: Low to High',
        'price_desc' => 'Price: High to Low',
        'name_asc' => 'Name: A to Z',
    ];
    $currentSort = array_key_exists($activeSort, $sortOptions) ? $activeSort : 'newest';
    $currentLabel = $sortOptions[$currentSort];
@endphp

<div class="relative w-full sm:w-48" id="sort-dropdown">
    <input
        type="hidden"
        id="menu-sort-select"
        value="{{ $currentSort }}"
        data-server-sort="{{ $serverSort ? 'true' : 'false' }}"
    >

    <button
        type="button"
        id="sort-dropdown-trigger"
        class="flex w-full items-center justify-between gap-2 rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-left text-sm font-medium text-stone-700 shadow-sm transition hover:border-orange-300 focus:border-orange-400 focus:outline-none focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900 dark:text-stone-100"
        aria-haspopup="listbox"
        aria-expanded="false"
        aria-controls="sort-dropdown-panel"
    >
        <span class="truncate" id="sort-dropdown-label">{{ $currentLabel }}</span>
        <svg class="h-4 w-4 shrink-0 text-stone-400 dark:text-stone-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    <div
        id="sort-dropdown-panel"
        class="absolute left-0 right-0 z-30 mt-2 hidden overflow-hidden rounded-xl border border-stone-200 bg-white shadow-lg dark:border-stone-700 dark:bg-stone-900"
        role="listbox"
        aria-label="Sort menu items"
    >
        <ul class="max-h-60 overflow-y-auto p-1.5" id="sort-dropdown-list">
            @foreach ($sortOptions as $value => $label)
                @php
                    $isActive = $currentSort === $value;
                @endphp
                <li>
                    <button
                        type="button"
                        role="option"
                        data-sort-option="{{ $value }}"
                        data-sort-label="{{ $label }}"
                        aria-selected="{{ $isActive ? 'true' : 'false' }}"
                        class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 {{ $isActive ? 'bg-orange-500 text-white' : 'text-stone-600 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                    >
                        <span class="truncate">{{ $label }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
</div>
