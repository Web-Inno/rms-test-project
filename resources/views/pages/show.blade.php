@php
    $placeholderSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 400" fill="none"><rect width="640" height="400" fill="#F5F5F4"/><circle cx="320" cy="185" r="56" fill="#E7E5E4"/><path d="M298 158v54M290 158v20c0 5 3.5 9 8 9s8-4 8-9v-20M344 158c-8 0-14 8-14 19v13h14v22" stroke="#A8A29E" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><text x="320" y="275" text-anchor="middle" fill="#78716C" font-family="sans-serif" font-size="18" font-weight="600">RestoMenu</text></svg>';
    $placeholderImage = 'data:image/svg+xml;base64,' . base64_encode($placeholderSvg);

    $rawImage = trim((string) ($menu->image_url ?? ''));
    if ($rawImage === '') {
        $resolvedImage = $placeholderImage;
    } elseif (
        str_starts_with($rawImage, 'http://') ||
        str_starts_with($rawImage, 'https://') ||
        str_starts_with($rawImage, '//') ||
        str_starts_with($rawImage, 'data:')
    ) {
        $resolvedImage = $rawImage;
    } elseif (str_starts_with($rawImage, '/')) {
        $resolvedImage = asset(ltrim($rawImage, '/'));
    } elseif (str_starts_with($rawImage, 'storage/')) {
        $resolvedImage = asset($rawImage);
    } else {
        $resolvedImage = asset('storage/' . ltrim($rawImage, '/'));
    }

    $categoryLabel = filled($menu->category) ? $menu->category : 'Uncategorized';
    $isAvailable = (bool) $menu->is_available;
    $allPageMenus = collect([$menu])->merge($relatedMenus ?? collect());

    $sidebarCategories = \App\Models\Category::query()->orderBy('name')->pluck('name');
    if ($sidebarCategories->isEmpty()) {
        $sidebarCategories = \App\Models\Menu::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
    }
@endphp

<x-menu-layout :menus="$allPageMenus" :title="$menu->name . ' · RestoMenu'" :meta-description="$menu->description ?: ($menu->name . ' - ' . $categoryLabel . ' at RestoMenu')">
    <x-sidebar :categories="$sidebarCategories" :active-category="$categoryLabel" :navigate="true" />
    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6">
            <a
                href="{{ route('home') }}"
                class="inline-flex items-center gap-2 text-sm font-medium text-stone-600 transition hover:text-orange-600 dark:text-stone-400 dark:hover:text-orange-400"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                Back to Menu
            </a>
        </div>

        {{-- Dish Detail Card --}}
        <section class="client-glass-card overflow-hidden rounded-3xl">
            <div class="grid gap-6 p-6 sm:p-8 lg:grid-cols-12 lg:gap-10">
                <div class="lg:col-span-5">
                    <div class="aspect-[4/3] overflow-hidden rounded-2xl border border-stone-100 bg-stone-100 dark:border-stone-800 dark:bg-stone-800 lg:aspect-square">
                        <img
                            src="{{ $resolvedImage }}"
                            alt="{{ $menu->name }}"
                            onerror="this.onerror=null;this.src='{{ $placeholderImage }}';"
                            class="h-full w-full object-cover"
                        />
                    </div>
                </div>

                <div class="flex flex-col lg:col-span-7">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                            {{ $categoryLabel }}
                        </span>
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium {{ $isAvailable ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-stone-100 text-stone-600 dark:bg-stone-800 dark:text-stone-400' }}">
                            {{ $isAvailable ? 'Available' : 'Currently Unavailable' }}
                        </span>
                    </div>

                    <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-stone-900 dark:text-white sm:text-4xl">
                        {{ $menu->name }}
                    </h1>

                    <p class="mt-3 text-3xl font-bold text-orange-600 dark:text-orange-400">
                        {{ number_format((float) $menu->price, 0) }} MMK
                    </p>

                    <div class="mt-5 border-t border-stone-100 pt-5 dark:border-stone-800">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-stone-400 dark:text-stone-500">Description</h2>
                        <p class="mt-2 text-base leading-relaxed text-stone-600 dark:text-stone-300">
                            {{ $menu->description ?: 'Freshly prepared to order.' }}
                        </p>
                    </div>

                    <div class="mt-auto flex flex-wrap items-center gap-3 pt-8">
                        <div class="relative min-w-[160px]" data-cart-action-wrap data-menu-id="{{ $menu->id }}">
                            <button
                                type="button"
                                @disabled(!$isAvailable)
                                class="inline-flex w-full items-center justify-center rounded-xl px-6 py-3 text-sm font-semibold text-white shadow-sm transition focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2 {{ $isAvailable ? 'bg-orange-500 hover:bg-orange-600 active:bg-orange-700' : 'cursor-not-allowed bg-stone-300 text-stone-500' }}"
                                data-action="add-to-cart"
                                data-menu-id="{{ $menu->id }}"
                            >
                                {{ $isAvailable ? 'Add to Cart' : 'Unavailable' }}
                            </button>

                            <div
                                class="hidden w-full items-center justify-between rounded-xl border border-stone-300 bg-white px-2.5 py-2 text-stone-900 shadow-sm dark:border-stone-700 dark:bg-stone-900 dark:text-white"
                                data-card-qty-control
                                data-menu-id="{{ $menu->id }}"
                            >
                                <button
                                    type="button"
                                    data-cart-dec="{{ $menu->id }}"
                                    aria-label="Decrease {{ $menu->name }} quantity"
                                    class="inline-flex h-7 w-8 items-center justify-center rounded-lg text-base font-bold text-stone-700 transition hover:bg-stone-100 hover:text-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400"
                                >
                                    &minus;
                                </button>
                                <span data-card-qty-value class="min-w-[1.75rem] text-center text-sm font-bold tabular-nums">1</span>
                                <button
                                    type="button"
                                    data-cart-inc="{{ $menu->id }}"
                                    aria-label="Increase {{ $menu->name }} quantity"
                                    class="inline-flex h-7 w-8 items-center justify-center rounded-lg text-base font-bold text-stone-700 transition hover:bg-stone-100 hover:text-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:cursor-not-allowed disabled:opacity-40 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400"
                                >
                                    +
                                </button>
                            </div>
                        </div>

                        <a
                            href="{{ route('home') }}"
                            class="inline-flex items-center justify-center rounded-xl border border-stone-200 bg-white px-5 py-3 text-sm font-medium text-stone-700 transition hover:bg-stone-50 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:bg-stone-700"
                        >
                            Browse More Dishes
                        </a>
                    </div>
                </div>
            </div>
        </section>

        {{-- Related Menu Options --}}
        @if (isset($relatedMenus) && $relatedMenus->isNotEmpty())
            <section class="mt-12" aria-labelledby="related-options-heading">
                <div class="mb-5 flex items-end justify-between gap-4">
                    <div>
                        <h2 id="related-options-heading" class="text-2xl font-bold tracking-tight text-stone-900 dark:text-white">
                            Related Menu Options
                        </h2>
                        <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                            More dishes from {{ $categoryLabel }} and our kitchen favorites.
                        </p>
                    </div>
                </div>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($relatedMenus as $related)
                        <x-menu-card :menu="$related" :placeholder-image="$placeholderImage" />
                    @endforeach
                </div>
            </section>
        @endif

        <x-cart-modal />
    </main>
</x-menu-layout>
