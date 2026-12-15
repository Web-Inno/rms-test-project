@extends('admin.layouts.app')

@section('title', 'Analytics Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Order, reservation, and menu analytics')

@section('content')
    {{-- Live KPI cards --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <div class="admin-glass-card p-5">
            <p class="text-sm text-slate-500 dark:text-slate-400">Revenue today</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ number_format($revenueToday, 0) }} MMK</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Excludes tax &amp; cancelled
                @if (($taxCollectedToday ?? 0) > 0)
                    · Tax: {{ number_format($taxCollectedToday, 0) }} MMK
                @endif
            </p>
        </div>
        <div class="admin-glass-card p-5">
            <p class="text-sm text-slate-500 dark:text-slate-400">Orders today</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $ordersToday }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Placed today</p>
        </div>
        <div class="admin-glass-card p-5">
            <p class="text-sm text-slate-500 dark:text-slate-400">Reservations today</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $reservationsToday }}</p>
            <p class="mt-1 text-xs text-amber-600 dark:text-amber-400">{{ $pendingReservationsCount }} awaiting review</p>
        </div>
        <div class="admin-glass-card p-5">
            <p class="text-sm text-slate-500 dark:text-slate-400">Occupied tables</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $occupiedTables }} <span class="text-sm font-normal text-slate-400">/ {{ $totalTables }}</span></p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Currently in use</p>
        </div>
        <div class="admin-glass-card col-span-2 p-5 sm:col-span-1">
            <p class="text-sm text-slate-500 dark:text-slate-400">Menu items</p>
            <p class="mt-2 text-2xl font-bold text-slate-900 dark:text-white">{{ $menuItemsCount }}</p>
            <p class="mt-1 text-xs text-emerald-600 dark:text-emerald-400">{{ $availableMenusCount }} available</p>
        </div>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
        {{-- Order analytics + 7-day bar chart --}}
        <section class="admin-glass-card p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Order analytics</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Last 7 days revenue &amp; order volume.</p>
                </div>
                <a href="{{ route('admin.reports') }}" class="text-xs font-semibold text-orange-600 hover:underline dark:text-orange-400">Full reports &rarr;</a>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-4">
                <div class="admin-glass-subcard p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Total orders</p>
                    <p class="mt-1.5 text-2xl font-bold text-slate-900 dark:text-white">{{ $totalOrders }}</p>
                </div>
                <div class="admin-glass-subcard p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Sales total (excl. tax)</p>
                    <p class="mt-1.5 text-2xl font-bold text-orange-600 dark:text-orange-400">{{ number_format($salesTotal, 0) }} MMK</p>
                    @if (($taxCollectedTotal ?? 0) > 0)
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Tax collected: {{ number_format($taxCollectedTotal, 0) }} MMK</p>
                    @endif
                </div>
            </div>

            <div class="admin-glass-subcard mt-5 p-4">
                <div class="flex h-36 items-end justify-between gap-2">
                    @foreach ($dailyChart as $bar)
                        @php
                            $heightPct = $maxDailyRevenue > 0 ? max(6, round(($bar['revenue'] / $maxDailyRevenue) * 100)) : 6;
                            if ($bar['revenue'] <= 0) {
                                $heightPct = 4;
                            }
                        @endphp
                        <div class="flex flex-1 flex-col items-center gap-1.5" title="{{ $bar['date'] }}: {{ number_format($bar['revenue'], 0) }} MMK ({{ $bar['orders'] }} orders)">
                            <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                {{ $bar['revenue'] > 0 ? number_format($bar['revenue'], 0) : '' }}
                            </span>
                            <div class="flex h-24 w-full items-end justify-center">
                                <div
                                    class="w-full max-w-[28px] rounded-t-md transition-all {{ $bar['revenue'] > 0 ? 'bg-orange-500 dark:bg-orange-500' : 'bg-stone-200 dark:bg-stone-700' }}"
                                    style="height: {{ $heightPct }}%"
                                ></div>
                            </div>
                            <span class="text-[11px] font-medium text-slate-600 dark:text-slate-400">{{ $bar['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Menu analytics --}}
        <section class="admin-glass-card p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Menu analytics</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Menu availability and category distribution.</p>
                </div>
                <a href="{{ route('admin.menus') }}" class="text-xs font-semibold text-orange-600 hover:underline dark:text-orange-400">Manage menu &rarr;</a>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-4">
                <div class="admin-glass-subcard p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Menu items</p>
                    <p class="mt-1.5 text-2xl font-bold text-slate-900 dark:text-white">{{ $menuItemsCount }}</p>
                </div>
                <div class="admin-glass-subcard p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Available items</p>
                    <p class="mt-1.5 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $availableMenusCount }}</p>
                </div>
            </div>

            <div class="admin-glass-subcard mt-5 space-y-3 p-4">
                @forelse ($menuCategoryStats as $catStat)
                    @php
                        $pct = $menuItemsCount > 0 ? round(($catStat['count'] / $menuItemsCount) * 100) : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-700 dark:text-slate-200">{{ $catStat['name'] }}</span>
                            <span class="text-slate-500 dark:text-slate-400">{{ $catStat['available'] }}/{{ $catStat['count'] }} available</span>
                        </div>
                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-200/80 dark:bg-slate-700">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400">No menu items added yet.</p>
                @endforelse
            </div>
        </section>

        {{-- Most popular menu --}}
        <section class="admin-glass-card p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Most popular menu</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Best-selling items by order quantity.</p>
                </div>
                <span class="rounded-full bg-slate-100/80 px-3 py-1 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">Top 5</span>
            </div>

            @if (empty($popularMenus))
                <p class="mt-6 text-sm text-slate-500 dark:text-slate-400">No order items recorded yet.</p>
            @else
                <ol class="mt-5 space-y-4">
                    @foreach ($popularMenus as $index => $item)
                        @php
                            $barWidth = max(8, round(($item['quantity'] / $maxPopularQty) * 100));
                        @endphp
                        <li class="flex items-center gap-4">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-orange-50 text-xs font-bold text-orange-600 dark:bg-orange-950/50 dark:text-orange-400">{{ $index + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="truncate text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $item['name'] }}</span>
                                    <span class="shrink-0 text-xs font-medium text-slate-500 dark:text-slate-400">{{ $item['quantity'] }} sold</span>
                                </div>
                                <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-200/70 dark:bg-slate-800">
                                    <div class="h-full rounded-full bg-orange-500" style="width: {{ $barWidth }}%"></div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        {{-- Recent orders --}}
        <section class="admin-glass-card p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Recent orders</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">The latest orders placed by guests.</p>
                </div>
                <a href="{{ route('admin.orders') }}" class="text-sm font-medium text-orange-600 hover:underline dark:text-orange-400">View all</a>
            </div>
            <div class="mt-5 overflow-x-auto">
                @if ($recentOrders->isEmpty())
                    <p class="text-sm text-slate-500 dark:text-slate-400">No orders placed yet.</p>
                @else
                    <table class="w-full text-left text-sm">
                        <thead class="admin-table-head">
                            <tr>
                                <th class="px-3 py-2.5">Order</th>
                                <th class="px-3 py-2.5">Table</th>
                                <th class="px-3 py-2.5">Total</th>
                                <th class="px-3 py-2.5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="admin-table-body">
                            @foreach ($recentOrders as $order)
                                <tr class="admin-table-row">
                                    <td class="px-3 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $order->order_number }}</td>
                                    <td class="px-3 py-3 text-slate-600 dark:text-slate-300">{{ $order->table?->name ? 'Table ' . $order->table->name : 'Walk-in' }}</td>
                                    <td class="px-3 py-3 font-semibold text-slate-900 dark:text-slate-100">{{ number_format((float) $order->subtotal, 0) }} MMK</td>
                                    <td class="px-3 py-3 text-right">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : ($order->status === 'in_progress' ? 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300' : ($order->status === 'cancelled' ? 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300')) }}">
                                            {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </section>

        {{-- Top categories --}}
        <section class="admin-glass-card p-6">
            <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Top categories</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Which menu categories sell the most.</p>

            @if (empty($topCategories))
                <p class="mt-6 text-sm text-slate-500 dark:text-slate-400">Category sales data will appear once orders are placed.</p>
            @else
                @php
                    $stops = [];
                    $cursor = 0;
                    foreach ($topCategories as $cat) {
                        $next = min(100, $cursor + $cat['percent']);
                        $stops[] = "{$cat['color']} {$cursor}% {$next}%";
                        $cursor = $next;
                    }
                    if ($cursor < 100) {
                        $stops[] = "rgba(148,163,184,0.25) {$cursor}% 100%";
                    }
                    $gradient = implode(', ', $stops);
                @endphp
                <div class="mt-5 flex flex-col items-center gap-6 sm:flex-row">
                    <div
                        class="relative flex h-36 w-36 shrink-0 items-center justify-center rounded-full"
                        style="background: conic-gradient({{ $gradient }});"
                        aria-label="Category sales distribution"
                    >
                        <div class="flex h-20 w-20 items-center justify-center rounded-full bg-white/90 text-xs font-bold text-slate-700 backdrop-blur dark:bg-slate-900/90 dark:text-slate-200">
                            Sales
                        </div>
                    </div>

                    <ul class="w-full space-y-3">
                        @foreach ($topCategories as $cat)
                            <li class="flex items-center gap-3 text-sm">
                                <span class="h-3 w-3 shrink-0 rounded-sm" style="background-color: {{ $cat['color'] }}"></span>
                                <span class="flex-1 truncate font-medium text-slate-700 dark:text-slate-200">{{ $cat['name'] }}</span>
                                <span class="font-semibold text-slate-900 dark:text-white">{{ $cat['percent'] }}%</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        {{-- Table occupancy --}}
        <section class="admin-glass-card p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Table occupancy</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Live table status across the floor.</p>
                </div>
                <a href="{{ route('admin.tables') }}" class="text-xs font-semibold text-orange-600 hover:underline dark:text-orange-400">Manage tables &rarr;</a>
            </div>

            <div class="mt-5 space-y-4">
                @foreach ($tableOccupancy as $row)
                    @php
                        $pct = $totalTables > 0 ? round(($row['count'] / $totalTables) * 100) : 0;
                    @endphp
                    <div class="flex items-center gap-4">
                        <span class="w-20 text-xs font-semibold text-slate-700 dark:text-slate-200">{{ $row['label'] }}</span>
                        <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-200/70 dark:bg-slate-800">
                            <div class="h-full rounded-full {{ $row['color'] }}" style="width: {{ $pct }}%"></div>
                        </div>
                        <span class="w-16 text-right text-xs font-medium text-slate-600 dark:text-slate-300">{{ $row['count'] }} ({{ $pct }}%)</span>
                    </div>
                @endforeach
            </div>

            <div class="admin-glass-subcard mt-6 p-4 text-sm text-slate-700 dark:text-slate-200">
                <span class="font-semibold">{{ $occupiedTables }}</span> of <span class="font-semibold">{{ $totalTables }}</span> tables currently occupied.
            </div>
        </section>
    </div>

    {{-- Upcoming Reservations & Deposits --}}
    <section class="admin-glass-card mt-5 p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Reservations &amp; Deposits</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Upcoming table bookings, review queue, and net deposits collected.</p>
            </div>
            <a href="{{ route('admin.reservations.index') }}" class="text-xs font-semibold text-orange-600 hover:underline dark:text-orange-400">Manage reservations &rarr;</a>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="admin-glass-subcard p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Today's bookings</p>
                <p class="mt-1.5 text-2xl font-bold text-slate-900 dark:text-white">{{ $reservationsToday }}</p>
            </div>
            <div class="admin-glass-subcard p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Awaiting review</p>
                <p class="mt-1.5 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $pendingReservationsCount }}</p>
            </div>
            <div class="admin-glass-subcard p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Confirmed upcoming</p>
                <p class="mt-1.5 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $confirmedUpcomingReservationsCount }}</p>
            </div>
            <div class="admin-glass-subcard p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500 dark:text-slate-400">Net deposits</p>
                <p class="mt-1.5 text-2xl font-bold text-orange-600 dark:text-orange-400">{{ number_format($netDepositsCollected, 0) }} MMK</p>
            </div>
        </div>

        @if ($upcomingReservations->isEmpty())
            <p class="mt-5 text-sm text-slate-500 dark:text-slate-400">No upcoming active reservations right now.</p>
        @else
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-stone-200/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-stone-800 dark:text-slate-400">
                            <th class="pb-2.5">Ref</th>
                            <th class="pb-2.5">Guest</th>
                            <th class="pb-2.5">Table &amp; Party</th>
                            <th class="pb-2.5">Time Slot</th>
                            <th class="pb-2.5">Deposit</th>
                            <th class="pb-2.5 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-200/60 dark:divide-stone-800/80">
                        @foreach ($upcomingReservations as $res)
                            <tr>
                                <td class="py-3 font-semibold text-slate-900 dark:text-white">
                                    <a href="{{ route('admin.reservations.show', $res) }}" class="hover:text-orange-600 hover:underline dark:hover:text-orange-400">
                                        {{ $res->booking_reference }}
                                    </a>
                                </td>
                                <td class="py-3 text-slate-700 dark:text-slate-200">{{ $res->customer_name }}</td>
                                <td class="py-3 text-slate-600 dark:text-slate-300">{{ $res->tablesLabel() }} · {{ $res->party_size }} guests</td>
                                <td class="py-3 text-slate-600 dark:text-slate-300">{{ $res->start_time->format('M j, g:i A') }}</td>
                                <td class="py-3 text-slate-700 dark:text-slate-200">{{ number_format((float) $res->deposit_amount, 0) }} MMK</td>
                                <td class="py-3 text-right">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $res->status === \App\Models\Reservation::STATUS_CONFIRMED ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : ($res->status === \App\Models\Reservation::STATUS_SEATED ? 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300') }}">
                                        {{ $res->statusLabel() }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <script>
        window.rmSubscribeAdminReload?.([
            { type: 'private', channel: 'admin.orders', events: ['.order.updated', '.order.created'] },
            { type: 'private', channel: 'admin.reservations', events: ['.reservation.updated'] },
            { type: 'public', channel: 'reservations.availability', events: ['.availability.changed'] },
        ]);
    </script>
@endsection
