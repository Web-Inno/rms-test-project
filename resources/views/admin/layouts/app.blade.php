<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', 'Admin Panel')</title>
    @include('partials.favicon')
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('adminTheme');
                if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
                if (localStorage.getItem('adminSidebarCollapsed') === 'true') {
                    document.documentElement.classList.add('admin-sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="w-full min-h-screen bg-transparent text-stone-800 transition-colors dark:text-stone-100 lg:h-screen lg:overflow-hidden">
    <div aria-hidden="true" class="admin-glass-bg pointer-events-none fixed inset-0 z-0"></div>
    {{-- Top Progress Bar & Loading Pill --}}
    <div id="admin-top-progress"
        class="pointer-events-none fixed left-0 top-0 z-[70] h-1 w-0 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 opacity-0 transition-all duration-300 ease-out"
        aria-hidden="true"></div>

    <div id="admin-loading-pill"
        class="pointer-events-none fixed right-4 top-3 z-[70] hidden items-center gap-2 rounded-full border border-white/60 bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-stone-700 shadow-md backdrop-blur-xl dark:border-stone-700/70 dark:bg-stone-900/85 dark:text-stone-200"
        role="status" aria-live="polite">
        <svg class="h-3.5 w-3.5 animate-spin text-orange-500" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
        <span>Loading...</span>
    </div>

    <!-- Main application container -->
    <div class="relative z-10 flex w-full min-h-screen">
        <div class="flex flex-col w-full min-h-screen overflow-hidden lg:flex-row">
                <!-- Mobile sidebar overlay -->
                <button id="sidebar-overlay" type="button"
                    class="fixed inset-0 z-40 hidden cursor-default bg-black/40 backdrop-blur-[1px] lg:hidden"
                    aria-label="Close navigation menu" tabindex="-1">
                </button>

                <!-- Sidebar -->
                <aside id="admin-sidebar"
                class="admin-glass-sidebar fixed inset-y-0 left-0 z-50 flex h-screen w-[256px] -translate-x-full flex-col overflow-hidden text-white shadow-2xl transition-all duration-300 ease-in-out lg:w-[224px] lg:translate-x-0 lg:shadow-none"
                aria-label="Admin navigation">

                @php
                    $adminSiteName = \App\Models\Setting::siteName();
                    $adminSiteLogoUrl = \App\Models\Setting::siteLogoUrl();
                @endphp
                <!-- Sidebar logo and mobile close button -->
                <div class="flex items-center justify-between border-b border-white/20 px-5 py-5 dark:border-stone-800/80">
                    <a id="sidebar-brand-link" href="{{ route('home') }}"
                        title="Back to client site"
                        class="flex items-center gap-2.5 rounded-xl px-1 py-1 text-lg font-bold tracking-tight text-white transition hover:text-orange-100 focus:outline-none focus:ring-2 focus:ring-white/70">
                        @if ($adminSiteLogoUrl)
                            <img src="{{ $adminSiteLogoUrl }}" alt="{{ $adminSiteName }}" class="h-8 w-8 shrink-0 rounded-xl bg-white object-cover shadow-sm">
                        @else
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white text-orange-600 shadow-sm dark:bg-orange-500 dark:text-white">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 3v7a4 4 0 004 4v7M8 3v7M16 3v18M16 3c2.5 0 4 2.5 4 6s-1.5 5-4 5" />
                                </svg>
                            </span>
                        @endif
                        <span class="sidebar-label truncate">{{ $adminSiteName }}</span>
                    </a>

                    <button id="sidebar-close" type="button"
                        class="p-1.5 text-white/80 transition rounded-lg hover:bg-white/15 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/70 lg:hidden"
                        aria-label="Close sidebar">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @php
                    $pendingOrdersCount = \App\Models\Order::where('status', 'pending')->count();
                    $pendingReservationsCount = \App\Models\Reservation::where('status', \App\Models\Reservation::STATUS_PENDING_REVIEW)->count();
                    $navGroups = [
                        'Overview' => [
                            [
                                'label' => 'Dashboard',
                                'route' => 'admin.dashboard',
                                'active' => 'admin.dashboard',
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5m0 14h16" /><path stroke-linecap="round" stroke-linejoin="round" d="m7 15 4-4 3 2 5-6" />',
                            ],
                            [
                                'label' => 'Reports',
                                'route' => 'admin.reports',
                                'active' => 'admin.reports*',
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-6m4 6V7m4 10v-4M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" />',
                            ],
                            [
                                'label' => 'Accounting',
                                'route' => 'admin.accounting',
                                'active' => 'admin.accounting*',
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 12v-2m9-4a9 9 0 11-18 0 9 9 0 0118 0z" />',
                            ],
                            [
                                'label' => 'Invoices',
                                'route' => 'admin.invoices',
                                'active' => 'admin.invoices*',
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />',
                            ],
                        ],
                        'Operations' => [
                            [
                                'label' => 'Orders',
                                'route' => 'admin.orders',
                                'active' => 'admin.orders*',
                                'badge' => $pendingOrdersCount > 0 ? $pendingOrdersCount : null,
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12.2a2 2 0 002 1.6h9.9a2 2 0 002-1.6L23 8H6" /><circle cx="10" cy="21" r="1" /><circle cx="19" cy="21" r="1" />',
                            ],
                            [
                                'label' => 'Menu',
                                'route' => 'admin.menus',
                                'active' => 'admin.menus*',
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 12a8 8 0 1016 0H4z" /><path stroke-linecap="round" stroke-linejoin="round" d="M4 12a8 8 0 0116 0M12 4v8m-5-6 2 6m8-6-2 6" />',
                            ],
                            [
                                'label' => 'Categories',
                                'route' => 'admin.categories',
                                'active' => 'admin.categories*',
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h10" />',
                            ],
                            [
                                'label' => 'Tables',
                                'route' => 'admin.tables',
                                'active' => 'admin.tables*',
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 8h18M5 8v11h14V8" /><path stroke-linecap="round" stroke-linejoin="round" d="M8 8V5h8v3M8 12h8M8 15h5" />',
                            ],
                            [
                                'label' => 'Reservations',
                                'route' => 'admin.reservations.index',
                                'active' => 'admin.reservations*',
                                'badge' => $pendingReservationsCount > 0 ? $pendingReservationsCount : null,
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />',
                            ],
                            [
                                'label' => 'Kitchen Display',
                                'route' => 'admin.kitchen-display',
                                'active' => 'admin.kitchen-display*',
                                'target' => '_blank',
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h14a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V5z" /><path stroke-linecap="round" stroke-linejoin="round" d="M8 20h8M12 16v4" />',
                            ],
                        ],
                        'Customer Growth' => [
    [
        'label' => 'Customers',
        'route' => 'admin.customers',
        'active' => 'admin.customers*',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zm13 10v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" />',
    ],
    [
        'label' => 'Promotions',
        'route' => 'admin.promotions',
        'active' => 'admin.promotions*',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3l2.3 5.2 5.7.5-4.3 3.8 1.3 5.5L12 15l-5 3 1.3-5.5L4 8.7l5.7-.5L12 3z" />',
    ],
],
                        'System' => [
                            [
                                'label' => 'Settings',
                                'route' => 'admin.settings',
                                'active' => 'admin.settings*|admin.payment-qr*',
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3a1.7 1.7 0 013.4 0 1.7 1.7 0 002.6 1.1 1.7 1.7 0 012.4 2.4 1.7 1.7 0 001.1 2.6 1.7 1.7 0 010 3.4 1.7 1.7 0 00-1.1 2.6 1.7 1.7 0 01-2.4 2.4 1.7 1.7 0 00-2.6 1.1 1.7 1.7 0 01-3.4 0 1.7 1.7 0 00-2.6-1.1 1.7 1.7 0 01-2.4-2.4 1.7 1.7 0 00-1.1-2.6 1.7 1.7 0 010-3.4 1.7 1.7 0 001.1-2.6 1.7 1.7 0 012.4-2.4 1.7 1.7 0 002.6-1.1z" /><circle cx="12" cy="12" r="3" />',
                            ],
                            [
                                'label' => 'Users',
                                'route' => 'admin.users',
                                'active' => 'admin.users*',
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M18 9v6m3-3h-6M13 7a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0" />',
                            ],
                            [
                                'label' => 'Profile',
                                'route' => 'profile.edit',
                                'active' => 'profile.edit',
                                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a7.5 7.5 0 0115 0" />',
                            ],
                        ],
                    ];
                @endphp

                <!-- Sidebar navigation -->
                <nav class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto px-3 py-4">
                    @foreach ($navGroups as $groupLabel => $links)
                        @php
                            $groupKey = strtolower($groupLabel);
                            $hasActiveLink = collect($links)->contains(fn ($item) => request()->routeIs($item['active']));
                        @endphp
                        <div data-nav-group="{{ $groupKey }}" data-has-active="{{ $hasActiveLink ? 'true' : 'false' }}">
                            <button
                                type="button"
                                data-nav-group-toggle="{{ $groupKey }}"
                                aria-expanded="true"
                                aria-controls="nav-group-{{ $groupKey }}"
                                class="sidebar-label mb-1.5 flex w-full items-center gap-2 rounded-lg px-2 py-1 text-[11px] font-semibold uppercase tracking-wider text-white/75 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/50 dark:text-slate-300 dark:hover:bg-slate-800/70 dark:hover:text-white"
                            >
                                <span data-nav-group-symbol class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded border border-white/35 bg-white/10 text-[11px] font-bold leading-none dark:border-slate-600 dark:bg-slate-800">+</span>
                                <span>{{ $groupLabel }}</span>
                            </button>
                            <div id="nav-group-{{ $groupKey }}" data-nav-group-list class="ml-2 space-y-1 border-l border-white/20 pl-2 dark:border-slate-700/70">
                                @foreach ($links as $item)
                                    @php($isActive = request()->routeIs($item['active']))
                                    <a href="{{ route($item['route']) }}"
                                        title="{{ $item['label'] }}"
                                        @if (!empty($item['target'])) target="{{ $item['target'] }}" rel="noopener noreferrer" @endif
                                        aria-current="{{ $isActive ? 'page' : 'false' }}"
                                        class="sidebar-nav-link flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition focus:outline-none focus:ring-2 focus:ring-white/70 {{ $isActive ? 'bg-white/95 text-orange-600 shadow-md dark:bg-orange-500/90 dark:text-white' : 'text-white/90 hover:bg-white/15 hover:text-white dark:text-stone-300 dark:hover:bg-stone-800/80 dark:hover:text-white' }}">
                                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                                            {!! $item['icon'] !!}
                                        </svg>
                                        <span class="sidebar-label flex-1 truncate">{{ $item['label'] }}</span>
                                        @if (!empty($item['badge']))
                                            <span class="sidebar-badge inline-flex min-w-[1.25rem] items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-bold {{ $isActive ? 'bg-orange-100 text-orange-700 dark:bg-white/20 dark:text-white' : 'bg-white text-orange-600 dark:bg-orange-500 dark:text-white' }}">
                                                {{ $item['badge'] }}
                                            </span>
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>

                <div class="border-t border-white/20 p-3 space-y-1 dark:border-stone-800/80">
                    <a href="{{ route('home') }}"
                        title="Client Menu Site"
                        class="sidebar-nav-link flex items-center gap-3 rounded-xl px-3.5 py-2 text-xs font-medium text-white/75 transition hover:bg-white/10 hover:text-white focus:outline-none focus:ring-2 focus:ring-white/70 dark:text-slate-400 dark:hover:bg-slate-800/70 dark:hover:text-white">
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 3h7v7m0-7L10 14M5 10v9a2 2 0 002 2h9" />
                        </svg>
                        <span class="sidebar-label truncate">Client Menu Site</span>
                    </a>
                </div>
                </aside>

            <!-- Main content -->
            <main id="admin-main" class="flex min-w-0 flex-1 flex-col transition-all duration-300 ease-in-out lg:h-screen lg:overflow-y-auto lg:ml-[224px]">

                <!-- Top navbar -->
                <header
                    class="relative z-40 mx-4 mt-4 flex items-center justify-between gap-3 rounded-2xl border border-orange-200/60 bg-white/70 px-4 py-4 shadow-lg shadow-orange-500/5 backdrop-blur-xl dark:border-orange-500/20 dark:bg-stone-900/70 sm:mx-8 sm:px-6">

                    <!-- Hamburger and page heading -->
                    <div class="flex items-center min-w-0 gap-3">
                            <button id="sidebar-toggle" type="button"
                                class="flex items-center justify-center text-stone-700 transition rounded-lg h-9 w-9 shrink-0 hover:bg-stone-200/60 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:text-stone-200 dark:hover:bg-stone-800 lg:hidden"
                                aria-label="Open sidebar" aria-expanded="false" aria-controls="admin-sidebar">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>

                            <button id="sidebar-collapse-toggle" type="button"
                                class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-stone-200/80 bg-white/75 text-stone-600 transition hover:bg-white hover:text-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700/70 dark:bg-stone-800/75 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-orange-400 lg:inline-flex"
                                aria-label="Toggle sidebar" aria-controls="admin-sidebar" title="Expand / Collapse sidebar">
                                <svg id="sidebar-collapse-icon" class="h-4 w-4 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>

                        <div class="min-w-0">
                            <h1 class="text-xl font-bold truncate text-stone-800 dark:text-stone-100 sm:text-2xl">
                                @yield('page-title', 'Dashboard')
                            </h1>
                            @php($pageSubtitle = trim($__env->yieldContent('page-subtitle', 'Welcome back')))
                            @if ($pageSubtitle !== '')
                                <p class="mt-0.5 truncate text-xs text-stone-500 dark:text-stone-400 sm:text-sm">
                                    {{ $pageSubtitle }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <!-- Navbar actions -->
                    <div class="ml-auto flex shrink-0 items-center gap-3">
                        <div class="relative" id="admin-notifications-root"
                            data-fetch-url="{{ route('admin.notifications.index') }}"
                            data-read-all-url="{{ route('admin.notifications.read-all') }}"
                            data-clear-url="{{ route('admin.notifications.clear') }}"
                            data-read-url-template="{{ route('admin.notifications.read', ['id' => '__ID__']) }}">
                            <button
                                type="button"
                                id="admin-notif-bell"
                                aria-label="Open notifications"
                                aria-expanded="false"
                                class="relative inline-flex h-9 w-9 items-center justify-center rounded-xl border border-stone-200/80 bg-white/75 text-stone-600 transition hover:bg-white hover:text-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700/70 dark:bg-stone-800/75 dark:text-stone-300 dark:hover:bg-stone-800 dark:hover:text-orange-400"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0h6z" />
                                </svg>
                                <span id="admin-notif-badge" class="hidden absolute -right-1.5 -top-1.5 min-w-[1.1rem] items-center justify-center rounded-full bg-orange-500 px-1 text-[10px] font-bold text-white shadow">
                                    0
                                </span>
                            </button>

                            <div
                                id="admin-notif-panel"
                                class="hidden fixed inset-x-4 top-20 z-50 rounded-2xl border border-orange-200/80 bg-white/95 p-3 shadow-2xl backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95 sm:absolute sm:inset-x-auto sm:right-0 sm:top-11 sm:w-96"
                            >
                                <div class="flex items-center justify-between border-b border-stone-200/80 pb-2.5 dark:border-stone-800">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <p class="text-sm font-bold text-stone-900 dark:text-white">Notifications</p>
                                            <span id="admin-notif-ws-status" class="rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-semibold text-stone-500 dark:bg-stone-800 dark:text-stone-400">
                                                Connecting
                                            </span>
                                        </div>
                                        <p id="admin-notif-audio-status" class="text-[11px] text-stone-500 dark:text-stone-400"></p>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" id="admin-notif-test-sound" class="rounded-lg border border-stone-200 bg-stone-50 px-2 py-1 text-[11px] font-semibold text-stone-700 hover:bg-orange-50 hover:text-orange-600 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200">
                                            Test Sound
                                        </button>
                                        <button type="button" id="admin-notif-mark-all" class="rounded-lg px-2 py-1 text-[11px] font-semibold text-orange-600 hover:bg-orange-50 dark:text-orange-400 dark:hover:bg-orange-500/15">
                                            Mark all read
                                        </button>
                                        <button type="button" id="admin-notif-clear" class="rounded-lg px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/15">
                                            Clear
                                        </button>
                                    </div>
                                </div>

                                <div id="admin-notif-list" class="mt-2 max-h-72 space-y-1.5 overflow-y-auto pr-1">
                                    <p class="py-6 text-center text-xs text-stone-400">Loading notifications...</p>
                                </div>

                                <div class="mt-2.5 flex items-center justify-between border-t border-stone-200/80 pt-2 text-[11px] dark:border-stone-800">
                                    <a href="{{ route('admin.settings.notifications') }}" class="font-semibold text-orange-600 hover:underline dark:text-orange-400">
                                        Sound &amp; Store Settings
                                    </a>
                                    <a href="{{ route('admin.orders') }}" class="font-medium text-stone-500 hover:text-stone-800 dark:text-stone-400 dark:hover:text-stone-200">
                                        View Orders &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>

                        <button
                            type="button"
                            id="admin-theme-toggle"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-stone-200/80 bg-white/75 text-stone-600 transition hover:bg-white hover:text-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:border-stone-700/70 dark:bg-stone-800/75 dark:text-amber-400 dark:hover:bg-stone-800"
                            aria-label="Toggle dark mode"
                            title="Toggle Light / Dark Mode"
                        >
                            {{-- Sun (shown in dark mode) --}}
                            <svg id="theme-icon-sun" class="hidden h-4 w-4 dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="4" />
                                <path stroke-linecap="round" d="M12 2v2m0 16v2m10-10h-2M4 12H2m15.36-6.36-1.41 1.41M8.05 15.95l-1.41 1.41m12.72 0-1.41-1.41M8.05 8.05 6.64 6.64" />
                            </svg>
                            {{-- Moon (shown in light mode) --}}
                            <svg id="theme-icon-moon" class="h-4 w-4 dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3a7 7 0 009.79 9.79z" />
                            </svg>
                        </button>

                        <a href="{{ route('profile.edit') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200/70 bg-white/65 px-3 py-1.5 text-xs font-medium text-stone-700 transition hover:bg-white hover:text-orange-600 dark:border-stone-700/70 dark:bg-stone-800/65 dark:text-stone-200 dark:hover:bg-stone-800 dark:hover:text-orange-400 sm:text-sm">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.25a7.5 7.5 0 0115 0" />
                            </svg>
                            <span class="hidden sm:inline">{{ Auth::user()?->name ?? 'Profile' }}</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                class="rounded-xl border border-red-200/70 bg-red-50/70 px-3 py-1.5 text-xs font-medium text-red-600 transition hover:bg-red-100 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-400 dark:hover:bg-red-900/50 sm:text-sm">
                                Logout
                            </button>
                        </form>
                    </div>
                </header>

                <!-- Dynamic page content -->
                <section class="flex-1 min-w-0 px-4 pt-5 pb-8 sm:px-8">
                    @yield('content')
                </section>
            </main>
        </div>
    </div>

    <!-- Hamburger menu behavior -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('sidebar-overlay');
            const toggleButton = document.getElementById('sidebar-toggle');
            const closeButton = document.getElementById('sidebar-close');

            // Stop safely if the required elements are missing.
            if (!sidebar || !overlay || !toggleButton || !closeButton) {
                return;
            }

            function openSidebar() {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                toggleButton.setAttribute('aria-expanded', 'true');
                document.body.classList.add('overflow-hidden');
            }

            function closeSidebar() {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                toggleButton.setAttribute('aria-expanded', 'false');
                document.body.classList.remove('overflow-hidden');
            }

            // Open the sidebar with the hamburger button.
            toggleButton.addEventListener('click', openSidebar);

            // Close the sidebar with the close button or backdrop.
            closeButton.addEventListener('click', closeSidebar);
            overlay.addEventListener('click', closeSidebar);

            // Close after choosing a navigation link on mobile/tablet.
            sidebar.querySelectorAll('a').forEach(function(link) {
                link.addEventListener('click', function() {
                    if (window.innerWidth < 1024) {
                        closeSidebar();
                    }
                });
            });

            // Close the sidebar with the Escape key.
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeSidebar();
                }
            });

            // Reset mobile drawer state when resizing to desktop.
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 1024) {
                    closeSidebar();
                }
            });
        });

        // Admin top progress bar and form loading state
        (function() {
            const progressBar = document.getElementById('admin-top-progress');
            const loadingPill = document.getElementById('admin-loading-pill');
            let progressTimer = null;

            function startProgress(showPill = true) {
                if (!progressBar) return;
                if (progressTimer) window.clearTimeout(progressTimer);
                progressBar.style.width = '0%';
                progressBar.classList.remove('opacity-0');
                progressBar.classList.add('opacity-100');

                window.requestAnimationFrame(() => {
                    progressBar.style.width = '45%';
                });
                progressTimer = window.setTimeout(() => {
                    progressBar.style.width = '82%';
                }, 220);

                if (showPill && loadingPill) {
                    loadingPill.classList.remove('hidden');
                    loadingPill.classList.add('inline-flex');
                }
            }

            function resetProgress() {
                if (progressTimer) window.clearTimeout(progressTimer);
                if (progressBar) {
                    progressBar.style.width = '100%';
                    window.setTimeout(() => {
                        progressBar.classList.remove('opacity-100');
                        progressBar.classList.add('opacity-0');
                        progressBar.style.width = '0%';
                    }, 180);
                }
                if (loadingPill) {
                    loadingPill.classList.add('hidden');
                    loadingPill.classList.remove('inline-flex');
                }
                document.querySelectorAll('button[data-loading-disabled="true"]').forEach((btn) => {
                    btn.disabled = false;
                    if (btn.dataset.originalHtml) {
                        btn.innerHTML = btn.dataset.originalHtml;
                    }
                    delete btn.dataset.loadingDisabled;
                });
            }

            document.addEventListener('click', (event) => {
                const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
                if (!link) return;
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.defaultPrevented) return;
                if (link.target === '_blank' || link.hasAttribute('download')) return;

                const href = link.getAttribute('href') || '';
                if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
                if (href.includes('/export') || href.endsWith('/qr')) return;

                startProgress(true);
            });

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;

                startProgress(true);

                const submitter = event.submitter instanceof HTMLElement
                    ? event.submitter
                    : form.querySelector('button[type="submit"]');

                if (submitter && submitter instanceof HTMLButtonElement && !submitter.disabled) {
                    submitter.dataset.originalHtml = submitter.innerHTML;
                    submitter.dataset.loadingDisabled = 'true';
                    submitter.disabled = true;
                    if (!submitter.querySelector('svg')) {
                        submitter.textContent = 'Processing...';
                    }
                }
            });

            window.addEventListener('pageshow', resetProgress);
        })();

        // Light / Dark theme toggle
        (function() {
            const toggleBtn = document.getElementById('admin-theme-toggle');
            if (!toggleBtn) return;

            toggleBtn.addEventListener('click', () => {
                const isDark = document.documentElement.classList.toggle('dark');
                try {
                    localStorage.setItem('adminTheme', isDark ? 'dark' : 'light');
                } catch (e) {}
            });
        })();

        // Desktop sidebar expand / collapse toggle
        (function() {
            const collapseBtn = document.getElementById('sidebar-collapse-toggle');
            if (!collapseBtn) return;

            const syncAria = () => {
                const collapsed = document.documentElement.classList.contains('admin-sidebar-collapsed');
                collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            };
            syncAria();

            collapseBtn.addEventListener('click', () => {
                const collapsed = document.documentElement.classList.toggle('admin-sidebar-collapsed');
                syncAria();
                try {
                    localStorage.setItem('adminSidebarCollapsed', collapsed ? 'true' : 'false');
                } catch (e) {}
            });
        })();

        // Collapsible sidebar nav groups (+ / -)
        (function() {
            const STORAGE_KEY = 'adminCollapsedNavGroups';
            let collapsedGroups = {};
            try {
                collapsedGroups = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}') || {};
            } catch (e) {
                collapsedGroups = {};
            }

            document.querySelectorAll('[data-nav-group]').forEach((groupEl) => {
                const key = groupEl.dataset.navGroup;
                const toggleBtn = groupEl.querySelector('[data-nav-group-toggle]');
                const listEl = groupEl.querySelector('[data-nav-group-list]');
                const symbolEl = groupEl.querySelector('[data-nav-group-symbol]');
                const hasActive = groupEl.dataset.hasActive === 'true';

                if (!toggleBtn || !listEl || !symbolEl) return;

                const applyState = (isCollapsed) => {
                    listEl.classList.toggle('hidden', isCollapsed);
                    toggleBtn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
                    symbolEl.textContent = isCollapsed ? '+' : '-';
                };

                const initialCollapsed = hasActive
                    ? false
                    : (Object.prototype.hasOwnProperty.call(collapsedGroups, key) ? Boolean(collapsedGroups[key]) : true);
                applyState(initialCollapsed);

                toggleBtn.addEventListener('click', () => {
                    const nextCollapsed = !listEl.classList.contains('hidden');
                    applyState(nextCollapsed);
                    collapsedGroups[key] = nextCollapsed;
                    try {
                        localStorage.setItem(STORAGE_KEY, JSON.stringify(collapsedGroups));
                    } catch (e) {}
                });
            });
        })();

        // Admin in-app notifications: persisted history + Laravel Reverb real-time Echo listener
        (function () {
            const root = document.getElementById('admin-notifications-root');
            if (!root) return;

            const bell = document.getElementById('admin-notif-bell');
            const panel = document.getElementById('admin-notif-panel');
            const badge = document.getElementById('admin-notif-badge');
            const listEl = document.getElementById('admin-notif-list');
            const markAllBtn = document.getElementById('admin-notif-mark-all');
            const clearBtn = document.getElementById('admin-notif-clear');
            const testSoundBtn = document.getElementById('admin-notif-test-sound');
            const audioStatusEl = document.getElementById('admin-notif-audio-status');
            const wsStatusEl = document.getElementById('admin-notif-ws-status');

            const fetchUrl = root.dataset.fetchUrl;
            const readAllUrl = root.dataset.readAllUrl;
            const clearUrl = root.dataset.clearUrl;
            const readUrlTemplate = root.dataset.readUrlTemplate;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

            const SEEN_IDS_STORAGE_KEY = 'rm_admin_seen_notif_ids';
            const loadStoredSeenIds = () => {
                try {
                    const raw = window.sessionStorage.getItem(SEEN_IDS_STORAGE_KEY);
                    if (!raw) return null;
                    const parsed = JSON.parse(raw);
                    return Array.isArray(parsed) ? parsed.map(Number).filter(Boolean) : null;
                } catch {
                    return null;
                }
            };
            const storedSeenIds = loadStoredSeenIds();
            const seenIds = new Set(storedSeenIds || []);
            const seenEventKeys = new Set();
            let hasLoadedOnce = storedSeenIds !== null;
            let activeAudioCount = 0;
            const persistSeenIds = () => {
                try {
                    window.sessionStorage.setItem(SEEN_IDS_STORAGE_KEY, JSON.stringify([...seenIds].slice(-100)));
                } catch {}
            };
            let cachedItems = [];
            let unreadCount = 0;
            let currentSound = { sound_enabled: true, sound_url: '', volume: 80, categories: {} };
            let adminAudioCtx = null;

            const hideSoundBlockedPrompt = () => {
                document.getElementById('admin-sound-unlock-banner')?.remove();
            };

            const showSoundBlockedPrompt = () => {
                if (!currentSound.sound_enabled || document.getElementById('admin-sound-unlock-banner')) return;
                const btn = document.createElement('button');
                btn.id = 'admin-sound-unlock-banner';
                btn.type = 'button';
                btn.className = 'fixed bottom-4 left-4 z-[85] inline-flex items-center gap-2 rounded-full border border-amber-400/80 bg-amber-500 px-4 py-2 text-xs font-bold text-white shadow-xl shadow-amber-500/30 transition hover:bg-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-400';
                btn.innerHTML = '<span>Sound blocked by browser — Click to enable alerts</span>';
                btn.addEventListener('click', () => {
                    unlockAdminAudio();
                    playAlertSound(true, 'order');
                    hideSoundBlockedPrompt();
                });
                document.body.appendChild(btn);
            };

            const unlockAdminAudio = () => {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    if (!adminAudioCtx || adminAudioCtx.state === 'closed') {
                        adminAudioCtx = new Ctx();
                    }
                    if (adminAudioCtx.state === 'suspended') {
                        adminAudioCtx.resume().then(() => {
                            if (adminAudioCtx?.state === 'running') {
                                hideSoundBlockedPrompt();
                                document.removeEventListener('pointerdown', unlockAdminAudio);
                                document.removeEventListener('keydown', unlockAdminAudio);
                                document.removeEventListener('click', unlockAdminAudio);
                            }
                        }).catch(() => {});
                    } else if (adminAudioCtx.state === 'running') {
                        hideSoundBlockedPrompt();
                        document.removeEventListener('pointerdown', unlockAdminAudio);
                        document.removeEventListener('keydown', unlockAdminAudio);
                        document.removeEventListener('click', unlockAdminAudio);
                    }
                } catch {}
            };

            document.addEventListener('pointerdown', unlockAdminAudio);
            document.addEventListener('keydown', unlockAdminAudio);
            document.addEventListener('click', unlockAdminAudio);

            const playFallbackBeep = async (volumeRatio = 0.8) => {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return false;
                    if (!adminAudioCtx || adminAudioCtx.state === 'closed') {
                        adminAudioCtx = new Ctx();
                    }
                    if (adminAudioCtx.state === 'suspended') {
                        await Promise.race([
                            adminAudioCtx.resume(),
                            new Promise((r) => setTimeout(r, 150)),
                        ]);
                    }
                    if (adminAudioCtx.state !== 'running') {
                        return false;
                    }
                    const now = adminAudioCtx.currentTime;
                    const osc = adminAudioCtx.createOscillator();
                    const gain = adminAudioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(880, now);
                    osc.frequency.setValueAtTime(1046.5, now + 0.12);
                    gain.gain.setValueAtTime(0.001, now);
                    gain.gain.exponentialRampToValueAtTime(Math.max(0.05, 0.3 * volumeRatio), now + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + 0.36);
                    osc.connect(gain).connect(adminAudioCtx.destination);
                    osc.start(now);
                    osc.stop(now + 0.37);
                    await new Promise((r) => setTimeout(r, 400));
                    return true;
                } catch {
                    return false;
                }
            };

            const categoryForEventType = (eventType) => {
                const type = String(eventType || '').toLowerCase();
                if (type === 'reservation_pending' || type.startsWith('reservation_')) return 'reservation';
                if (type === 'low_stock' || type === 'out_of_stock') return 'low_stock';
                return 'order';
            };

            const escapeHtml = (str) => String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');

            const setWsStatus = (label, tone = 'neutral') => {
                if (!wsStatusEl) return;
                wsStatusEl.textContent = label;
                const styles = {
                    live: 'rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
                    warn: 'rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
                    neutral: 'rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-semibold text-stone-500 dark:bg-stone-800 dark:text-stone-400',
                };
                wsStatusEl.className = styles[tone] || styles.neutral;
            };

            const playAlertSound = (isManualTest = false, category = 'order') => new Promise((resolve) => {
                if (!isManualTest && !currentSound.sound_enabled) return resolve(false);

                const volumeRatio = Math.max(0, Math.min(1, Number(currentSound.volume ?? 80) / 100));
                const soundUrl = currentSound.categories?.[category]?.sound_url || currentSound.sound_url;

                const tryFallback = async () => {
                    const ok = await playFallbackBeep(volumeRatio);
                    if (ok) {
                        hideSoundBlockedPrompt();
                        if (audioStatusEl) {
                            audioStatusEl.textContent = isManualTest ? 'Sound unlocked & ready' : '';
                            audioStatusEl.className = 'text-[11px] text-emerald-600 dark:text-emerald-400';
                        }
                    } else {
                        showSoundBlockedPrompt();
                        if (audioStatusEl) {
                            audioStatusEl.textContent = 'Sound blocked by browser — click Test Sound to enable';
                            audioStatusEl.className = 'text-[11px] font-medium text-amber-600 dark:text-amber-400';
                        }
                    }
                    return ok;
                };

                if (!soundUrl) {
                    activeAudioCount += 1;
                    tryFallback().then((ok) => {
                        activeAudioCount = Math.max(0, activeAudioCount - 1);
                        resolve(ok);
                    });
                    return;
                }

                const audio = new Audio(soundUrl);
                audio.volume = volumeRatio;

                let settled = false;
                activeAudioCount += 1;
                const finish = (ok) => {
                    if (settled) return;
                    settled = true;
                    activeAudioCount = Math.max(0, activeAudioCount - 1);
                    resolve(ok);
                };

                audio.addEventListener('ended', () => finish(true), { once: true });
                audio.addEventListener('error', () => {
                    tryFallback().then(finish);
                }, { once: true });
                setTimeout(() => finish(true), 2500);

                audio.play().then(() => {
                    hideSoundBlockedPrompt();
                    if (audioStatusEl) {
                        audioStatusEl.textContent = isManualTest ? 'Sound unlocked & ready' : '';
                        audioStatusEl.className = 'text-[11px] text-emerald-600 dark:text-emerald-400';
                    }
                }).catch(() => {
                    tryFallback().then(finish);
                });
            });

            const playQueuedCategories = async (categories) => {
                const unique = [...new Set(categories)];
                for (const category of unique) {
                    const played = await playAlertSound(false, category);
                    if (!played) break;
                }
            };

            const showOrderToast = (payload) => {
                let container = document.getElementById('admin-realtime-toast-container');
                if (!container) {
                    container = document.createElement('div');
                    container.id = 'admin-realtime-toast-container';
                    container.className = 'fixed bottom-4 right-4 z-[80] flex w-full max-w-sm flex-col gap-2 px-4 sm:px-0';
                    document.body.appendChild(container);
                }

                const eventType = String(payload.event_type || '').toLowerCase();
                let borderClass = 'border-orange-300/80 shadow-orange-500/15 dark:border-orange-500/40';
                let accentClass = 'text-orange-600 dark:text-orange-400';
                let btnClass = 'bg-orange-500 hover:bg-orange-600';
                let typeLabel = escapeHtml(String(payload.order_type || 'order').replace('_', '-').toUpperCase());
                let actionLabel = 'Open Order';

                if (eventType === 'out_of_stock') {
                    borderClass = 'border-red-300/80 shadow-red-500/15 dark:border-red-500/40';
                    accentClass = 'text-red-600 dark:text-red-400';
                    btnClass = 'bg-red-600 hover:bg-red-700';
                    typeLabel = 'OUT OF STOCK';
                    actionLabel = 'View Item';
                } else if (eventType === 'low_stock') {
                    borderClass = 'border-amber-300/80 shadow-amber-500/15 dark:border-amber-500/40';
                    accentClass = 'text-amber-600 dark:text-amber-400';
                    btnClass = 'bg-amber-600 hover:bg-amber-700';
                    typeLabel = 'LOW STOCK';
                    actionLabel = 'View Item';
                } else if (eventType.startsWith('reservation_')) {
                    borderClass = 'border-emerald-300/80 shadow-emerald-500/15 dark:border-emerald-500/40';
                    accentClass = 'text-emerald-600 dark:text-emerald-400';
                    btnClass = 'bg-emerald-600 hover:bg-emerald-700';
                    typeLabel = 'RESERVATION';
                    actionLabel = 'Open Reservation';
                }

                const toast = document.createElement('div');
                toast.className = `rounded-2xl border ${borderClass} bg-white/95 p-4 shadow-2xl backdrop-blur-xl dark:bg-stone-900/95`;
                const tableTag = payload.table_name ? `Table ${escapeHtml(payload.table_name)} &middot; ` : '';

                toast.innerHTML = `
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold uppercase tracking-wider ${accentClass}">${typeLabel}</p>
                            <p class="mt-0.5 text-sm font-bold text-stone-900 dark:text-white">${escapeHtml(payload.title || payload.order_number)}</p>
                            <p class="mt-0.5 text-xs text-stone-600 dark:text-stone-300">${tableTag}${escapeHtml(payload.body)}</p>
                            <div class="mt-2.5 flex items-center gap-3">
                                <a href="${escapeHtml(payload.url || '#')}" class="inline-flex items-center rounded-lg ${btnClass} px-3 py-1 text-xs font-semibold text-white transition">
                                    ${actionLabel}
                                </a>
                                <button type="button" data-toast-close class="text-xs font-medium text-stone-500 hover:text-stone-800 dark:text-stone-400 dark:hover:text-stone-200">
                                    Dismiss
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                toast.querySelector('[data-toast-close]')?.addEventListener('click', () => toast.remove());
                container.appendChild(toast);
                window.setTimeout(() => toast.remove(), 12000);
            };

            const renderNotifications = () => {
                if (badge) {
                    badge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
                    badge.classList.toggle('hidden', unreadCount <= 0);
                    badge.classList.toggle('inline-flex', unreadCount > 0);
                }

                if (!listEl) return;

                if (!cachedItems.length) {
                    listEl.innerHTML = '<p class="py-6 text-center text-xs text-stone-400">No notifications yet.</p>';
                    return;
                }

                listEl.innerHTML = cachedItems.map((item) => {
                    const bgClass = item.is_read
                        ? 'bg-transparent hover:bg-stone-100/80 dark:hover:bg-stone-800/70'
                        : 'bg-orange-50/80 hover:bg-orange-100/80 dark:bg-orange-500/15 dark:hover:bg-orange-500/25';
                    const dot = item.is_read
                        ? ''
                        : '<span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-orange-500"></span>';
                    return `
                        <a href="${escapeHtml(item.url || '#')}" data-notif-item="${Number(item.id)}" data-notif-read="${item.is_read ? '1' : '0'}"
                           class="flex items-start gap-2.5 rounded-xl px-2.5 py-2 transition ${bgClass}">
                            ${dot}
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-semibold text-stone-900 dark:text-white">${escapeHtml(item.title)}</p>
                                <p class="mt-0.5 line-clamp-2 text-[11px] text-stone-600 dark:text-stone-300">${escapeHtml(item.body)}</p>
                                <p class="mt-1 text-[10px] text-stone-400">${escapeHtml(item.created_at_human)}</p>
                            </div>
                        </a>
                    `;
                }).join('');
            };

            const loadPersistedNotifications = async () => {
                try {
                    const res = await fetch(fetchUrl, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.sound) currentSound = data.sound;

                    const items = Array.isArray(data.items) ? data.items : [];
                    const newPlayableCategories = [];
                    items.forEach((it) => {
                        const nid = Number(it.id || 0);
                        if (nid && !seenIds.has(nid)) {
                            seenIds.add(nid);
                            if (hasLoadedOnce && it.play_sound && !it.is_read) {
                                newPlayableCategories.push(categoryForEventType(it.event_type));
                            }
                        }
                    });
                    hasLoadedOnce = true;
                    persistSeenIds();
                    cachedItems = items;
                    unreadCount = Number(data.unread_count || 0);

                    if (audioStatusEl && !audioStatusEl.textContent && !currentSound.sound_enabled) {
                        audioStatusEl.textContent = 'Sound muted';
                    }

                    renderNotifications();

                    if (newPlayableCategories.length > 0) {
                        playQueuedCategories(newPlayableCategories);
                    }
                } catch {}
            };

            const handleIncomingOrderBroadcast = (payload) => {
                const nid = Number(payload.notification_id || 0);
                const eKey = String(payload.event_key || '');
                if ((nid && seenIds.has(nid)) || (eKey && seenEventKeys.has(eKey))) {
                    return;
                }
                if (nid) {
                    seenIds.add(nid);
                    persistSeenIds();
                }
                if (eKey) seenEventKeys.add(eKey);

                cachedItems.unshift({
                    id: nid,
                    order_id: payload.order_id,
                    event_type: payload.event_type || 'order_created',
                    title: payload.title,
                    body: payload.body,
                    url: payload.url,
                    is_read: false,
                    play_sound: Boolean(payload.play_sound),
                    created_at_human: payload.created_at_human || 'Just now',
                });
                cachedItems = cachedItems.slice(0, 15);
                unreadCount += 1;
                renderNotifications();
                showOrderToast(payload);

                if (payload.play_sound) {
                    playAlertSound(false, categoryForEventType(payload.event_type));
                }
            };

            bell?.addEventListener('click', (e) => {
                e.stopPropagation();
                const isHidden = panel?.classList.contains('hidden');
                panel?.classList.toggle('hidden', !isHidden);
                bell.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            });

            document.addEventListener('click', (e) => {
                if (!root.contains(e.target)) {
                    panel?.classList.add('hidden');
                    bell?.setAttribute('aria-expanded', 'false');
                }
            });

            listEl?.addEventListener('click', (e) => {
                const link = e.target.closest('[data-notif-item]');
                if (!link) return;
                const id = link.dataset.notifItem;
                if (id && link.dataset.notifRead !== '1') {
                    const url = readUrlTemplate.replace('__ID__', id);
                    fetch(url, {
                        method: 'PATCH',
                        keepalive: true,
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    }).catch(() => {});
                }
            });

            markAllBtn?.addEventListener('click', async () => {
                await fetch(readAllUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                }).catch(() => {});
                loadPersistedNotifications();
            });

            clearBtn?.addEventListener('click', async () => {
                if (!clearUrl) return;
                const res = await fetch(clearUrl, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                }).catch(() => null);
                if (res && res.ok) {
                    cachedItems = [];
                    unreadCount = 0;
                    seenIds.clear();
                    persistSeenIds();
                    seenEventKeys.clear();
                    renderNotifications();
                }
            });

            testSoundBtn?.addEventListener('click', () => {
                unlockAdminAudio();
                playAlertSound(true, 'order');
            });

            loadPersistedNotifications();
            setInterval(loadPersistedNotifications, 5000);

            // app.js is a deferred module, so Echo may not exist until DOMContentLoaded.
            const broadcastOrderChange = (payload) => {
                document.dispatchEvent(new CustomEvent('admin:orders:changed', { detail: payload }));
            };

            const connectAdminRealtime = () => {
                if (!window.Echo) {
                    setWsStatus('WS Not Configured', 'neutral');
                    return;
                }

                const pusherConn = window.Echo.connector?.pusher?.connection;
                let hasConnectedOnce = false;
                if (pusherConn) {
                    if (pusherConn.state === 'connected') {
                        setWsStatus('Live', 'live');
                        hasConnectedOnce = true;
                    }
                    pusherConn.bind('connected', () => {
                        setWsStatus('Live', 'live');
                        if (hasConnectedOnce) {
                            loadPersistedNotifications();
                            broadcastOrderChange({ action: 'reconnected' });
                        }
                        hasConnectedOnce = true;
                    });
                    pusherConn.bind('connecting', () => setWsStatus('Reconnecting...', 'warn'));
                    pusherConn.bind('unavailable', () => setWsStatus('Offline', 'warn'));
                    pusherConn.bind('disconnected', () => setWsStatus('Offline', 'warn'));
                }

                window.Echo.private('admin.orders')
                    .listen('.order.created', handleIncomingOrderBroadcast)
                    .listen('.order.created', broadcastOrderChange)
                    .listen('.order.updated', (payload) => {
                        loadPersistedNotifications();
                        broadcastOrderChange(payload);
                    });

                window.Echo.private('admin.notifications')
                    .listen('.notification.created', handleIncomingOrderBroadcast);
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', connectAdminRealtime);
            } else {
                connectAdminRealtime();
            }

            window.rmSubscribeAdminReload = (subscriptions) => {
                let timer = null;
                let waitStart = 0;
                const tryReload = () => {
                    const activeTag = document.activeElement?.tagName;
                    const isTyping = activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT';
                    const hasOpenDialog = Boolean(document.querySelector('[role="dialog"]:not(.hidden)'));
                    if (isTyping || hasOpenDialog) return;
                    if (activeAudioCount > 0 && Date.now() - waitStart < 5000) {
                        timer = setTimeout(tryReload, 250);
                        return;
                    }
                    window.location.reload();
                };
                const scheduleReload = () => {
                    if (timer) clearTimeout(timer);
                    waitStart = Date.now();
                    timer = setTimeout(tryReload, 800);
                };

                const attach = () => {
                    if (!window.Echo || !Array.isArray(subscriptions)) return;
                    subscriptions.forEach((sub) => {
                        const ch = sub.type === 'private'
                            ? window.Echo.private(sub.channel)
                            : window.Echo.channel(sub.channel);
                        (sub.events || []).forEach((ev) => ch.listen(ev, scheduleReload));
                    });
                    const conn = window.Echo.connector?.pusher?.connection;
                    let connectedBefore = conn?.state === 'connected';
                    conn?.bind('connected', () => {
                        if (connectedBefore) scheduleReload();
                        connectedBefore = true;
                    });
                };

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', attach);
                } else {
                    attach();
                }
            };
        })();
    </script>

</body>

</html>
