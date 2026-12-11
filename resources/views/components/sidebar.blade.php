@props([
    'categories',
    'activeCategory' => 'all',
    'navigate' => false,
])

{{-- Mobile Category Slide-Over Sidebar --}}
<div
    id="mobile-category-sidebar"
    class="fixed inset-0 z-[60] hidden lg:hidden"
    role="dialog"
    aria-modal="true"
    aria-labelledby="mobile-category-title"
    aria-hidden="true"
>
    <div
        class="fixed inset-0 bg-stone-900/50 backdrop-blur-sm transition-opacity dark:bg-black/70"
        data-category-backdrop
    ></div>

    <aside class="relative flex h-full w-72 max-w-[85vw] flex-col border-r border-orange-200/60 bg-white/85 shadow-xl backdrop-blur-2xl transition-colors dark:border-orange-500/20 dark:bg-stone-900/85">
        <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4 dark:border-stone-800">
            <div class="flex items-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-orange-500 text-white">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />
                    </svg>
                </span>
                <h2 id="mobile-category-title" class="text-base font-semibold text-stone-900 dark:text-white">
                    Categories
                </h2>
            </div>

            <button
                type="button"
                class="rounded-lg p-1.5 text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-stone-100"
                data-category-close
                aria-label="Close categories menu"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto p-4" aria-label="Mobile menu categories">
            <ul class="space-y-1.5">
                <li>
                    @if ($navigate)
                        <a
                            href="{{ route('home') }}"
                            class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 {{ strtolower($activeCategory) === 'all' ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400' }}"
                        >
                            <span>All</span>
                        </a>
                    @else
                        <button
                            type="button"
                            data-category-filter="all"
                            data-category-label="All Categories"
                            class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 {{ strtolower($activeCategory) === 'all' ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400' }}"
                        >
                            <span>All</span>
                        </button>
                    @endif
                </li>

                @foreach ($categories as $cat)
                    @php
                        $catKey = strtolower(trim((string) $cat));
                        $isActive = strtolower(trim((string) $activeCategory)) === $catKey;
                    @endphp
                    <li>
                        @if ($navigate)
                            <a
                                href="{{ route('home', ['category' => $cat]) }}"
                                class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 {{ $isActive ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400' }}"
                            >
                                <span>{{ $cat }}</span>
                            </a>
                        @else
                            <button
                                type="button"
                                data-category-filter="{{ $catKey }}"
                                data-category-label="{{ $cat }}"
                                class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-left text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-orange-500 {{ $isActive ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400' }}"
                            >
                                <span>{{ $cat }}</span>
                            </button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>
    </aside>
</div>
