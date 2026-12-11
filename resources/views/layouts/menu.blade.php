@props([
    'menus' => collect(),
    'title' => null,
    'tableName' => null,
    'tableToken' => null,
    'metaDescription' => null,
])

@php
    $menuItems = $menus instanceof \Illuminate\Pagination\AbstractPaginator
        ? collect($menus->items())
        : collect($menus);

    $placeholderSvg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 400" fill="none"><rect width="640" height="400" fill="#F5F5F4"/><circle cx="320" cy="185" r="56" fill="#E7E5E4"/><path d="M298 158v54M290 158v20c0 5 3.5 9 8 9s8-4 8-9v-20M344 158c-8 0-14 8-14 19v13h14v22" stroke="#A8A29E" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><text x="320" y="275" text-anchor="middle" fill="#78716C" font-family="sans-serif" font-size="18" font-weight="600">RestoMenu</text></svg>';
    $placeholderImage = 'data:image/svg+xml;base64,' . base64_encode($placeholderSvg);

    $resolveImageUrl = function ($rawUrl) use ($placeholderImage) {
        $raw = trim((string) ($rawUrl ?? ''));
        if ($raw === '') {
            return $placeholderImage;
        }
        if (
            str_starts_with($raw, 'http://') ||
            str_starts_with($raw, 'https://') ||
            str_starts_with($raw, '//') ||
            str_starts_with($raw, 'data:')
        ) {
            return $raw;
        }
        if (str_starts_with($raw, '/')) {
            return asset(ltrim($raw, '/'));
        }
        if (str_starts_with($raw, 'storage/')) {
            return asset($raw);
        }

        return asset('storage/' . ltrim($raw, '/'));
    };

    $menuPayload = $menuItems->map(function ($menu) use ($resolveImageUrl) {
        $categoryLabel = filled($menu->category) ? $menu->category : 'Uncategorized';

        return [
            'id' => (int) $menu->id,
            'name' => (string) $menu->name,
            'description' => (string) ($menu->description ?? ''),
            'price' => (float) $menu->price,
            'category' => $categoryLabel,
            'categoryKey' => strtolower(trim($categoryLabel)),
            'is_available' => (bool) $menu->is_available,
            'stock_quantity' => $menu->stock_quantity !== null ? (int) $menu->stock_quantity : null,
            'image_url' => $resolveImageUrl($menu->image_url ?? null),
        ];
    })->values();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth overflow-x-clip">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $siteName = \App\Models\Setting::siteName();
        $pageTitle = $title ?? ($tableName ? "{$siteName} · Table {$tableName}" : "{$siteName} · Freshly Prepared Restaurant Menu");
        $pageDescription = $metaDescription ?: "Explore {$siteName} dishes, daily chef specials, categories, and order directly from your table.";
    @endphp
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($pageDescription), 160) }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($pageDescription), 160) }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @if (config('services.google.site_verification'))
        <meta name="google-site-verification" content="{{ config('services.google.site_verification') }}">
    @endif
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('clientTheme');
                if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-clip bg-transparent font-sans text-stone-900 antialiased transition-colors dark:text-stone-100">
    <div aria-hidden="true" class="client-glass-bg pointer-events-none fixed inset-0 -z-10"></div>
    <div id="menu-app" class="flex min-h-screen flex-col overflow-x-clip" data-table-name="{{ $tableName ?? '' }}" data-table-token="{{ $tableToken ?? '' }}" data-placeholder-image="{{ $placeholderImage }}">
        <x-festival-overlay />
        <x-header />

        <div class="flex-1">
            {{ $slot }}
        </div>

        <x-footer />

        <script type="application/json" id="menu-app-data">@json($menuPayload)</script>
    </div>

    <button
        type="button"
        id="back-to-top-btn"
        aria-label="Back to top"
        title="Back to top"
        class="pointer-events-none fixed bottom-6 right-6 z-40 inline-flex h-11 w-11 translate-y-4 items-center justify-center rounded-full border border-white/50 bg-gradient-to-br from-orange-500/90 via-amber-500/90 to-orange-600/90 text-white opacity-0 shadow-lg shadow-orange-500/30 backdrop-blur-xl transition-all duration-300 hover:scale-105 hover:from-orange-500 hover:to-orange-600 hover:shadow-orange-500/45 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-orange-300/30 dark:shadow-orange-950/60"
    >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
        </svg>
    </button>
</body>
</html>
