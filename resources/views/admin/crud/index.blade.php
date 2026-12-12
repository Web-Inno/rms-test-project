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

        @if ($resource !== 'orders')
            <a href="{{ route("admin.{$resource}.create") }}" class="admin-btn-primary h-auto px-4 py-2.5 text-sm">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Create {{ strtolower($title) }}
            </a>
        @endif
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
        <div class="admin-glass-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="admin-table-head">
                        <tr>
                            @foreach ($columns as $label)
                                <th scope="col" class="px-5 py-3.5">{{ $label }}</th>
                            @endforeach
                            <th scope="col" class="px-5 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="admin-table-body">
                        @foreach ($records as $record)
                            <tr class="admin-table-row">
                                @foreach ($columns as $key => $label)
                                    <td class="px-5 py-3.5 text-slate-700 dark:text-slate-200">
                                        @if ($resource === 'orders' && $key === 'order_number')
                                            <div class="space-y-0.5">
                                                <p class="font-bold tracking-wide text-slate-900 dark:text-white">{{ $record->order_number }}</p>
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $record->created_at?->format('M j, H:i') }}</p>
                                            </div>
                                        @elseif ($resource === 'orders' && $key === 'items_summary')
                                            @php
                                                $orderItems = $record->items ?? collect();
                                                $shownItems = $orderItems->take(2);
                                                $extraCount = max(0, $orderItems->count() - 2);
                                            @endphp
                                            <div class="space-y-0.5 text-xs">
                                                @forelse ($shownItems as $orderItem)
                                                    <div>
                                                        <p class="text-slate-700 dark:text-slate-200">
                                                            <span class="font-semibold">{{ $orderItem->quantity }}&times;</span>
                                                            {{ $orderItem->menu?->name ?? 'Menu item' }}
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
                                                        Order note: {{ \Illuminate\Support\Str::limit($record->notes, 60) }}
                                                    </p>
                                                @endif
                                                @if ($extraCount > 0)
                                                    <p class="text-[11px] font-medium text-orange-600 dark:text-orange-400">+{{ $extraCount }} more</p>
                                                @endif
                                            </div>
                                        @elseif ($resource === 'orders' && $key === 'order_type')
                                            <div class="space-y-0.5 text-xs">
                                                @if ($record->order_type === 'delivery')
                                                    <span class="inline-flex rounded-full bg-purple-50 px-2 py-0.5 font-semibold text-purple-700 dark:bg-purple-950/60 dark:text-purple-300">Delivery</span>
                                                    <p class="font-medium text-slate-800 dark:text-slate-100">{{ $record->customer_name ?? 'Guest' }} @if($record->customer_phone)· {{ $record->customer_phone }}@endif</p>
                                                    @if ($record->delivery_area_name)
                                                        <p class="text-[11px] font-semibold text-orange-700 dark:text-orange-300">{{ $record->delivery_area_name }}</p>
                                                    @endif
                                                    @if ($record->delivery_address)
                                                        <p class="max-w-[200px] truncate text-slate-500 dark:text-slate-400" title="{{ $record->delivery_address }}">{{ $record->delivery_address }}</p>
                                                    @endif
                                                @elseif ($record->order_type === 'pickup')
                                                    <span class="inline-flex rounded-full bg-sky-50 px-2 py-0.5 font-semibold text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">Pickup</span>
                                                    @if ($record->customer_name || $record->customer_phone)
                                                        <p class="font-medium text-slate-800 dark:text-slate-100">{{ $record->customer_name ?? 'Walk-in' }} @if($record->customer_phone)· {{ $record->customer_phone }}@endif</p>
                                                    @endif
                                                @else
                                                    <span class="inline-flex rounded-full bg-orange-50 px-2 py-0.5 font-semibold text-orange-700 dark:bg-orange-950/60 dark:text-orange-300">Dine-in</span>
                                                    <p class="font-medium text-slate-800 dark:text-slate-100">{{ $record->table?->name ? 'Table ' . $record->table->name : 'Walk-in' }}</p>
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
                                                <span class="inline-flex rounded-full px-2.5 py-0.5 font-semibold {{ $record->payment_status === 'verified' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : ($record->payment_status === 'rejected_refunded' ? 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300') }}">
                                                    {{ $paymentBadgeLabel }}
                                                </span>
                                                @if ($isCashOrder && $record->payment_status === 'verified' && $record->cashCollector)
                                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                        By {{ $record->cashCollector->name }} ({{ ucfirst($record->cash_collection_point ?? 'counter') }})
                                                    </p>
                                                @elseif (! $isCashOrder && $record->paymentReviewer)
                                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                        Reviewed by {{ $record->paymentReviewer->name }}
                                                    </p>
                                                @endif
                                                @if ($record->payment_reference)
                                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Ref: {{ $record->payment_reference }}</p>
                                                @endif
                                                @if ($record->payment_proof_path)
                                                    <a href="{{ asset('storage/' . $record->payment_proof_path) }}" target="_blank" rel="noopener" class="inline-block font-semibold text-orange-600 hover:underline dark:text-orange-400">
                                                        View Slip
                                                    </a>
                                                @endif
                                                @if ($isCashOrder && $record->payment_status === 'pending' && $record->status !== 'cancelled')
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
                                            <div class="flex flex-wrap items-center gap-2">
                                                <form method="POST" action="{{ route('admin.orders.status', $record->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <label for="order-status-{{ $record->id }}" class="sr-only">Order status</label>
                                                    <select
                                                        id="order-status-{{ $record->id }}"
                                                        name="status"
                                                        onchange="this.form.submit()"
                                                        class="rounded-lg border px-2.5 py-1.5 text-xs font-semibold outline-none transition {{ $record->status === 'completed' ? 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/60 dark:text-emerald-300' : ($record->status === 'out_for_delivery' ? 'border-purple-200 bg-purple-50 text-purple-700 dark:border-purple-900/50 dark:bg-purple-950/60 dark:text-purple-300' : ($record->status === 'in_progress' ? 'border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-900/50 dark:bg-blue-950/60 dark:text-blue-300' : ($record->status === 'cancelled' ? 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/50 dark:bg-red-950/60 dark:text-red-300' : 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-900/50 dark:bg-amber-950/60 dark:text-amber-300'))) }}"
                                                    >
                                                        <option value="pending" @selected($record->status === 'pending')>Pending</option>
                                                        <option value="in_progress" @selected($record->status === 'in_progress')>In progress</option>
                                                        <option value="out_for_delivery" @selected($record->status === 'out_for_delivery')>Out for delivery</option>
                                                        <option value="completed" @selected($record->status === 'completed')>Completed</option>
                                                        <option value="cancelled" @selected($record->status === 'cancelled')>Cancelled</option>
                                                    </select>
                                                </form>
                                                @if ($record->status === 'pending' && ($record->payment_method ?? 'mmqr') !== 'cash' && $record->payment_status === 'pending')
                                                    <form method="POST" action="{{ route('admin.orders.payment.review', $record->id) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="action" value="accept">
                                                        <button type="submit" class="admin-btn-primary">
                                                            Verify &amp; Accept
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.orders.payment.review', $record->id) }}" onsubmit="return confirm('Reject this payment and mark for refund?')">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="action" value="reject_refund">
                                                        <button type="submit" class="admin-btn-danger">
                                                            Reject &amp; Refund
                                                        </button>
                                                    </form>
                                                @elseif ($record->status === 'pending' && $record->payment_status === 'verified')
                                                    <form method="POST" action="{{ route('admin.orders.status', $record->id) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="in_progress">
                                                        <button type="submit" class="admin-btn-primary">
                                                            Accept
                                                        </button>
                                                    </form>
                                                @elseif ($record->status === 'pending' && ($record->payment_method ?? 'mmqr') === 'cash')
                                                    <span class="text-[11px] font-medium text-amber-600 dark:text-amber-400">Collect cash to accept</span>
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
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $record->is_available ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                                {{ $record->is_available ? 'Available' : 'Hidden' }}
                                            </span>
                                        @elseif ($key === 'price' || $key === 'subtotal')
                                            <span class="font-semibold text-slate-900 dark:text-white">{{ number_format((float) $record->{$key}, 0) }} MMK</span>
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
                    dd.querySelector('[data-orange-select-menu]')?.classList.add('hidden');
                    dd.querySelector('[data-orange-select-trigger]')?.setAttribute('aria-expanded', 'false');
                    dd.querySelector('[data-orange-select-chevron]')?.classList.remove('rotate-180');
                });
            };

            dropdowns.forEach((dd) => {
                const trigger = dd.querySelector('[data-orange-select-trigger]');
                const menu = dd.querySelector('[data-orange-select-menu]');
                const input = dd.querySelector('[data-orange-select-input]');
                const chevron = dd.querySelector('[data-orange-select-chevron]');
                const form = dd.closest('form');

                trigger?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isOpen = !menu.classList.contains('hidden');
                    closeAll(dd);
                    menu.classList.toggle('hidden', isOpen);
                    trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                    chevron?.classList.toggle('rotate-180', !isOpen);
                });

                dd.querySelectorAll('[data-orange-select-option]').forEach((optBtn) => {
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
@endsection
