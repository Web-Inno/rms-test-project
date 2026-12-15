<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\Table;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $activeOrdersQuery = Order::query()
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', '!=', 'rejected_refunded')
            ->where(function ($query) {
                $query->where('payment_status', 'verified')
                    ->orWhereIn('status', ['in_progress', 'out_for_delivery', 'completed']);
            });

        $revenueToday = (float) (clone $activeOrdersQuery)
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->selectRaw('COALESCE(SUM(subtotal - COALESCE(tax_amount, 0)), 0) as net_revenue')
            ->value('net_revenue');

        $taxCollectedToday = (float) (clone $activeOrdersQuery)
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('tax_amount');

        $ordersToday = (clone $activeOrdersQuery)
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();

        $totalTables = Table::count();
        $occupiedTables = Table::where('status', 'occupied')->count();
        $availableTables = Table::where('status', 'available')->count();
        $reservedTables = Table::where('status', 'reserved')->count();

        $menuItemsCount = Menu::count();
        $availableMenusCount = Menu::where('is_available', true)->count();

        $totalOrders = (clone $activeOrdersQuery)->count();
        $salesTotal = (float) (clone $activeOrdersQuery)
            ->selectRaw('COALESCE(SUM(subtotal - COALESCE(tax_amount, 0)), 0) as net_revenue')
            ->value('net_revenue');
        $taxCollectedTotal = (float) (clone $activeOrdersQuery)->sum('tax_amount');

        // Last 7 days chart data (DB-agnostic)
        $weekStart = now()->subDays(6)->startOfDay();
        $weekOrders = (clone $activeOrdersQuery)
            ->where('created_at', '>=', $weekStart)
            ->get(['subtotal', 'tax_amount', 'created_at'])
            ->groupBy(fn (Order $order) => $order->created_at?->format('Y-m-d'));

        $dailyChart = [];
        $maxDailyRevenue = 1.0;
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $key = $day->format('Y-m-d');
            $dayGroup = $weekOrders->get($key, collect());
            $rev = (float) $dayGroup->sum(fn (Order $o) => max(0.0, (float) $o->subtotal - (float) ($o->tax_amount ?? 0)));
            if ($rev > $maxDailyRevenue) {
                $maxDailyRevenue = $rev;
            }
            $dailyChart[] = [
                'label' => $day->format('D'),
                'date' => $day->format('M j'),
                'orders' => $dayGroup->count(),
                'revenue' => $rev,
            ];
        }

        // Menu items by category
        $menuCategoryStats = Menu::query()
            ->get(['category', 'is_available'])
            ->groupBy(fn (Menu $menu) => filled($menu->category) ? $menu->category : 'Uncategorized')
            ->map(fn ($group, $name) => [
                'name' => $name,
                'count' => $group->count(),
                'available' => $group->where('is_available', true)->count(),
            ])
            ->sortByDesc('count')
            ->take(5)
            ->values();

        // Top 5 popular menu items + top categories by sold quantity
        $allActiveWithItems = Order::with(['items.menu'])
            ->where('status', '!=', 'cancelled')
            ->get();

        $itemStats = [];
        $categorySales = [];
        $totalSoldQty = 0;

        foreach ($allActiveWithItems as $order) {
            foreach ($order->items as $item) {
                $qty = (int) $item->quantity;
                $totalSoldQty += $qty;
                $menuName = $item->menu?->name ?? 'Removed item';
                $catName = filled($item->menu?->category) ? $item->menu->category : 'Uncategorized';
                $key = $item->menu_id ?? 'removed-'.$item->id;

                if (! isset($itemStats[$key])) {
                    $itemStats[$key] = ['name' => $menuName, 'quantity' => 0];
                }
                $itemStats[$key]['quantity'] += $qty;

                if (! isset($categorySales[$catName])) {
                    $categorySales[$catName] = 0;
                }
                $categorySales[$catName] += $qty;
            }
        }

        usort($itemStats, fn (array $a, array $b) => $b['quantity'] <=> $a['quantity']);
        $popularMenus = array_slice(array_values($itemStats), 0, 5);
        $maxPopularQty = max(1, $popularMenus[0]['quantity'] ?? 1);

        arsort($categorySales);
        $palette = ['#3b82f6', '#f97316', '#10b981', '#8b5cf6'];
        $topCategories = [];
        $idx = 0;
        foreach (array_slice($categorySales, 0, 4, true) as $catName => $qty) {
            $pct = $totalSoldQty > 0 ? round(($qty / $totalSoldQty) * 100, 1) : 0;
            $topCategories[] = [
                'name' => $catName,
                'quantity' => $qty,
                'percent' => $pct,
                'color' => $palette[$idx % count($palette)],
            ];
            $idx++;
        }

        $recentOrders = Order::with('table')
            ->latest()
            ->take(5)
            ->get();

        $tableOccupancy = [
            ['label' => 'Available', 'count' => $availableTables, 'color' => 'bg-emerald-500'],
            ['label' => 'Occupied', 'count' => $occupiedTables, 'color' => 'bg-amber-500'],
            ['label' => 'Reserved', 'count' => $reservedTables, 'color' => 'bg-blue-500'],
        ];

        $reservationsToday = Reservation::query()
            ->whereDate('reservation_date', now()->toDateString())
            ->whereNotIn('status', [Reservation::STATUS_CANCELLED, Reservation::STATUS_REJECTED, Reservation::STATUS_EXPIRED])
            ->count();
        $pendingReservationsCount = Reservation::query()
            ->where('status', Reservation::STATUS_PENDING_REVIEW)
            ->count();
        $confirmedUpcomingReservationsCount = Reservation::query()
            ->where('status', Reservation::STATUS_CONFIRMED)
            ->where('end_time', '>=', now())
            ->count();
        $upcomingReservations = Reservation::with('table')
            ->whereIn('status', Reservation::BLOCKING_STATUSES)
            ->where('end_time', '>=', now())
            ->orderBy('start_time')
            ->take(5)
            ->get();

        $paidDeposits = (float) Reservation::query()
            ->whereIn('deposit_status', [Reservation::DEPOSIT_PAID, Reservation::DEPOSIT_PARTIALLY_REFUNDED])
            ->get(['deposit_amount', 'deposit_paid_amount'])
            ->sum(fn (Reservation $r) => (float) ($r->deposit_paid_amount > 0 ? $r->deposit_paid_amount : $r->deposit_amount));
        $refundedDeposits = (float) Reservation::query()
            ->whereIn('deposit_status', [Reservation::DEPOSIT_REFUNDED, Reservation::DEPOSIT_PARTIALLY_REFUNDED])
            ->get(['deposit_amount', 'deposit_refunded_amount'])
            ->sum(fn (Reservation $r) => (float) ($r->deposit_refunded_amount ?? $r->deposit_amount));
        $netDepositsCollected = max(0.0, $paidDeposits - $refundedDeposits);

        return view('admin.dashboard', compact(
            'revenueToday',
            'taxCollectedToday',
            'ordersToday',
            'totalTables',
            'occupiedTables',
            'menuItemsCount',
            'availableMenusCount',
            'totalOrders',
            'salesTotal',
            'taxCollectedTotal',
            'dailyChart',
            'maxDailyRevenue',
            'menuCategoryStats',
            'popularMenus',
            'maxPopularQty',
            'recentOrders',
            'topCategories',
            'tableOccupancy',
            'reservationsToday',
            'pendingReservationsCount',
            'confirmedUpcomingReservationsCount',
            'upcomingReservations',
            'netDepositsCollected',
        ));
    }
}
