@php
    $settingsTabs = [
        ['label' => 'General & Identity', 'route' => 'admin.settings.general', 'active' => ['admin.settings', 'admin.settings.general']],
        ['label' => 'Payments & QR', 'route' => 'admin.settings.payments', 'active' => ['admin.settings.payments', 'admin.payment-qr']],
        ['label' => 'Store Operations', 'route' => 'admin.settings.operations', 'active' => ['admin.settings.operations']],
        ['label' => 'Delivery', 'route' => 'admin.settings.delivery', 'active' => ['admin.settings.delivery*']],
        ['label' => 'Reservations', 'route' => 'admin.settings.reservations', 'active' => ['admin.settings.reservations*']],
        ['label' => 'Festival Themes', 'route' => 'admin.settings.appearance', 'active' => ['admin.settings.appearance']],
        ['label' => 'Notifications', 'route' => 'admin.settings.notifications', 'active' => ['admin.settings.notifications']],
    ];
@endphp

<nav aria-label="Settings sections" class="mb-6 flex flex-wrap gap-2 rounded-2xl border border-stone-200/80 bg-white/75 p-2 shadow-sm backdrop-blur-xl dark:border-stone-800 dark:bg-stone-900/75">
    @foreach ($settingsTabs as $tab)
        @php($isActive = request()->routeIs($tab['active']))
        <a
            href="{{ route($tab['route']) }}"
            class="rounded-xl px-3.5 py-2 text-xs font-semibold transition sm:text-sm {{ $isActive ? 'bg-orange-500 text-white shadow-sm' : 'text-stone-600 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-300 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
        >
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>

@if (session('success'))
    <p role="status" class="mb-5 rounded-xl border border-green-200/80 bg-green-50/80 p-3 text-sm text-green-800 backdrop-blur dark:border-green-900/50 dark:bg-green-950/50 dark:text-green-300">
        {{ session('success') }}
    </p>
@endif

@if ($errors->any())
    <div role="alert" class="mb-5 rounded-xl border border-red-200/80 bg-red-50/80 p-4 text-sm text-red-800 backdrop-blur dark:border-red-900/50 dark:bg-red-950/50 dark:text-red-300">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
