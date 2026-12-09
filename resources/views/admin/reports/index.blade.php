@extends('admin.layouts.app')

@section('title', 'Financial Reports | Admin Panel')
@section('page-title', 'Financial Reports')
@section('page-subtitle', 'Daily, weekly, monthly, and yearly sales reports')

@section('content')
    <div class="admin-glass-card mb-6 flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between">
        {{-- Period Tabs --}}
        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Report period">
            @foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $key => $label)
                <a
                    href="{{ route('admin.reports', ['period' => $key, 'date' => $date]) }}"
                    role="tab"
                    aria-selected="{{ $period === $key ? 'true' : 'false' }}"
                    class="rounded-xl px-3.5 py-2 text-sm font-semibold transition {{ $period === $key ? 'bg-orange-500 text-white shadow-sm' : 'border border-stone-200/70 bg-white/60 text-stone-700 hover:bg-white dark:border-stone-700 dark:bg-stone-800/60 dark:text-stone-200 dark:hover:bg-stone-800' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- Date Picker & Export --}}
        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" action="{{ route('admin.reports') }}" class="flex items-center gap-2">
                <input type="hidden" name="period" value="{{ $period }}">
                <label for="report-date" class="sr-only">Reference date</label>
                <input
                    id="report-date"
                    type="date"
                    name="date"
                    value="{{ $date }}"
                    class="rounded-xl border border-stone-200/80 bg-white/75 px-3 py-2 text-sm text-stone-800 outline-none focus:border-orange-500 dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-100"
                >
                <button
                    type="submit"
                    class="rounded-xl border border-slate-200/80 bg-white/75 px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-white dark:border-slate-700 dark:bg-slate-800/75 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Apply
                </button>
            </form>

            <a
                href="{{ route('admin.reports.export', ['period' => $period, 'date' => $date]) }}"
                class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-8m0 8l-3-3m3 3l3-3M4 20h16" />
                </svg>
                Export Excel (.xlsx)
            </a>
        </div>
    </div>

    <p class="mb-4 text-sm font-medium text-slate-600 dark:text-slate-400">
        Showing <span class="font-semibold text-slate-900 dark:text-white">{{ ucfirst($period) }}</span> report for <span class="font-semibold text-slate-900 dark:text-white">{{ $rangeLabel }}</span>
    </p>

    {{-- Summary KPIs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Revenue</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">${{ number_format($summary['total_revenue'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Excludes cancelled orders</p>
        </div>

        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Active Orders</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $summary['total_orders'] }}</p>
            <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">{{ $summary['completed_orders'] }} completed</p>
        </div>

        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Average Order Value</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">${{ number_format($summary['average_order_value'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Per active order</p>
        </div>

        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Cancelled Orders</p>
            <p class="mt-2 text-2xl font-bold text-red-600 dark:text-red-400">{{ $summary['cancelled_orders'] }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Excluded from revenue</p>
        </div>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Period Breakdown --}}
        <section class="admin-glass-card overflow-hidden">
            <div class="border-b border-slate-200/70 px-5 py-4 dark:border-slate-700/60">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Period Breakdown</h2>
            </div>
            @if (empty($breakdown))
                <p class="p-6 text-sm text-slate-500 dark:text-slate-400">No active orders found for this period.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="admin-table-head">
                            <tr>
                                <th class="px-5 py-3.5">Period</th>
                                <th class="px-5 py-3.5">Orders</th>
                                <th class="px-5 py-3.5 text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="admin-table-body">
                            @foreach ($breakdown as $row)
                                <tr class="admin-table-row">
                                    <td class="px-5 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $row['label'] }}</td>
                                    <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $row['orders_count'] }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-slate-900 dark:text-white">${{ number_format($row['revenue'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Top Selling Items --}}
        <section class="admin-glass-card overflow-hidden">
            <div class="border-b border-slate-200/70 px-5 py-4 dark:border-slate-700/60">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Top Selling Items</h2>
            </div>
            @if (empty($topItems))
                <p class="p-6 text-sm text-slate-500 dark:text-slate-400">No sold items found for this period.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="admin-table-head">
                            <tr>
                                <th class="px-5 py-3.5">Dish</th>
                                <th class="px-5 py-3.5">Qty Sold</th>
                                <th class="px-5 py-3.5 text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="admin-table-body">
                            @foreach ($topItems as $item)
                                <tr class="admin-table-row">
                                    <td class="px-5 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $item['name'] }}</td>
                                    <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $item['quantity'] }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-slate-900 dark:text-white">${{ number_format($item['revenue'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    {{-- Order Details --}}
    <section class="admin-glass-card mt-6 overflow-hidden">
        <div class="border-b border-slate-200/70 px-5 py-4 dark:border-slate-700/60">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Orders in Period ({{ $orders->count() }})</h2>
        </div>
        @if ($orders->isEmpty())
            <p class="p-6 text-sm text-slate-500 dark:text-slate-400">No orders recorded in this range.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="admin-table-head">
                        <tr>
                            <th class="px-5 py-3.5">Order #</th>
                            <th class="px-5 py-3.5">Table</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Subtotal</th>
                            <th class="px-5 py-3.5 text-right">Created</th>
                        </tr>
                    </thead>
                    <tbody class="admin-table-body">
                        @foreach ($orders as $order)
                            <tr class="admin-table-row">
                                <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $order->order_number }}</td>
                                <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $order->table?->name ? 'Table ' . $order->table->name : 'Walk-in / Notice board' }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : ($order->status === 'in_progress' ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300' : ($order->status === 'cancelled' ? 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300')) }}">
                                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-900 dark:text-white">${{ number_format((float) $order->subtotal, 2) }}</td>
                                <td class="px-5 py-3 text-right text-slate-500 dark:text-slate-400">{{ $order->created_at?->format('Y-m-d H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
