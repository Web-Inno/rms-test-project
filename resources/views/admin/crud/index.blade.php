@extends('admin.layouts.app')

@section('title', $title . ' | Admin Panel')
@section('page-title', $title)
@section('page-subtitle', $resource === 'orders' ? 'Review, update, and remove orders' : 'Manage ' . strtolower($title) . ' records')

@section('content')
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        @if (in_array($resource, ['menus', 'orders', 'tables', 'categories', 'users'], true))
            @php
                $activeFilters = $filters ?? [];
                $hasActiveFilters = filled($search ?? '') || collect($activeFilters)->contains(fn ($f) => filled($f['value'] ?? ''));
            @endphp
            <form method="GET" action="{{ route("admin.{$resource}") }}" role="search" class="flex flex-1 flex-wrap items-center gap-2" data-admin-filter-form>
                <label for="admin-search" class="sr-only">Search {{ strtolower($title) }}</label>
                <input id="admin-search" type="search" name="q" value="{{ $search ?? '' }}"
                    placeholder="Search {{ strtolower($title) }}..."
                    class="min-w-[180px] flex-1 sm:max-w-xs rounded-xl border border-stone-200/80 bg-white/80 px-3.5 py-2 text-sm text-stone-800 backdrop-blur outline-none transition placeholder:text-stone-400 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-100 dark:placeholder:text-stone-500 dark:focus:border-orange-400">

                @foreach ($activeFilters as $filterKey => $filter)
                    @php
                        $currentVal = (string) ($filter['value'] ?? '');
                        $currentLabel = $currentVal !== '' && isset($filter['options'][$currentVal])
                            ? $filter['options'][$currentVal]
                            : $filter['label'];
                        $isSelected = $currentVal !== '';
                    @endphp
                    <div class="relative" data-orange-select>
                        <input type="hidden" name="{{ $filterKey }}" value="{{ $currentVal }}" data-orange-select-input>
                        <button
                            type="button"
                            data-orange-select-trigger
                            aria-haspopup="listbox"
                            aria-expanded="false"
                            class="inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-sm font-medium backdrop-blur outline-none transition focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 {{ $isSelected ? 'border-orange-400/80 bg-orange-50/90 text-orange-700 dark:border-orange-500/50 dark:bg-orange-500/15 dark:text-orange-300' : 'border-stone-200/80 bg-white/80 text-stone-700 hover:border-orange-300 dark:border-stone-700 dark:bg-stone-900/80 dark:text-stone-200 dark:hover:border-orange-500/40' }}"
                        >
                            <span>{{ $currentLabel }}</span>
                            <svg class="h-4 w-4 text-orange-500 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div
                            data-orange-select-menu
                            role="listbox"
                            class="absolute left-0 z-30 mt-1.5 hidden min-w-[180px] overflow-hidden rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                        >
                            <button
                                type="button"
                                role="option"
                                data-orange-select-option=""
                                class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $currentVal === '' ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-200 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                            >
                                <span>{{ $filter['label'] }}</span>
                            </button>
                            @foreach ($filter['options'] as $optValue => $optLabel)
                                @php $activeOpt = $currentVal === (string) $optValue; @endphp
                                <button
                                    type="button"
                                    role="option"
                                    data-orange-select-option="{{ $optValue }}"
                                    class="mt-0.5 flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $activeOpt ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-200 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                >
                                    <span>{{ $optLabel }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <button type="submit" class="inline-flex items-center rounded-xl bg-orange-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-1">
                    Filter
                </button>
                @if ($hasActiveFilters)
                    <a href="{{ route("admin.{$resource}") }}" class="rounded-xl px-3 py-2 text-xs font-semibold text-orange-600 transition hover:bg-orange-50 dark:text-orange-400 dark:hover:bg-orange-500/15">
                        Reset
                    </a>
                @endif
            </form>
        @else
            <div></div>
        @endif

        <div class="flex flex-wrap items-center gap-2">
            @if ($resource === 'menus')
                <div class="inline-flex items-center rounded-xl border border-stone-200/80 bg-white/80 p-1 backdrop-blur dark:border-stone-700/70 dark:bg-stone-900/80" role="group" aria-label="Menu layout view">
                    <button
                        type="button"
                        data-menu-view-btn="table"
                        aria-pressed="true"
                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition bg-orange-500 text-white shadow-sm"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <span>Table</span>
                    </button>
                    <button
                        type="button"
                        data-menu-view-btn="grid"
                        aria-pressed="false"
                        class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition text-stone-600 hover:text-orange-600 dark:text-stone-300 dark:hover:text-orange-300"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                        </svg>
                        <span>Grid</span>
                    </button>
                </div>
            @endif

            @if ($resource === 'orders')
                <button
                    type="button"
                    id="orders-project-kitchen-btn"
                    data-kitchen-url="{{ route('admin.kitchen-display') }}"
                    class="admin-btn-primary h-auto px-4 py-2.5 text-sm"
                    title="Open Kitchen Display on secondary monitor or new window"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h14a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 20h8M12 16v4" />
                    </svg>
                    Project Kitchen Monitor
                </button>
                <script>
                    document.getElementById('orders-project-kitchen-btn')?.addEventListener('click', async function () {
                        const baseUrl = this.dataset.kitchenUrl;
                        if (!baseUrl) return;

                        if (typeof window.getScreenDetails === 'function') {
                            try {
                                const details = await window.getScreenDetails();
                                const external = details.screens.find((s) => s !== details.currentScreen);
                                if (external) {
                                    const features = `popup=yes,left=${external.availLeft},top=${external.availTop},width=${external.availWidth},height=${external.availHeight}`;
                                    const url = new URL(baseUrl, window.location.origin);
                                    url.searchParams.set('projected', '1');
                                    const win = window.open(url.toString(), 'restoKitchenMonitor', features);
                                    if (win) {
                                        win.focus();
                                        return;
                                    }
                                }
                            } catch (err) {
                                // Permission denied or single screen; fall back to opening a new tab/window.
                            }
                        }

                        window.open(baseUrl, 'restoKitchenMonitor', 'noopener');
                    });
                </script>
            @else
                <a href="{{ route("admin.{$resource}.create") }}" class="admin-btn-primary h-auto px-4 py-2.5 text-sm">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    Create {{ strtolower($title) }}
                </a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <p role="status" class="mb-4 rounded-xl border border-green-200/80 bg-green-50/80 p-3 text-sm text-green-800 backdrop-blur dark:border-green-900/50 dark:bg-green-950/50 dark:text-green-300">{{ session('success') }}</p>
    @endif

    @if (session('error'))
        <p role="alert" class="mb-4 rounded-xl border border-red-200/80 bg-red-50/80 p-3 text-sm text-red-800 backdrop-blur dark:border-red-900/50 dark:bg-red-950/50 dark:text-red-300">{{ session('error') }}</p>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-xl border border-amber-200/80 bg-amber-50/80 p-3 text-sm text-amber-900 backdrop-blur dark:border-amber-900/50 dark:bg-amber-950/50 dark:text-amber-200">
            {{ $errors->first() }}
        </div>
    @endif

    <div @if ($resource === 'orders') id="admin-orders-live" @endif>
    @if ($records->isEmpty())
        <div class="admin-glass-card p-8 text-center">
            <p class="text-slate-600 dark:text-slate-300">No {{ strtolower($title) }} records yet.</p>
            @if ($resource !== 'orders')
                <a href="{{ route("admin.{$resource}.create") }}" class="admin-btn-primary mt-4 h-auto px-4 py-2 text-sm">Create the first one</a>
            @endif
        </div>
    @else
        <x-admin-batch-bar :action="route('admin.' . $resource . '.batch-destroy')" :entity-label="strtolower($title)" />

        <div class="admin-glass-card overflow-hidden" @if ($resource === 'menus') id="admin-menus-table-view" @endif>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="admin-table-head">
                        <tr>
                            <th scope="col" class="w-10 px-4 py-3.5">
                                <input type="checkbox" id="admin-batch-select-all" aria-label="Select all records"
                                    class="h-4 w-4 cursor-pointer rounded border-stone-300 text-orange-500 accent-orange-500 focus:ring-orange-500 dark:border-stone-600 dark:bg-stone-800">
                            </th>
                            @foreach ($columns as $label)
                                <th scope="col" class="px-5 py-3.5 whitespace-nowrap">{{ $label }}</th>
                            @endforeach
                            <th scope="col" class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="admin-table-body">
                        @foreach ($records as $record)
                            @php
                                $disableBatchSelect = $resource === 'users' && (int) $record->id === (int) auth()->id();
                            @endphp
                            <tr class="admin-table-row">
                                <td class="w-10 px-4 py-3.5">
                                    <input
                                        type="checkbox"
                                        data-batch-checkbox
                                        value="{{ $record->id }}"
                                        aria-label="Select {{ strtolower($title) }} #{{ $record->id }}"
                                        @disabled($disableBatchSelect)
                                        @if ($disableBatchSelect) title="You cannot delete your own active account" @endif
                                        class="h-4 w-4 cursor-pointer rounded border-stone-300 text-orange-500 accent-orange-500 focus:ring-orange-500 disabled:cursor-not-allowed disabled:opacity-40 dark:border-stone-600 dark:bg-stone-800"
                                    >
                                </td>
                                @foreach ($columns as $key => $label)
                                    <td class="px-5 py-3.5 text-slate-700 dark:text-slate-200 whitespace-nowrap">
                                        @if ($resource === 'orders' && $key === 'order_number')
                                            <div class="space-y-0.5 whitespace-nowrap">
                                                <p class="font-mono text-sm font-bold tracking-wide text-slate-900 dark:text-white">{{ $record->order_number }}</p>
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1">
                                                    <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5 text-black dark:text-gray-200">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                                    </svg>
                                                    {{ $record->created_at?->format('M j, H:i') }}
                                                </div>
                                            </div>
                                        @elseif ($resource === 'orders' && $key === 'items_summary')
                                            @php
                                                $orderItems = $record->items ?? collect();
                                                $shownItems = $orderItems->take(2);
                                                $extraCount = max(0, $orderItems->count() - 2);
                                            @endphp
                                            <div class="space-y-1 text-xs">
                                                @forelse ($shownItems as $orderItem)
                                                    <div>
                                                        <p class="text-slate-700 dark:text-slate-200">
                                                            <span class="font-semibold">{{ $orderItem->quantity }}&times;</span>
                                                            <span class="whitespace-nowrap">{{ $orderItem->menu?->name ?? 'Menu item' }}</span>
                                                        </p>
                                                        @if ($orderItem->notes)
                                                            <p class="text-[11px] font-medium text-amber-700 dark:text-amber-300">
                                                                Note: {{ $orderItem->notes }}
                                                            </p>
                                                        @endif
                                                    </div>
                                                @empty
                                                    <span class="text-slate-400">—</span>
                                                @endforelse
                                                @if ($record->notes)
                                                    <p class="text-[11px] italic text-stone-500 dark:text-stone-400" title="{{ $record->notes }}">
                                                        <span class="text-black dark:text-gray-200">Order note: </span> <br> {{ \Illuminate\Support\Str::limit($record->notes, 60) }}
                                                    </p>
                                                    
                                                @endif
                                                @if ($extraCount > 0)
                                                    <p class="text-[11px] font-medium text-orange-600 dark:text-orange-400">+{{ $extraCount }} more</p>
                                                @endif
                                            </div>
                                        @elseif ($resource === 'orders' && $key === 'order_type')
                                            <div class="space-y-0.5 text-xs">
                                                @if ($record->order_type === 'delivery')
                                                    <span class="rounded-full bg-purple-50 px-2 py-0.5 font-semibold text-purple-700 dark:bg-purple-950/60 dark:text-purple-300 w-full block m-auto text-center">Delivery</span>
                                                    <p class="font-medium text-slate-800 dark:text-slate-100 text-center">{{ $record->customer_name ?? 'Guest' }} @if($record->customer_phone) <br> {{ $record->customer_phone }}@endif</p>
                                                    @if ($record->delivery_area_name)
                                                        <p class="text-[11px] font-semibold text-orange-700 dark:text-orange-300">{{ $record->delivery_area_name }}</p>
                                                    @endif
                                                    @if ($record->delivery_address)
                                                        <p class="max-w-[200px] truncate text-slate-500 dark:text-slate-400" title="{{ $record->delivery_address }}">{{ $record->delivery_address }}</p>
                                                    @endif
                                                @elseif ($record->order_type === 'pickup')
                                                    <span class="rounded-full bg-sky-50 px-2 py-0.5 font-semibold text-sky-700 dark:bg-sky-950/60 dark:text-sky-300 w-full block m-auto text-center">Pickup</span>
                                                    @if ($record->customer_name || $record->customer_phone)
                                                        <p class="font-medium text-slate-800 dark:text-slate-100 text-center">{{ $record->customer_name ?? 'Walk-in' }} @if($record->customer_phone) <br> {{ $record->customer_phone }}@endif</p>
                                                    @endif
                                                @else
                                                    <span class="rounded-full bg-orange-50 px-2 py-0.5 font-semibold text-orange-700 dark:bg-orange-950/60 dark:text-orange-300 w-full block m-auto text-center">Dine-in</span>
                                                    <p class="font-medium text-slate-800 dark:text-slate-100 text-center">{{ $record->table?->name ? 'Table ' . $record->table->name : 'Walk-in' }}</p>
                                                    @if ($record->session)
                                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                            Session #{{ $record->session->id }} · Code {{ $record->session->join_code }}
                                                        </p>
                                                    @endif
                                                @endif
                                            </div>
                                        @elseif ($resource === 'orders' && $key === 'payment_status')
                                            <div class="space-y-1.5 text-xs">
                                                @php
                                                    $isCashOrder = ($record->payment_method ?? 'mmqr') === 'cash';
                                                    $paymentBadgeLabel = $record->payment_status === 'verified'
                                                        ? ($isCashOrder ? 'Cash Paid' : 'Verified')
                                                        : ($record->payment_status === 'rejected_refunded'
                                                            ? 'Rejected & Refunded'
                                                            : ($isCashOrder ? 'Unpaid (Cash)' : 'Pending Review'));
                                                @endphp
                                                <span class="rounded-full px-2.5 py-0.5 font-semibold block m-auto w-full text-center {{ $record->payment_status === 'verified' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : ($record->payment_status === 'rejected_refunded' ? 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300') }}">
                                                    {{ $paymentBadgeLabel }}
                                                </span>
                                                @if ($record->payment_reference || $record->payment_proof_path)
                                                    <div class="flex flex-wrap items-center gap-1.5 whitespace-nowrap text-[11px] text-slate-500 dark:text-slate-400">
                                                        @if ($record->payment_reference)
                                                            <span class="font-mono w-32 text-center">Ref: {{ $record->payment_reference }}</span>
                                                        @endif
                                                        @if ($record->payment_reference && $record->payment_proof_path)
                                                            <span></span>
                                                        @endif
                                                        @if ($record->payment_proof_path)
                                                            <a href="{{ asset('storage/' . $record->payment_proof_path) }}" target="_blank" rel="noopener" class="font-semibold text-orange-600 hover:underline dark:text-orange-400 w-32 text-center">
                                                                View Slip
                                                            </a>
                                                        @endif
                                                    </div>
                                                @endif
                                                @if ($isCashOrder && $record->payment_status === 'verified' && $record->cashCollector)
                                                    <p class="max-w-[180px] truncate text-[11px] text-slate-500 dark:text-slate-400" title="By {{ $record->cashCollector->name }}">
                                                        By {{ $record->cashCollector->name }} ({{ ucfirst($record->cash_collection_point ?? 'counter') }})
                                                    </p>
                                                @elseif (! $isCashOrder && $record->paymentReviewer)
                                                    <p class="max-w-[180px] truncate text-[11px] text-black dark:text-white text-center" title="Reviewed by {{ $record->paymentReviewer->name }}">
                                                        By {{ $record->paymentReviewer->name }}
                                                    </p>
                                                @endif
                                                @if (! $isCashOrder && $record->status === 'pending' && $record->payment_status === 'pending')
                                                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                                        <form method="POST" action="{{ route('admin.orders.payment.review', $record->id) }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="action" value="accept">
                                                            <button type="submit" class="admin-btn-primary px-2.5 py-1 text-[11px] w-32">
                                                                Verify &amp; Accept
                                                            </button>
                                                        </form>
                                                        <form method="POST" action="{{ route('admin.orders.payment.review', $record->id) }}" onsubmit="return confirm('Reject this payment and mark for refund?')">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="action" value="reject_refund">
                                                            <button type="submit" class="admin-btn-danger px-2.5 py-1 text-[11px] w-32">
                                                                Reject
                                                            </button>
                                                        </form>
                                                    </div>
                                                @elseif ($isCashOrder && $record->payment_status === 'pending' && $record->status !== 'cancelled')
                                                    <form method="POST" action="{{ route('admin.orders.collect-cash', $record->id) }}" class="mt-1 flex items-center gap-1">
                                                        @csrf
                                                        @method('PATCH')
                                                        <select name="collection_point" aria-label="Cash collection point" class="rounded-lg border border-stone-200 bg-white px-1.5 py-1 text-[11px] text-stone-700 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200">
                                                            <option value="counter">Counter</option>
                                                            <option value="table">Table</option>
                                                        </select>
                                                        <button type="submit" class="admin-btn-primary px-2 py-1 text-[11px]">
                                                            Collect Cash
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @elseif ($resource === 'orders' && $key === 'table_id')
                                            @if ($record->table)
                                                <div class="space-y-0.5">
                                                    <p class="font-semibold text-slate-900 dark:text-white">Table {{ $record->table->name }}</p>
                                                    @if ($record->session)
                                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                            Session #{{ $record->session->id }} · Code {{ $record->session->join_code }}
                                                            @if ($record->session->status === 'closed')
                                                                (Closed)
                                                            @endif
                                                        </p>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-slate-500 dark:text-slate-400">—</span>
                                            @endif
                                        @elseif ($resource === 'tables' && $key === 'qr_code_path')
                                            @if ($record->qr_code_path)
                                                @php
                                                    $qrImgSrc = asset('storage/' . $record->qr_code_path) . '?v=' . ($record->updated_at?->timestamp ?? time());
                                                @endphp
                                                <div class="flex flex-wrap items-center gap-2.5">
                                                    <button
                                                        type="button"
                                                        data-qr-view
                                                        data-qr-table="Table {{ $record->name }}"
                                                        data-qr-capacity="Seats {{ $record->capacity }} {{ (int) $record->capacity === 1 ? 'guest' : 'guests' }}"
                                                        data-qr-src="{{ $qrImgSrc }}"
                                                        data-qr-download="{{ route('tables.qr', $record->public_token) }}"
                                                        data-qr-print="{{ route('admin.tables.qr.print', $record->id) }}"
                                                        data-qr-menu-url="{{ $record->menu_url }}"
                                                        title="View QR code"
                                                        aria-label="View QR code for Table {{ $record->name }}"
                                                        class="rounded-lg transition hover:scale-105 focus:outline-none focus:ring-2 focus:ring-orange-500"
                                                    >
                                                        <img src="{{ $qrImgSrc }}" alt="QR code for Table {{ $record->name }}" class="h-12 w-12 rounded-lg border border-slate-200 bg-white object-contain p-0.5 dark:border-slate-700">
                                                    </button>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <button
                                                            type="button"
                                                            data-qr-view
                                                            data-qr-table="Table {{ $record->name }}"
                                                            data-qr-capacity="Seats {{ $record->capacity }} {{ (int) $record->capacity === 1 ? 'guest' : 'guests' }}"
                                                            data-qr-src="{{ $qrImgSrc }}"
                                                            data-qr-download="{{ route('tables.qr', $record->public_token) }}"
                                                            data-qr-print="{{ route('admin.tables.qr.print', $record->id) }}"
                                                            data-qr-menu-url="{{ $record->menu_url }}"
                                                            class="admin-btn-primary"
                                                        >
                                                            View
                                                        </button>
                                                        <a href="{{ route('admin.tables.qr.print', $record->id) }}" class="admin-btn-neutral">
                                                            Print
                                                        </a>
                                                        <form method="POST" action="{{ route('admin.tables.qr.generate', $record->id) }}">
                                                            @csrf
                                                            <button type="submit" class="admin-btn-info">
                                                                Regenerate
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            @else
                                                <form method="POST" action="{{ route('admin.tables.qr.generate', $record->id) }}">
                                                    @csrf
                                                    <button type="submit" class="admin-btn-info">
                                                        Generate QR
                                                    </button>
                                                </form>
                                            @endif
                                        @elseif ($resource === 'menus' && $key === 'image_url')
                                            @if ($record->image_url)
                                                @php
                                                    $rawImageUrl = trim($record->image_url);
                                                    $imageUrl = str_starts_with($rawImageUrl, 'http://') ||
                                                        str_starts_with($rawImageUrl, 'https://') ||
                                                        str_starts_with($rawImageUrl, '//') ||
                                                        str_starts_with($rawImageUrl, 'data:')
                                                        ? $rawImageUrl
                                                        : (str_starts_with($rawImageUrl, '/')
                                                            ? asset(ltrim($rawImageUrl, '/'))
                                                            : asset(str_starts_with($rawImageUrl, 'storage/') ? $rawImageUrl : 'storage/' . ltrim($rawImageUrl, '/')));
                                                @endphp
                                                <img src="{{ $imageUrl }}" alt="{{ $record->name }}" class="h-12 w-12 rounded-xl border border-slate-200 object-cover dark:border-slate-700">
                                            @else
                                                <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl border border-slate-200/70 bg-slate-100/80 text-[10px] font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400">No img</span>
                                            @endif
                                        @elseif ($resource === 'tables' && $key === 'status')
                                            <div class="space-y-1.5">
                                                <form method="POST" action="{{ route('admin.tables.status', $record->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label for="table-status-{{ $record->id }}" class="sr-only">Table status</label>
                                                    <select
                                                        id="table-status-{{ $record->id }}"
                                                        name="status"
                                                        onchange="this.form.submit()"
                                                        class="rounded-lg border px-2.5 py-1.5 text-xs font-semibold outline-none transition {{ $record->status === 'available' ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/60 dark:text-emerald-300' : ($record->status === 'occupied' ? 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/60 dark:text-amber-300' : ($record->status === 'cleaning' ? 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900/50 dark:bg-sky-950/60 dark:text-sky-300' : 'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300')) }}"
                                                    >
                                                        <option value="available" @selected($record->status === 'available')>Available</option>
                                                        <option value="occupied" @selected($record->status === 'occupied')>Occupied</option>
                                                        <option value="reserved" @selected($record->status === 'reserved')>Reserved</option>
                                                        <option value="cleaning" @selected($record->status === 'cleaning')>Cleaning</option>
                                                    </select>
                                                </form>
                                                @if ($record->activeSession)
                                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                                        <span class="rounded bg-orange-50 px-1.5 py-0.5 font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                                                            Code {{ $record->activeSession->join_code }}
                                                        </span>
                                                        <form method="POST" action="{{ route('admin.tables.close-session', $record->id) }}" onsubmit="return confirm('Close active dining session for Table {{ $record->name }}?')">
                                                            @csrf
                                                            <button type="submit" class="rounded border border-stone-200 bg-white px-2 py-0.5 font-medium text-stone-700 hover:bg-stone-100 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-200">
                                                                Close Session
                                                            </button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </div>
                                        @elseif ($resource === 'tables' && $key === 'reservation')
                                            @php
                                                $upcomingRes = $record->reservations ?? collect();
                                                $upcomingBlocks = $record->blocks ?? collect();
                                                $nextRes = $upcomingRes->first();
                                            @endphp
                                            <div class="space-y-1.5 text-xs">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $record->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-stone-200 text-stone-600 dark:bg-stone-800 dark:text-stone-400' }}">
                                                        {{ $record->is_active ? 'Active' : 'Inactive' }}
                                                    </span>
                                                    <form method="POST" action="{{ route('admin.tables.reservable', $record->id) }}" class="inline-flex items-center gap-1">
                                                        @csrf
                                                        @method('PATCH')
                                                        @if ($errors->has('is_reservable') && $upcomingRes->whereIn('status', [\App\Models\Reservation::STATUS_CONFIRMED, \App\Models\Reservation::STATUS_SEATED])->isNotEmpty())
                                                            <input type="hidden" name="force_confirm" value="1">
                                                        @endif
                                                        <button
                                                            type="submit"
                                                            class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold transition {{ $record->is_reservable ? 'bg-orange-50 text-orange-700 hover:bg-orange-100 dark:bg-orange-500/15 dark:text-orange-300' : 'bg-stone-200 text-stone-600 hover:bg-stone-300 dark:bg-stone-800 dark:text-stone-400' }}"
                                                            title="Click to toggle reservable"
                                                        >
                                                            {{ $record->is_reservable ? 'Reservable' : 'Not Reservable' }}
                                                        </button>
                                                    </form>
                                                </div>

                                                @if ($upcomingRes->isNotEmpty())
                                                    <p class="text-[11px] font-medium text-stone-700 dark:text-stone-200">
                                                        {{ $upcomingRes->count() }} upcoming · Next: {{ $nextRes->booking_reference }} ({{ $nextRes->start_time->format('M j, g:i A') }})
                                                    </p>
                                                @else
                                                    <p class="text-[11px] text-stone-500 dark:text-stone-400">No upcoming bookings</p>
                                                @endif

                                                <div class="flex flex-wrap items-center gap-2">
                                                    @if ($upcomingBlocks->isNotEmpty())
                                                        <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">
                                                            {{ $upcomingBlocks->count() }} block(s)
                                                        </span>
                                                    @endif
                                                    <a href="{{ route('admin.tables.edit', $record->id) }}#table-blocks" class="text-[11px] font-semibold text-orange-600 hover:underline dark:text-orange-400">
                                                        Manage Blocks
                                                    </a>
                                                </div>
                                            </div>
                                        @elseif ($resource === 'orders' && $key === 'status')
                                            @php
                                                $orderStatusOptions = [
                                                    'pending' => 'Pending',
                                                    'in_progress' => 'In progress',
                                                    'out_for_delivery' => 'Out for delivery',
                                                    'completed' => 'Completed',
                                                    'cancelled' => 'Cancelled',
                                                ];
                                                $orderStatusClass = $record->status === 'completed'
                                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/60 dark:text-emerald-300'
                                                    : ($record->status === 'out_for_delivery'
                                                        ? 'border-purple-200 bg-purple-50 text-purple-700 dark:border-purple-900/50 dark:bg-purple-950/60 dark:text-purple-300'
                                                        : ($record->status === 'in_progress'
                                                            ? 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900/50 dark:bg-blue-950/60 dark:text-blue-300'
                                                            : ($record->status === 'cancelled'
                                                                ? 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/50 dark:bg-red-950/60 dark:text-red-300'
                                                                : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/60 dark:text-amber-300')));
                                            @endphp
                                            <div class="flex flex-wrap items-center gap-2">
                                                <form method="POST" action="{{ route('admin.orders.status', $record->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div class="relative" data-orange-select>
                                                        <input type="hidden" name="status" value="{{ $record->status }}" data-orange-select-input>
                                                        <button
                                                            type="button"
                                                            aria-label="Order status"
                                                            aria-haspopup="listbox"
                                                            aria-expanded="false"
                                                            data-orange-select-trigger
                                                            class="inline-flex items-center justify-between gap-2 rounded-xl border px-3 py-1.5 w-32 text-xs font-semibold outline-none transition hover:border-orange-300 focus:ring-2 focus:ring-orange-500/20 {{ $orderStatusClass }}"
                                                        >
                                                            <span>{{ $orderStatusOptions[$record->status] ?? ucfirst(str_replace('_', ' ', (string) $record->status)) }}</span>
                                                            <svg class="h-3.5 w-3.5 shrink-0 opacity-75 transition-transform duration-150" data-orange-select-chevron viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                            </svg>
                                                        </button>
                                                        <div
                                                            role="listbox"
                                                            data-orange-select-menu
                                                            class="absolute left-0 z-50 mt-1.5 hidden min-w-[160px] rounded-2xl border border-orange-200/80 bg-white/95 p-1.5 shadow-xl shadow-orange-500/10 backdrop-blur-xl dark:border-orange-500/25 dark:bg-stone-900/95"
                                                        >
                                                            @foreach ($orderStatusOptions as $optVal => $optLabel)
                                                                @php $isOptActive = $record->status === $optVal; @endphp
                                                                <button
                                                                    type="button"
                                                                    role="option"
                                                                    data-orange-select-option="{{ $optVal }}"
                                                                    aria-selected="{{ $isOptActive ? 'true' : 'false' }}"
                                                                    class="{{ ! $loop->first ? 'mt-0.5 ' : '' }}flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-medium transition {{ $isOptActive ? 'bg-orange-500 text-white' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700 dark:text-stone-100 dark:hover:bg-orange-500/15 dark:hover:text-orange-300' }}"
                                                                >
                                                                    <span>{{ $optLabel }}</span>
                                                                </button>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                </form>
                                                @if ($record->status === 'pending' && $record->payment_status === 'verified')
                                                    <form method="POST" action="{{ route('admin.orders.status', $record->id) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="in_progress">
                                                        <button type="submit" class="admin-btn-primary text-[11px] w-32 justify-center">
                                                            Accept
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @elseif ($key === 'stock_quantity')
                                            @if ($record->stock_quantity === null)
                                                <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">Unlimited</span>
                                            @elseif ((int) $record->stock_quantity <= 0)
                                                <span class="inline-flex rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700 dark:bg-red-950/60 dark:text-red-300">Out of stock</span>
                                            @elseif ((int) $record->stock_quantity <= 5)
                                                <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">{{ $record->stock_quantity }} left</span>
                                            @else
                                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">{{ $record->stock_quantity }}</span>
                                            @endif
                                        @elseif ($key === 'is_available')
                                            @if ($resource === 'menus')
                                                <button
                                                    type="button"
                                                    role="switch"
                                                    data-menu-availability-toggle
                                                    data-menu-id="{{ $record->id }}"
                                                    data-url="{{ route('admin.menus.toggle-availability', $record->id) }}"
                                                    data-available="{{ $record->is_available ? '1' : '0' }}"
                                                    title="Click to toggle availability"
                                                    aria-checked="{{ $record->is_available ? 'true' : 'false' }}"
                                                    class="inline-flex cursor-pointer items-center gap-2.5 rounded-full py-0.5 pr-1 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-orange-500/40"
                                                >
                                                    <span
                                                        data-availability-track
                                                        class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors duration-200 {{ $record->is_available ? 'bg-emerald-500' : 'bg-stone-300 dark:bg-stone-700' }}"
                                                    >
                                                        <span
                                                            data-availability-knob
                                                            class="inline-block h-4 w-4 rounded-full bg-white shadow-sm transition-transform duration-200 {{ $record->is_available ? 'translate-x-4' : 'translate-x-0.5' }}"
                                                        ></span>
                                                    </span>
                                                    <span
                                                        data-availability-label
                                                        class="{{ $record->is_available ? 'text-emerald-700 dark:text-emerald-300' : 'text-stone-500 dark:text-stone-400' }}"
                                                    >{{ $record->is_available ? 'Available' : 'Hidden' }}</span>
                                                </button>
                                            @else
                                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $record->is_available ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                                    {{ $record->is_available ? 'Available' : 'Hidden' }}
                                                </span>
                                            @endif
                                        @elseif ($key === 'price' || $key === 'subtotal')
                                            <div class="whitespace-nowrap">
                                                <span class="font-semibold text-slate-900 dark:text-white">{{ number_format((float) $record->{$key}, 0) }} MMK</span>
                                                @if ($key === 'subtotal' && (float) ($record->tax_amount ?? 0) > 0)
                                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">incl. {{ number_format((float) $record->tax_amount, 0) }} tax</p>
                                                @endif
                                            </div>
                                        @else
                                            {{ $record->{$key} ?? '—' }}
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-5 py-3.5 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route("admin.{$resource}.edit", $record->id) }}" title="Edit {{ strtolower($title) }}" aria-label="Edit {{ strtolower($title) }} {{ $record->id }}" class="admin-btn-neutral">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16 4 4 4M4 20l4-.8L19 8a2.1 2.1 0 00-3-3L5 16l-1 4z" />
                                            </svg>
                                            <span>{{ $resource === 'orders' ? 'Inspect' : 'Edit' }}</span>
                                        </a>
                                        <form method="POST" action="{{ route("admin.{$resource}.destroy", $record->id) }}"
                                            onsubmit="return confirm('Delete this record?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Delete {{ strtolower($title) }}" aria-label="Delete {{ strtolower($title) }} {{ $record->id }}" class="admin-btn-danger">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 14h10l1-14M9 7V4h6v3" />
                                                </svg>
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($resource === 'menus')
            <div id="admin-menus-grid-view" class="hidden grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($records as $record)
                    @php
                        $rawImg = trim((string) ($record->image_url ?? ''));
                        $gridImageUrl = null;
                        if ($rawImg !== '') {
                            $gridImageUrl = str_starts_with($rawImg, 'http://')
                                || str_starts_with($rawImg, 'https://')
                                || str_starts_with($rawImg, '//')
                                || str_starts_with($rawImg, 'data:')
                                ? $rawImg
                                : (str_starts_with($rawImg, '/')
                                    ? asset(ltrim($rawImg, '/'))
                                    : asset(str_starts_with($rawImg, 'storage/') ? $rawImg : 'storage/' . ltrim($rawImg, '/')));
                        }
                    @endphp
                    <article class="admin-glass-card flex flex-col overflow-hidden">
                        <div class="relative aspect-[16/10] w-full overflow-hidden bg-stone-100 dark:bg-stone-800/80">
                            @if ($gridImageUrl)
                                <img src="{{ $gridImageUrl }}" alt="{{ $record->name }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-xs font-medium text-stone-400 dark:text-stone-500">
                                    No image
                                </div>
                            @endif

                            @if (filled($record->category))
                                <span class="absolute left-11 top-3 rounded-full bg-stone-900/75 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur">
                                    {{ $record->category }}
                                </span>
                            @endif

                            <label class="absolute left-3 top-3 inline-flex h-6 w-6 cursor-pointer items-center justify-center rounded-lg bg-white/90 shadow-sm backdrop-blur dark:bg-stone-900/90" title="Select {{ $record->name }}">
                                <input
                                    type="checkbox"
                                    data-batch-checkbox
                                    value="{{ $record->id }}"
                                    aria-label="Select {{ $record->name }}"
                                    class="h-4 w-4 cursor-pointer rounded border-stone-300 text-orange-500 accent-orange-500 focus:ring-orange-500 dark:border-stone-600 dark:bg-stone-800"
                                >
                            </label>

                            <span class="absolute right-3 top-3 rounded-full px-2.5 py-0.5 text-[11px] font-semibold backdrop-blur {{ $record->stock_quantity === null ? 'bg-slate-900/75 text-slate-100' : ((int) $record->stock_quantity <= 0 ? 'bg-red-600/90 text-white' : ((int) $record->stock_quantity <= 5 ? 'bg-amber-500/90 text-white' : 'bg-emerald-600/90 text-white')) }}">
                                @if ($record->stock_quantity === null)
                                    Unlimited
                                @elseif ((int) $record->stock_quantity <= 0)
                                    Out of stock
                                @else
                                    {{ $record->stock_quantity }} in stock
                                @endif
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col justify-between gap-3 p-4">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="line-clamp-1 text-sm font-bold text-slate-900 dark:text-white">{{ $record->name }}</h3>
                                    <span class="shrink-0 text-sm font-extrabold text-orange-600 dark:text-orange-400">
                                        {{ number_format((float) $record->price, 0) }} MMK
                                    </span>
                                </div>
                                @if (filled($record->description))
                                    <p class="mt-1 line-clamp-2 text-xs text-slate-500 dark:text-slate-400">{{ $record->description }}</p>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-2 border-t border-stone-200/70 pt-3 dark:border-stone-800">
                                <button
                                    type="button"
                                    role="switch"
                                    data-menu-availability-toggle
                                    data-menu-id="{{ $record->id }}"
                                    data-url="{{ route('admin.menus.toggle-availability', $record->id) }}"
                                    data-available="{{ $record->is_available ? '1' : '0' }}"
                                    title="Click to toggle availability"
                                    aria-checked="{{ $record->is_available ? 'true' : 'false' }}"
                                    class="inline-flex cursor-pointer items-center gap-2 rounded-full py-0.5 pr-1 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-orange-500/40"
                                >
                                    <span
                                        data-availability-track
                                        class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors duration-200 {{ $record->is_available ? 'bg-emerald-500' : 'bg-stone-300 dark:bg-stone-700' }}"
                                    >
                                        <span
                                            data-availability-knob
                                            class="inline-block h-4 w-4 rounded-full bg-white shadow-sm transition-transform duration-200 {{ $record->is_available ? 'translate-x-4' : 'translate-x-0.5' }}"
                                        ></span>
                                    </span>
                                    <span
                                        data-availability-label
                                        class="{{ $record->is_available ? 'text-emerald-700 dark:text-emerald-300' : 'text-stone-500 dark:text-stone-400' }}"
                                    >{{ $record->is_available ? 'Available' : 'Hidden' }}</span>
                                </button>

                                <div class="flex items-center gap-1.5">
                                    <a href="{{ route('admin.menus.edit', $record->id) }}" class="admin-btn-neutral px-2.5 py-1.5 text-xs">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('admin.menus.destroy', $record->id) }}" onsubmit="return confirm('Delete this menu item?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="admin-btn-danger px-2.5 py-1.5 text-xs">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <div class="mt-4">{{ $records->links() }}</div>
    @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dropdowns = Array.from(document.querySelectorAll('[data-orange-select]'));
            if (!dropdowns.length) return;

            const closeAll = (except = null) => {
                dropdowns.forEach((dd) => {
                    if (dd === except) return;
                    const menu = dd._orangeMenu || dd.querySelector('[data-orange-select-menu]');
                    if (menu) {
                        menu.classList.add('hidden');
                        if (menu.parentElement !== dd) dd.appendChild(menu);
                    }
                    dd.querySelector('[data-orange-select-trigger]')?.setAttribute('aria-expanded', 'false');
                    dd.querySelector('[data-orange-select-chevron]')?.classList.remove('rotate-180');
                });
            };

            dropdowns.forEach((dd) => {
                const trigger = dd.querySelector('[data-orange-select-trigger]');
                const menu = dd.querySelector('[data-orange-select-menu]');
                dd._orangeMenu = menu;
                const input = dd.querySelector('[data-orange-select-input]');
                const chevron = dd.querySelector('[data-orange-select-chevron]');
                const form = dd.closest('form');

                trigger?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isOpen = !menu.classList.contains('hidden');
                    closeAll(dd);
                    if (isOpen) {
                        menu.classList.add('hidden');
                        if (menu.parentElement !== dd) dd.appendChild(menu);
                        trigger.setAttribute('aria-expanded', 'false');
                        chevron?.classList.remove('rotate-180');
                        return;
                    }

                    document.body.appendChild(menu);
                    menu.style.position = 'fixed';
                    menu.style.zIndex = '9999';
                    menu.classList.remove('hidden');

                    const rect = trigger.getBoundingClientRect();
                    menu.style.left = `${rect.left}px`;
                    menu.style.right = 'auto';
                    menu.style.minWidth = `${Math.max(rect.width, 150)}px`;
                    const menuHeight = menu.offsetHeight || 180;
                    const openAbove = rect.bottom + 6 + menuHeight > window.innerHeight && rect.top > menuHeight;
                    menu.style.top = openAbove ? `${rect.top - menuHeight - 6}px` : `${rect.bottom + 6}px`;

                    trigger.setAttribute('aria-expanded', 'true');
                    chevron?.classList.add('rotate-180');
                });

                menu?.querySelectorAll('[data-orange-select-option]').forEach((optBtn) => {
                    optBtn.addEventListener('click', () => {
                        if (input) input.value = optBtn.dataset.orangeSelectOption ?? '';
                        form?.submit();
                    });
                });
            });

            document.addEventListener('click', () => closeAll());
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAll();
            });
        });
    </script>

    @if ($resource === 'orders')
        <script>
            (() => {
                const liveOrders = document.getElementById('admin-orders-live');
                if (!liveOrders) return;

                let refreshTimer = null;
                let inFlight = false;

                const isEditing = () => {
                    const el = document.activeElement;
                    return el && ['INPUT', 'SELECT', 'TEXTAREA'].includes(el.tagName);
                };

                async function refreshOrders() {
                    if (inFlight || document.hidden || isEditing()) return;
                    inFlight = true;

                    try {
                        const response = await fetch(window.location.href, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                            cache: 'no-store',
                        });
                        if (!response.ok) return;

                        const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                        const fresh = doc.getElementById('admin-orders-live');
                        if (fresh) {
                            liveOrders.replaceChildren(...fresh.childNodes);
                        }
                    } catch (error) {
                        // A failed refresh is non-fatal; the next event or poll retries.
                    } finally {
                        inFlight = false;
                    }
                }

                document.addEventListener('admin:orders:changed', () => {
                    window.clearTimeout(refreshTimer);
                    refreshTimer = window.setTimeout(refreshOrders, 400);
                });

                // Safety net if the WebSocket is unavailable; pauses while you type or use a control.
                window.setInterval(refreshOrders, 20000);
            })();
        </script>
    @endif

    @if ($resource === 'tables')
        <div
            id="admin-qr-modal"
            class="fixed inset-0 z-50 hidden items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="admin-qr-modal-title"
        >
            <div class="fixed inset-0 bg-stone-950/60 backdrop-blur-sm" data-qr-modal-close></div>

            <div class="relative z-10 w-full max-w-sm rounded-3xl border border-stone-200 bg-white p-6 text-center shadow-2xl dark:border-stone-800 dark:bg-stone-900">
                <button
                    type="button"
                    data-qr-modal-close
                    aria-label="Close QR preview"
                    class="absolute right-4 top-4 rounded-lg p-1.5 text-stone-400 transition hover:bg-stone-100 hover:text-stone-700 dark:hover:bg-stone-800 dark:hover:text-stone-200"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <span class="inline-flex items-center rounded-full bg-orange-50 px-3 py-1 text-xs font-semibold text-orange-700 dark:bg-orange-500/15 dark:text-orange-300">
                    Table QR Code
                </span>
                <h3 id="admin-qr-modal-title" class="mt-2 text-xl font-bold text-stone-900 dark:text-white" data-qr-modal-table></h3>
                <p class="text-xs text-stone-500 dark:text-stone-400" data-qr-modal-capacity></p>

                <div class="mt-4 flex justify-center rounded-2xl border border-stone-200 bg-stone-50 p-3 dark:border-stone-800 dark:bg-stone-950/60">
                    <img src="" alt="Table QR Code" class="max-h-72 w-auto rounded-xl object-contain" data-qr-modal-img>
                </div>

                <p class="mt-3 break-all text-[11px] text-stone-400 dark:text-stone-500" data-qr-modal-url></p>

                <div class="mt-5 flex items-center justify-center gap-2">
                    <a href="#" class="admin-btn-neutral flex-1 justify-center py-2" data-qr-modal-download>
                        Download PNG
                    </a>
                    <a href="#" class="admin-btn-primary flex-1 justify-center py-2" data-qr-modal-print>
                        Print
                    </a>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById('admin-qr-modal');
                if (!modal) return;

                const titleEl = modal.querySelector('[data-qr-modal-table]');
                const capEl = modal.querySelector('[data-qr-modal-capacity]');
                const imgEl = modal.querySelector('[data-qr-modal-img]');
                const urlEl = modal.querySelector('[data-qr-modal-url]');
                const downloadEl = modal.querySelector('[data-qr-modal-download]');
                const printEl = modal.querySelector('[data-qr-modal-print]');

                const closeModal = () => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                };

                document.querySelectorAll('[data-qr-view]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        titleEl.textContent = btn.dataset.qrTable || '';
                        capEl.textContent = btn.dataset.qrCapacity || '';
                        imgEl.src = btn.dataset.qrSrc || '';
                        imgEl.alt = btn.dataset.qrTable ? `${btn.dataset.qrTable} QR Code` : 'Table QR Code';
                        urlEl.textContent = btn.dataset.qrMenuUrl || '';
                        downloadEl.href = btn.dataset.qrDownload || '#';
                        printEl.href = btn.dataset.qrPrint || '#';
                        modal.classList.remove('hidden');
                        modal.classList.add('flex');
                    });
                });

                modal.querySelectorAll('[data-qr-modal-close]').forEach((el) => {
                    el.addEventListener('click', closeModal);
                });

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                        closeModal();
                    }
                });
            });
        </script>
    @endif

    @if ($resource === 'menus')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const VIEW_STORAGE_KEY = 'admin_menus_view_mode';
                const tableView = document.getElementById('admin-menus-table-view');
                const gridView = document.getElementById('admin-menus-grid-view');
                const viewButtons = Array.from(document.querySelectorAll('[data-menu-view-btn]'));
                const ACTIVE_VIEW_CLS = 'inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition bg-orange-500 text-white shadow-sm';
                const INACTIVE_VIEW_CLS = 'inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition text-stone-600 hover:text-orange-600 dark:text-stone-300 dark:hover:text-orange-300';

                const applyMenuView = (mode) => {
                    const isGrid = mode === 'grid';
                    tableView?.classList.toggle('hidden', isGrid);
                    gridView?.classList.toggle('hidden', !isGrid);
                    viewButtons.forEach((btn) => {
                        const active = btn.dataset.menuViewBtn === (isGrid ? 'grid' : 'table');
                        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                        btn.className = active ? ACTIVE_VIEW_CLS : INACTIVE_VIEW_CLS;
                    });
                };

                try {
                    const savedMode = localStorage.getItem(VIEW_STORAGE_KEY);
                    if (savedMode === 'grid' || savedMode === 'table') {
                        applyMenuView(savedMode);
                    }
                } catch {}

                viewButtons.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const mode = btn.dataset.menuViewBtn === 'grid' ? 'grid' : 'table';
                        applyMenuView(mode);
                        try { localStorage.setItem(VIEW_STORAGE_KEY, mode); } catch {}
                    });
                });

                const syncAvailabilityButton = (targetBtn, isAvailable) => {
                    targetBtn.dataset.available = isAvailable ? '1' : '0';
                    targetBtn.setAttribute('aria-checked', isAvailable ? 'true' : 'false');

                    const track = targetBtn.querySelector('[data-availability-track]');
                    const knob = targetBtn.querySelector('[data-availability-knob]');
                    const label = targetBtn.querySelector('[data-availability-label]');

                    if (track) {
                        track.className = `relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors duration-200 ${isAvailable ? 'bg-emerald-500' : 'bg-stone-300 dark:bg-stone-700'}`;
                    }
                    if (knob) {
                        knob.className = `inline-block h-4 w-4 rounded-full bg-white shadow-sm transition-transform duration-200 ${isAvailable ? 'translate-x-4' : 'translate-x-0.5'}`;
                    }
                    if (label) {
                        label.textContent = isAvailable ? 'Available' : 'Hidden';
                        label.className = isAvailable ? 'text-emerald-700 dark:text-emerald-300' : 'text-stone-500 dark:text-stone-400';
                    }
                };

                document.querySelectorAll('[data-menu-availability-toggle]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        if (btn.disabled) return;
                        const url = btn.dataset.url;
                        const menuId = btn.dataset.menuId;
                        if (!url) return;

                        btn.disabled = true;
                        btn.classList.add('opacity-60');

                        try {
                            const res = await fetch(url, {
                                method: 'PATCH',
                                headers: {
                                    'X-CSRF-TOKEN': csrf,
                                    'Accept': 'application/json',
                                },
                            });
                            if (!res.ok) throw new Error('Toggle failed');
                            const data = await res.json();
                            const isAvailable = Boolean(data.is_available);

                            if (menuId) {
                                document.querySelectorAll(`[data-menu-availability-toggle][data-menu-id="${menuId}"]`).forEach((peer) => {
                                    syncAvailabilityButton(peer, isAvailable);
                                });
                            } else {
                                syncAvailabilityButton(btn, isAvailable);
                            }
                        } catch {
                            btn.classList.remove('opacity-60');
                        } finally {
                            btn.disabled = false;
                            btn.classList.remove('opacity-60');
                        }
                    });
                });
            });
        </script>
    @endif

    @if ($resource === 'orders')
        <script>
            window.rmSubscribeAdminReload?.([
                { type: 'private', channel: 'admin.orders', events: ['.order.updated', '.order.created'] },
            ]);
        </script>
    @elseif ($resource === 'tables')
        <script>
            window.rmSubscribeAdminReload?.([
                { type: 'public', channel: 'reservations.availability', events: ['.availability.changed'] },
                { type: 'private', channel: 'admin.reservations', events: ['.reservation.updated'] },
            ]);
        </script>
    @endif
@endsection
