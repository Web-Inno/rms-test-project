@extends('admin.layouts.app')

@section('title', 'Financial Reports | Admin Panel')
@section('page-title', 'Financial Reports')
@section('page-subtitle', 'Daily, weekly, monthly, and yearly sales analysis')

@section('content')
    <div class="admin-glass-card mb-6 flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between">
        {{-- Period Tabs --}}
        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Report period">
            @foreach (['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $key => $label)
                <a
                    href="{{ route('admin.reports', ['period' => $key, 'date' => $date]) }}"
                    role="tab"
                    aria-selected="{{ $period === $key ? 'true' : 'false' }}"
                    class="rounded-xl px-3.5 py-2 text-sm font-semibold transition {{ $period === $key ? 'bg-orange-500 text-white shadow-sm shadow-orange-500/25' : 'border border-stone-200/70 bg-white/60 text-stone-700 hover:bg-white dark:border-stone-700 dark:bg-stone-800/60 dark:text-stone-200 dark:hover:bg-stone-800' }}"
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
                    class="rounded-xl border border-stone-200/80 bg-white/75 px-3.5 py-2 text-sm font-medium text-stone-700 transition hover:bg-white dark:border-stone-700 dark:bg-stone-800/75 dark:text-stone-200 dark:hover:bg-stone-800"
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

    <p class="mb-4 text-sm font-medium text-stone-600 dark:text-stone-400">
        Showing <span class="font-semibold text-stone-900 dark:text-white">{{ ucfirst($period) }}</span> report for <span class="font-semibold text-stone-900 dark:text-white">{{ $rangeLabel }}</span>
    </p>

    {{-- Summary KPIs --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Net Revenue</p>
            <p class="mt-2 text-2xl font-bold text-stone-900 dark:text-white">{{ number_format($summary['total_revenue'], 0) }} MMK</p>
            <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">Excludes tax &amp; cancelled orders</p>
        </div>

        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Tax Collected</p>
            <p class="mt-2 text-2xl font-bold text-stone-900 dark:text-white">{{ number_format($summary['tax_collected'] ?? 0, 0) }} MMK</p>
            <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">Separated from sales revenue</p>
        </div>

        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Active Orders</p>
            <p class="mt-2 text-2xl font-bold text-stone-900 dark:text-white">{{ $summary['total_orders'] }}</p>
            <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">{{ $summary['completed_orders'] }} completed</p>
        </div>

        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Average Order Value</p>
            <p class="mt-2 text-2xl font-bold text-stone-900 dark:text-white">{{ number_format($summary['average_order_value'], 0) }} MMK</p>
            <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">Per active order</p>
        </div>

        <div class="admin-glass-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Cancelled Orders</p>
            <p class="mt-2 text-2xl font-bold text-red-600 dark:text-red-400">{{ $summary['cancelled_orders'] }}</p>
            <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">Excluded from revenue</p>
        </div>
    </div>

    {{-- Sales, Tax & Payment Breakdown --}}
    <section class="admin-glass-card mt-6 p-5">
        <h2 class="text-base font-bold text-stone-900 dark:text-white">Sales, Delivery, Tax &amp; Payment Breakdown</h2>
        <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-8">
            <div class="admin-glass-subcard p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Food (Gross)</p>
                <p class="mt-1 text-base font-bold text-stone-900 dark:text-white">{{ number_format($summary['gross_food_sales'] ?? 0, 0) }} MMK</p>
            </div>
            <div class="admin-glass-subcard p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Discounts</p>
                <p class="mt-1 text-base font-bold text-emerald-600 dark:text-emerald-400">-{{ number_format($summary['discounts_given'] ?? 0, 0) }} MMK</p>
            </div>
            <div class="admin-glass-subcard p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Food (Net)</p>
                <p class="mt-1 text-base font-bold text-stone-900 dark:text-white">{{ number_format($summary['net_food_sales'] ?? 0, 0) }} MMK</p>
            </div>
            <div class="admin-glass-subcard p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Delivery Fees</p>
                <p class="mt-1 text-base font-bold text-stone-900 dark:text-white">{{ number_format($summary['delivery_fees'] ?? 0, 0) }} MMK</p>
            </div>
            <div class="admin-glass-subcard p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Tax Collected</p>
                <p class="mt-1 text-base font-bold text-stone-900 dark:text-white">{{ number_format($summary['tax_collected'] ?? 0, 0) }} MMK</p>
            </div>
            <div class="admin-glass-subcard p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Verified Paid</p>
                <p class="mt-1 text-base font-bold text-emerald-600 dark:text-emerald-400">{{ number_format($summary['verified_paid'] ?? 0, 0) }} MMK</p>
            </div>
            <div class="admin-glass-subcard p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Unverified Pending</p>
                <p class="mt-1 text-base font-bold text-amber-600 dark:text-amber-400">{{ number_format($summary['pending_unverified'] ?? 0, 0) }} MMK</p>
            </div>
            <div class="admin-glass-subcard p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Rejected / Refunded</p>
                <p class="mt-1 text-base font-bold text-rose-600 dark:text-rose-400">{{ number_format($summary['rejected_refunded_total'] ?? 0, 0) }} MMK</p>
            </div>
            <div class="admin-glass-subcard p-3.5">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-500 dark:text-stone-400">Posted Expenses</p>
                <p class="mt-1 text-base font-bold text-stone-900 dark:text-white">{{ number_format($summary['expenses_total'] ?? 0, 0) }} MMK</p>
            </div>
        </div>
        <p class="mt-3 text-xs text-stone-500 dark:text-stone-400">
            <strong>Definitions:</strong> Net Revenue = Food (Net after coupon discounts) + Delivery Fees, excluding Tax and cancelled/refunded orders. Total Billed (Incl. Tax) = Net Revenue + Tax Collected. Posted Expenses reflect non-reversed posted expenses in the period (COGS/inventory valuation is not automatically deducted).
        </p>
    </section>

    {{-- Interactive Financial Line Graph --}}
    @php
        $seriesCollection = collect($chartSeries ?? []);
        $peakBucket = $seriesCollection->sortByDesc('revenue')->first();
    @endphp
    <section class="admin-glass-card mt-6 p-5 sm:p-6" aria-labelledby="financial-chart-heading">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 id="financial-chart-heading" class="text-base font-bold text-stone-900 dark:text-white">
                        Financial Trend Analysis
                    </h2>
                    @if ($peakBucket && $peakBucket['revenue'] > 0)
                        <span class="inline-flex items-center gap-1 rounded-full bg-orange-500/10 px-2.5 py-0.5 text-xs font-semibold text-orange-600 dark:bg-orange-500/20 dark:text-orange-300">
                            Peak: {{ $peakBucket['label'] }} ({{ number_format($peakBucket['revenue'], 0) }} MMK)
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-stone-500 dark:text-stone-400">
                    {{ ucfirst($period) }} performance curve across {{ $rangeLabel }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Metric Toggle --}}
                <div class="inline-flex rounded-xl border border-stone-200/80 bg-white/70 p-1 dark:border-stone-700/80 dark:bg-stone-900/70" role="group" aria-label="Chart metric">
                    <button
                        type="button"
                        data-chart-metric="revenue"
                        class="rounded-lg bg-orange-500 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition"
                    >
                        Revenue (MMK)
                    </button>
                    <button
                        type="button"
                        data-chart-metric="orders_count"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold text-stone-600 transition hover:text-stone-900 dark:text-stone-300 dark:hover:text-white"
                    >
                        Orders (#)
                    </button>
                </div>
            </div>
        </div>

        <div class="relative mt-5">
            <div
                id="financial-line-chart"
                class="relative h-72 w-full select-none"
                data-series='@json($chartSeries ?? [])'
            >
                <svg
                    id="financial-chart-svg"
                    class="h-full w-full overflow-visible"
                    viewBox="0 0 800 260"
                    preserveAspectRatio="none"
                    role="img"
                    aria-label="Financial trend line graph"
                ></svg>

                {{-- Hover Tooltip --}}
                <div
                    id="financial-chart-tooltip"
                    class="pointer-events-none absolute z-20 hidden min-w-[148px] -translate-x-1/2 -translate-y-full rounded-xl border border-stone-200/90 bg-white/95 px-3 py-2 text-xs shadow-lg backdrop-blur dark:border-stone-700 dark:bg-stone-900/95"
                >
                    <p id="chart-tooltip-label" class="font-semibold text-stone-900 dark:text-white"></p>
                    <p class="mt-1 flex items-center justify-between gap-3 text-stone-600 dark:text-stone-300">
                        <span>Revenue:</span>
                        <span id="chart-tooltip-revenue" class="font-bold text-orange-600 dark:text-orange-400"></span>
                    </p>
                    <p class="mt-0.5 flex items-center justify-between gap-3 text-stone-600 dark:text-stone-300">
                        <span>Orders:</span>
                        <span id="chart-tooltip-orders" class="font-semibold text-stone-900 dark:text-white"></span>
                    </p>
                </div>
            </div>

            {{-- X-Axis Labels --}}
            <div id="financial-chart-xaxis" class="mt-2 flex items-center justify-between px-10 text-[11px] font-medium text-stone-500 dark:text-stone-400"></div>
        </div>
    </section>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Period Breakdown --}}
        <section class="admin-glass-card overflow-hidden">
            <div class="border-b border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
                <h2 class="text-base font-bold text-stone-900 dark:text-white">Period Breakdown</h2>
            </div>
            @if (empty($breakdown))
                <p class="p-6 text-sm text-stone-500 dark:text-stone-400">No active orders found for this period.</p>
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
                                    <td class="px-5 py-3 font-medium text-stone-800 dark:text-stone-100">{{ $row['label'] }}</td>
                                    <td class="px-5 py-3 text-stone-600 dark:text-stone-300">{{ $row['orders_count'] }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-stone-900 dark:text-white">{{ number_format($row['revenue'], 0) }} MMK</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Top Selling Items --}}
        <section class="admin-glass-card overflow-hidden">
            <div class="border-b border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
                <h2 class="text-base font-bold text-stone-900 dark:text-white">Top Selling Items</h2>
            </div>
            @if (empty($topItems))
                <p class="p-6 text-sm text-stone-500 dark:text-stone-400">No sold items found for this period.</p>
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
                                    <td class="px-5 py-3 font-medium text-stone-800 dark:text-stone-100">{{ $item['name'] }}</td>
                                    <td class="px-5 py-3 text-stone-600 dark:text-stone-300">{{ $item['quantity'] }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-stone-900 dark:text-white">{{ number_format($item['revenue'], 0) }} MMK</td>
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
        <div class="border-b border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
            <h2 class="text-base font-bold text-stone-900 dark:text-white">Orders in Period ({{ $orders->count() }})</h2>
        </div>
        @if ($orders->isEmpty())
            <p class="p-6 text-sm text-stone-500 dark:text-stone-400">No orders recorded in this range.</p>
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
                                <td class="px-5 py-3 font-medium text-stone-900 dark:text-stone-100">{{ $order->order_number }}</td>
                                <td class="px-5 py-3 text-stone-600 dark:text-stone-300">{{ $order->table?->name ? 'Table ' . $order->table->name : 'Walk-in / Notice board' }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : ($order->status === 'in_progress' ? 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : ($order->status === 'cancelled' ? 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300')) }}">
                                        {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-stone-900 dark:text-white">{{ number_format((float) $order->subtotal, 0) }} MMK</td>
                                <td class="px-5 py-3 text-right text-stone-500 dark:text-stone-400">{{ $order->created_at?->format('Y-m-d H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Reservations & Deposits in Period --}}
    <section class="admin-glass-card mt-6 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-200/70 px-5 py-4 dark:border-stone-800">
            <div>
                <h2 class="text-base font-bold text-stone-900 dark:text-white">Reservations &amp; Deposits in Period</h2>
                <p class="text-xs text-stone-500 dark:text-stone-400">
                    {{ $reservationSummary['total'] }} bookings · {{ $reservationSummary['total_guests'] }} guests ·
                    Net deposits: <span class="font-semibold text-orange-600 dark:text-orange-400">{{ number_format($reservationSummary['net_deposits'], 0) }} MMK</span>
                </p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="rounded-full bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                    {{ $reservationSummary['confirmed_or_completed'] }} confirmed/completed
                </span>
                <span class="rounded-full bg-amber-50 px-2.5 py-1 font-semibold text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                    {{ $reservationSummary['pending_review'] }} awaiting review
                </span>
                <span class="rounded-full bg-rose-50 px-2.5 py-1 font-semibold text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                    {{ $reservationSummary['cancelled_or_rejected'] }} cancelled/no-show
                </span>
            </div>
        </div>

        @if ($reservations->isEmpty())
            <p class="p-5 text-sm text-stone-500 dark:text-stone-400">No reservations scheduled in this period.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="admin-table-head">
                        <tr>
                            <th class="px-5 py-3.5">Booking Ref</th>
                            <th class="px-5 py-3.5">Guest</th>
                            <th class="px-5 py-3.5">Table &amp; Party</th>
                            <th class="px-5 py-3.5">Time Slot</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Deposit</th>
                        </tr>
                    </thead>
                    <tbody class="admin-table-body">
                        @foreach ($reservations as $res)
                            <tr class="admin-table-row">
                                <td class="px-5 py-3 font-medium text-stone-900 dark:text-stone-100">
                                    <a href="{{ route('admin.reservations.show', $res) }}" class="hover:text-orange-600 hover:underline dark:hover:text-orange-400">
                                        {{ $res->booking_reference }}
                                    </a>
                                </td>
                                <td class="px-5 py-3 text-stone-700 dark:text-stone-200">
                                    <div>{{ $res->customer_name }}</div>
                                    <div class="text-xs text-stone-500 dark:text-stone-400">{{ $res->customer_phone }}</div>
                                </td>
                                <td class="px-5 py-3 text-stone-600 dark:text-stone-300">{{ $res->tablesLabel() }} · {{ $res->party_size }} guests</td>
                                <td class="px-5 py-3 text-stone-600 dark:text-stone-300">{{ $res->start_time?->format('Y-m-d g:i A') }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold bg-stone-100 text-stone-700 dark:bg-stone-800 dark:text-stone-300">
                                        {{ $res->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="font-semibold text-stone-900 dark:text-white">{{ number_format((float) $res->deposit_amount, 0) }} MMK</div>
                                    <div class="text-xs text-stone-500 dark:text-stone-400">{{ $res->depositStatusLabel() }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <script>
        (function () {
            const container = document.getElementById('financial-line-chart');
            const svg = document.getElementById('financial-chart-svg');
            const xAxisEl = document.getElementById('financial-chart-xaxis');
            const tooltip = document.getElementById('financial-chart-tooltip');
            const tooltipLabel = document.getElementById('chart-tooltip-label');
            const tooltipRevenue = document.getElementById('chart-tooltip-revenue');
            const tooltipOrders = document.getElementById('chart-tooltip-orders');
            const metricButtons = Array.from(document.querySelectorAll('[data-chart-metric]'));

            if (!container || !svg || !xAxisEl) return;

            let series = [];
            try {
                series = JSON.parse(container.dataset.series || '[]');
            } catch (e) {
                series = [];
            }

            let activeMetric = 'revenue';

            const W = 800;
            const H = 260;
            const PAD = { top: 20, right: 20, bottom: 18, left: 54 };
            const plotW = W - PAD.left - PAD.right;
            const plotH = H - PAD.top - PAD.bottom;

            function formatYAxis(val) {
                if (activeMetric === 'revenue') {
                    if (val >= 1000000) return (val / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
                    if (val >= 1000) return (val / 1000).toFixed(1).replace(/\.0$/, '') + 'k';
                    return String(Math.round(val));
                }
                return String(Math.round(val));
            }

            function renderChart() {
                if (!series.length) {
                    svg.innerHTML = '<text x="400" y="130" text-anchor="middle" fill="#a8a29e" font-size="14">No data available for this period</text>';
                    xAxisEl.innerHTML = '';
                    return;
                }

                const values = series.map((d) => Number(d[activeMetric] || 0));
                const rawMax = Math.max(...values, 0);
                const maxVal = rawMax > 0 ? rawMax * 1.15 : (activeMetric === 'revenue' ? 100 : 5);
                const count = series.length;

                const points = series.map((d, idx) => {
                    const x = count === 1
                        ? PAD.left + plotW / 2
                        : PAD.left + (idx / (count - 1)) * plotW;
                    const y = PAD.top + plotH - (Number(d[activeMetric] || 0) / maxVal) * plotH;
                    return { x, y, data: d, idx };
                });

                const linePath = points
                    .map((p, i) => `${i === 0 ? 'M' : 'L'} ${p.x.toFixed(2)} ${p.y.toFixed(2)}`)
                    .join(' ');

                const areaPath = `${linePath} L ${points[points.length - 1].x.toFixed(2)} ${(PAD.top + plotH).toFixed(2)} L ${points[0].x.toFixed(2)} ${(PAD.top + plotH).toFixed(2)} Z`;

                const gridLines = [0, 0.25, 0.5, 0.75, 1].map((ratio) => {
                    const y = PAD.top + plotH - ratio * plotH;
                    const label = formatYAxis(ratio * maxVal);
                    return `
                        <line x1="${PAD.left}" y1="${y.toFixed(2)}" x2="${W - PAD.right}" y2="${y.toFixed(2)}" stroke="currentColor" stroke-opacity="0.12" stroke-dasharray="4 4" />
                        <text x="${PAD.left - 10}" y="${(y + 4).toFixed(2)}" text-anchor="end" fill="currentColor" fill-opacity="0.55" font-size="11">${label}</text>
                    `;
                }).join('');

                const dots = points.map((p) => `
                    <circle
                        cx="${p.x.toFixed(2)}"
                        cy="${p.y.toFixed(2)}"
                        r="${count > 20 ? 3 : 4}"
                        fill="#f97316"
                        stroke="#ffffff"
                        stroke-width="1.5"
                        class="transition-all duration-150"
                        data-chart-dot="${p.idx}"
                    />
                `).join('');

                const colWidth = count > 1 ? plotW / (count - 1) : plotW;
                const hitTargets = points.map((p) => {
                    const hx = Math.max(PAD.left, p.x - colWidth / 2);
                    const hw = Math.min(colWidth, W - PAD.right - hx);
                    return `
                        <rect
                            x="${hx.toFixed(2)}"
                            y="${PAD.top}"
                            width="${Math.max(hw, 12).toFixed(2)}"
                            height="${plotH}"
                            fill="transparent"
                            class="cursor-pointer"
                            data-chart-hit="${p.idx}"
                        />
                    `;
                }).join('');

                svg.innerHTML = `
                    <defs>
                        <linearGradient id="financialAreaGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#f97316" stop-opacity="0.28" />
                            <stop offset="100%" stop-color="#f97316" stop-opacity="0.01" />
                        </linearGradient>
                    </defs>
                    <g class="text-stone-600 dark:text-stone-400">
                        ${gridLines}
                    </g>
                    <path d="${areaPath}" fill="url(#financialAreaGrad)" />
                    <path d="${linePath}" fill="none" stroke="#f97316" stroke-width="2.75" stroke-linecap="round" stroke-linejoin="round" />
                    <line id="chart-hover-guide" x1="0" y1="${PAD.top}" x2="0" y2="${PAD.top + plotH}" stroke="#f97316" stroke-width="1.5" stroke-dasharray="3 3" opacity="0" />
                    ${dots}
                    ${hitTargets}
                `;

                // Render spaced X-axis labels
                const maxLabels = count <= 12 ? count : 8;
                const step = Math.max(1, Math.ceil(count / maxLabels));
                xAxisEl.innerHTML = series
                    .filter((_, idx) => idx === 0 || idx === count - 1 || idx % step === 0)
                    .map((d) => `<span>${d.short_label}</span>`)
                    .join('');

                // Attach hover listeners
                const guide = document.getElementById('chart-hover-guide');
                svg.querySelectorAll('[data-chart-hit]').forEach((rect) => {
                    const idx = Number(rect.getAttribute('data-chart-hit'));
                    const point = points[idx];

                    rect.addEventListener('mouseenter', () => {
                        if (!point) return;
                        if (guide) {
                            guide.setAttribute('x1', point.x.toFixed(2));
                            guide.setAttribute('x2', point.x.toFixed(2));
                            guide.setAttribute('opacity', '0.75');
                        }
                        svg.querySelectorAll('[data-chart-dot]').forEach((dot) => {
                            dot.setAttribute('r', Number(dot.getAttribute('data-chart-dot')) === idx ? '6' : (count > 20 ? '3' : '4'));
                        });

                        if (tooltip && tooltipLabel && tooltipRevenue && tooltipOrders) {
                            tooltipLabel.textContent = point.data.label;
                            tooltipRevenue.textContent = Math.round(Number(point.data.revenue || 0)).toLocaleString('en-US') + ' MMK';
                            tooltipOrders.textContent = String(point.data.orders_count || 0);

                            const leftPct = (point.x / W) * 100;
                            const topPct = (point.y / H) * 100;
                            tooltip.style.left = `${Math.min(Math.max(leftPct, 12), 88)}%`;
                            tooltip.style.top = `${Math.max(topPct - 4, 14)}%`;
                            tooltip.classList.remove('hidden');
                        }
                    });
                });

                svg.addEventListener('mouseleave', () => {
                    if (guide) guide.setAttribute('opacity', '0');
                    svg.querySelectorAll('[data-chart-dot]').forEach((dot) => {
                        dot.setAttribute('r', count > 20 ? '3' : '4');
                    });
                    if (tooltip) tooltip.classList.add('hidden');
                });
            }

            metricButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    const nextMetric = btn.getAttribute('data-chart-metric');
                    if (!nextMetric || nextMetric === activeMetric) return;
                    activeMetric = nextMetric;

                    metricButtons.forEach((b) => {
                        const isActive = b.getAttribute('data-chart-metric') === activeMetric;
                        b.className = isActive
                            ? 'rounded-lg bg-orange-500 px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition'
                            : 'rounded-lg px-3 py-1.5 text-xs font-semibold text-stone-600 transition hover:text-stone-900 dark:text-stone-300 dark:hover:text-white';
                    });

                    renderChart();
                });
            });

            renderChart();
        })();
    </script>
@endsection
