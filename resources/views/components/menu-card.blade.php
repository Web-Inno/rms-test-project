@props([
    'menu',
    'placeholderImage' => '',
])

@php
    if ($placeholderImage === '') {
        $placeholderSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 400" fill="none"><rect width="640" height="400" fill="#F5F5F4"/><circle cx="320" cy="185" r="56" fill="#E7E5E4"/><path d="M298 158v54M290 158v20c0 5 3.5 9 8 9s8-4 8-9v-20M344 158c-8 0-14 8-14 19v13h14v22" stroke="#A8A29E" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><text x="320" y="275" text-anchor="middle" fill="#78716C" font-family="sans-serif" font-size="18" font-weight="600">RestoMenu</text></svg>';
        $placeholderImage = 'data:image/svg+xml;base64,' . base64_encode($placeholderSvg);
    }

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
    $categoryKey = strtolower(trim($categoryLabel));
    $isAvailable = (bool) $menu->is_available;
    $stockQty = $menu->stock_quantity !== null ? (int) $menu->stock_quantity : null;
    $isOutOfStock = $stockQty !== null && $stockQty <= 0;
    $canOrder = $isAvailable && ! $isOutOfStock;
@endphp

<article
    class="client-glass-card group flex min-w-0 flex-col overflow-hidden transition hover:border-orange-300/80 hover:shadow-xl hover:shadow-orange-500/10 dark:hover:border-orange-500/40"
    data-menu-card
    data-menu-id="{{ $menu->id }}"
    data-category="{{ $categoryKey }}"
    data-price="{{ (float) $menu->price }}"
    data-name="{{ strtolower((string) $menu->name) }}"
    data-created-at="{{ $menu->created_at?->timestamp ?? 0 }}"
>
    <div class="relative aspect-[16/10] w-full overflow-hidden bg-stone-100 dark:bg-stone-800">
        <img
            src="{{ $resolvedImage }}"
            alt="{{ $menu->name }}"
            loading="lazy"
            onerror="this.onerror=null;this.src='{{ $placeholderImage }}';"
            class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
        />

        <span class="absolute left-3 top-3 inline-flex items-center rounded-full bg-white/95 px-2.5 py-1 text-xs font-medium text-stone-700 shadow-sm backdrop-blur dark:bg-stone-900/90 dark:text-stone-200">
            {{ $categoryLabel }}
        </span>

        @if (! $isAvailable)
            <span class="absolute right-3 top-3 inline-flex items-center rounded-full bg-stone-900/85 px-2.5 py-1 text-xs font-medium text-white">
                Unavailable
            </span>
        @elseif ($isOutOfStock)
            <span class="absolute right-3 top-3 inline-flex items-center rounded-full bg-red-600/90 px-2.5 py-1 text-xs font-semibold text-white">
                Out of stock
            </span>
        @elseif ($stockQty !== null && $stockQty <= 5)
            <span class="absolute right-3 top-3 inline-flex items-center rounded-full bg-amber-500/95 px-2.5 py-1 text-xs font-semibold text-white shadow-sm">
                Only {{ $stockQty }} left
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-4 sm:p-5">
        <div class="flex items-start justify-between gap-3">
            <h2 class="text-base font-semibold leading-snug text-stone-900 dark:text-white">
                <a href="{{ route('menus.show', $menu) }}" class="transition hover:text-orange-600 dark:hover:text-orange-400 focus:outline-none focus:underline">
                    {{ $menu->name }}
                </a>
            </h2>
            <span class="shrink-0 text-base font-bold text-orange-600 dark:text-orange-400">
                {{ number_format((float) $menu->price, 0) }} MMK
            </span>
        </div>

        @if ($menu->description)
            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-stone-600 dark:text-stone-400">
                {{ $menu->description }}
            </p>
        @else
            <p class="mt-2 text-sm italic text-stone-400 dark:text-stone-500">
                Freshly prepared to order.
            </p>
        @endif

        <div class="mt-auto grid grid-cols-2 gap-2 pt-4">
            <a
                href="{{ route('menus.show', $menu) }}"
                class="inline-flex h-10 w-full items-center justify-center whitespace-nowrap rounded-xl border border-stone-200 bg-white px-3 text-sm font-medium text-stone-700 transition hover:border-stone-300 hover:bg-stone-50 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200 dark:hover:bg-stone-700"
                aria-label="View details for {{ $menu->name }}"
            >
                View Detail
            </a>

            <div class="relative min-w-0" data-cart-action-wrap data-menu-id="{{ $menu->id }}">
                <button
                    type="button"
                    @disabled(!$canOrder)
                    class="inline-flex h-10 w-full items-center justify-center whitespace-nowrap rounded-xl border border-transparent px-3 text-sm font-semibold text-white transition focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1 {{ $canOrder ? 'bg-orange-500 hover:bg-orange-600 active:bg-orange-700' : 'cursor-not-allowed bg-stone-300 text-stone-500 dark:bg-stone-700 dark:text-stone-400' }}"
                    data-action="add-to-cart"
                    data-menu-id="{{ $menu->id }}"
                    aria-label="Add {{ $menu->name }} to cart"
                >
                    {{ ! $isAvailable ? 'Unavailable' : ($isOutOfStock ? 'Out of stock' : 'Add to Cart') }}
                </button>

                <div
                    class="hidden h-10 w-full items-center justify-between rounded-xl border border-stone-300 bg-white px-1.5 text-stone-900 shadow-sm dark:border-stone-700 dark:bg-stone-900 dark:text-white"
                    data-card-qty-control
                    data-menu-id="{{ $menu->id }}"
                >
                    <button
                        type="button"
                        data-cart-dec="{{ $menu->id }}"
                        aria-label="Decrease {{ $menu->name }} quantity"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-base font-bold text-stone-700 transition hover:bg-stone-100 hover:text-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400"
                    >
                        &minus;
                    </button>
                    <span data-card-qty-value class="min-w-[1.5rem] text-center text-sm font-bold tabular-nums">1</span>
                    <button
                        type="button"
                        data-cart-inc="{{ $menu->id }}"
                        aria-label="Increase {{ $menu->name }} quantity"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-base font-bold text-stone-700 transition hover:bg-stone-100 hover:text-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 disabled:cursor-not-allowed disabled:opacity-40 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400"
                    >
                        +
                    </button>
                </div>
            </div>
        </div>
    </div>
</article>
