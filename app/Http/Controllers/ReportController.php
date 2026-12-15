<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Order;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $report = $this->buildReportData($request);

        return view('admin.reports.index', $report);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $report = $this->buildReportData($request);

        $tempPath = tempnam(sys_get_temp_dir(), 'rms_report_');
        $xlsxPath = $tempPath.'.xlsx';
        @unlink($tempPath);

        $writer = new Writer();
        $writer->openToFile($xlsxPath);

        $writer->addRow(Row::fromValues(['RestoMenu Financial Report']));
        $writer->addRow(Row::fromValues(['Period', ucfirst($report['period'])]));
        $writer->addRow(Row::fromValues(['Range', $report['rangeLabel']]));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(['Summary']));
        $writer->addRow(Row::fromValues(['Gross Food Sales (Before Discounts) (MMK)', number_format($report['summary']['gross_food_sales'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Coupon Discounts (MMK)', number_format($report['summary']['discounts_given'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Net Food Sales (After Discounts) (MMK)', number_format($report['summary']['net_food_sales'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Delivery Fees (MMK)', number_format($report['summary']['delivery_fees'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Net Revenue (Excl. Tax) (MMK)', number_format($report['summary']['total_revenue'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Tax Collected (MMK)', number_format($report['summary']['tax_collected'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Total Billed (Incl. Tax) (MMK)', number_format($report['summary']['gross_billed'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Verified Paid (Incl. Tax) (MMK)', number_format($report['summary']['verified_paid'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Pending / Unverified (MMK)', number_format($report['summary']['pending_unverified'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Rejected / Refunded Orders (MMK)', number_format($report['summary']['rejected_refunded_total'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Posted Expenses (MMK)', number_format($report['summary']['expenses_total'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Total Orders (Active)', $report['summary']['total_orders']]));
        $writer->addRow(Row::fromValues(['Average Order Value (MMK)', number_format($report['summary']['average_order_value'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Completed Orders', $report['summary']['completed_orders']]));
        $writer->addRow(Row::fromValues(['Completed Revenue (Excl. Tax) (MMK)', number_format($report['summary']['completed_revenue'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Cancelled Orders', $report['summary']['cancelled_orders']]));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(['Period Breakdown']));
        $writer->addRow(Row::fromValues(['Period', 'Orders', 'Revenue (MMK)']));
        foreach ($report['breakdown'] as $row) {
            $writer->addRow(Row::fromValues([
                $row['label'],
                $row['orders_count'],
                number_format($row['revenue'], 0, '.', ''),
            ]));
        }
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(['Top Selling Items']));
        $writer->addRow(Row::fromValues(['Dish', 'Quantity Sold', 'Revenue (MMK)']));
        foreach ($report['topItems'] as $item) {
            $writer->addRow(Row::fromValues([
                $item['name'],
                $item['quantity'],
                number_format($item['revenue'], 0, '.', ''),
            ]));
        }
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(['Order Details']));
        $writer->addRow(Row::fromValues(['Order Number', 'Table', 'Status', 'Tax (MMK)', 'Total (MMK)', 'Created At']));
        foreach ($report['orders'] as $order) {
            $writer->addRow(Row::fromValues([
                $order->order_number,
                $order->table?->name ? 'Table '.$order->table->name : 'Notice board / Walk-in',
                ucfirst(str_replace('_', ' ', $order->status)),
                number_format((float) ($order->tax_amount ?? 0), 0, '.', ''),
                number_format((float) $order->subtotal, 0, '.', ''),
                $order->created_at?->format('Y-m-d H:i:s') ?? '',
            ]));
        }
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(['Reservation Summary']));
        $writer->addRow(Row::fromValues(['Total Reservations', $report['reservationSummary']['total']]));
        $writer->addRow(Row::fromValues(['Confirmed / Seated / Completed', $report['reservationSummary']['confirmed_or_completed']]));
        $writer->addRow(Row::fromValues(['Pending Review', $report['reservationSummary']['pending_review']]));
        $writer->addRow(Row::fromValues(['Cancelled / Rejected / No-Show / Expired', $report['reservationSummary']['cancelled_or_rejected']]));
        $writer->addRow(Row::fromValues(['Total Guests (Active)', $report['reservationSummary']['total_guests']]));
        $writer->addRow(Row::fromValues(['Deposits Verified (MMK)', number_format($report['reservationSummary']['deposits_verified'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Deposits Refunded (MMK)', number_format($report['reservationSummary']['deposits_refunded'], 0, '.', '')]));
        $writer->addRow(Row::fromValues(['Net Deposits (MMK)', number_format($report['reservationSummary']['net_deposits'], 0, '.', '')]));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(['Reservation Details']));
        $writer->addRow(Row::fromValues(['Booking Reference', 'Guest', 'Phone', 'Table', 'Party Size', 'Start Time', 'Status', 'Deposit (MMK)', 'Deposit Status']));
        foreach ($report['reservations'] as $res) {
            $writer->addRow(Row::fromValues([
                $res->booking_reference,
                $res->customer_name,
                $res->customer_phone,
                $res->tablesLabel(),
                $res->party_size,
                $res->start_time?->format('Y-m-d H:i') ?? '',
                $res->statusLabel(),
                number_format((float) $res->deposit_amount, 0, '.', ''),
                $res->depositStatusLabel(),
            ]));
        }

        $writer->close();

        $filename = "financial-report-{$report['period']}-{$report['anchorDate']->format('Y-m-d')}.xlsx";

        return response()->download($xlsxPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function buildReportData(Request $request): array
    {
        $validated = $request->validate([
            'period' => ['sometimes', 'in:daily,weekly,monthly,yearly'],
            'date' => ['sometimes', 'date'],
        ]);

        $period = $validated['period'] ?? 'daily';
        $anchorDate = isset($validated['date'])
            ? Carbon::parse($validated['date'])
            : now();

        [$start, $end, $groupFormat, $labelFormat, $rangeLabel] = match ($period) {
            'weekly' => [
                $anchorDate->copy()->startOfWeek(),
                $anchorDate->copy()->endOfWeek(),
                'Y-m-d',
                'D, M j',
                $anchorDate->copy()->startOfWeek()->format('M j, Y').' – '.$anchorDate->copy()->endOfWeek()->format('M j, Y'),
            ],
            'monthly' => [
                $anchorDate->copy()->startOfMonth(),
                $anchorDate->copy()->endOfMonth(),
                'Y-m-d',
                'M j, Y',
                $anchorDate->copy()->format('F Y'),
            ],
            'yearly' => [
                $anchorDate->copy()->startOfYear(),
                $anchorDate->copy()->endOfYear(),
                'Y-m',
                'F Y',
                $anchorDate->copy()->format('Y'),
            ],
            default => [
                $anchorDate->copy()->startOfDay(),
                $anchorDate->copy()->endOfDay(),
                'Y-m-d H:00',
                'H:00',
                $anchorDate->copy()->format('M j, Y'),
            ],
        };

        $orders = Order::with(['table', 'items.menu'])
            ->whereBetween('created_at', [$start, $end])
            ->orderByDesc('created_at')
            ->get();

        $activeOrders = $orders->filter(function (Order $order) {
            if ($order->status === 'cancelled' || $order->payment_status === 'rejected_refunded') {
                return false;
            }

            return $order->payment_status === 'verified'
                || in_array($order->status, ['in_progress', 'out_for_delivery', 'completed'], true);
        })->values();
        $completedOrders = $orders->where('status', 'completed')->values();
        $cancelledOrders = $orders->where('status', 'cancelled')->values();

        $netOrderRevenue = static fn (Order $order): float => max(0.0, (float) $order->subtotal - (float) ($order->tax_amount ?? 0));
        $orderGrossFood = static function (Order $order): float {
            if ((float) ($order->items_subtotal ?? 0) > 0) {
                return (float) $order->items_subtotal;
            }

            return (float) $order->items->sum(fn ($item) => (float) $item->unit_price * (int) $item->quantity);
        };

        $grossFoodSales = (float) $activeOrders->sum($orderGrossFood);
        $discountsGiven = (float) $activeOrders->sum(fn (Order $order) => (float) ($order->discount_amount ?? 0));
        $netFoodSales = max(0.0, $grossFoodSales - $discountsGiven);
        $deliveryFees = (float) $activeOrders->sum(fn (Order $order) => (float) ($order->delivery_fee ?? 0));
        $totalRevenue = (float) $activeOrders->sum($netOrderRevenue);
        $taxCollected = (float) $activeOrders->sum(fn (Order $order) => (float) ($order->tax_amount ?? 0));
        $grossBilled = (float) $activeOrders->sum('subtotal');
        $totalOrders = $activeOrders->count();

        $verifiedPaid = (float) $activeOrders
            ->where('payment_status', 'verified')
            ->sum('subtotal');
        $pendingUnverified = (float) $orders
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', 'pending')
            ->sum('subtotal');
        $rejectedRefundedTotal = (float) $orders
            ->where('payment_status', 'rejected_refunded')
            ->sum('subtotal');
        $expensesTotal = (float) Expense::query()
            ->where('status', 'posted')
            ->whereDate('expense_date', '>=', $start->toDateString())
            ->whereDate('expense_date', '<=', $end->toDateString())
            ->sum('amount');

        $summary = [
            'gross_food_sales' => $grossFoodSales,
            'discounts_given' => $discountsGiven,
            'net_food_sales' => $netFoodSales,
            'delivery_fees' => $deliveryFees,
            'total_revenue' => $totalRevenue,
            'tax_collected' => $taxCollected,
            'gross_billed' => $grossBilled,
            'verified_paid' => $verifiedPaid,
            'pending_unverified' => $pendingUnverified,
            'rejected_refunded_total' => $rejectedRefundedTotal,
            'expenses_total' => $expensesTotal,
            'total_orders' => $totalOrders,
            'average_order_value' => $totalOrders > 0 ? $totalRevenue / $totalOrders : 0.0,
            'completed_orders' => $completedOrders->count(),
            'completed_revenue' => (float) $completedOrders->sum($netOrderRevenue),
            'cancelled_orders' => $cancelledOrders->count(),
        ];

        $breakdown = $this->buildBreakdown($activeOrders, $groupFormat, $labelFormat);
        $chartSeries = $this->buildChartSeries($activeOrders, $period, $start, $end, $groupFormat);
        $topItems = $this->buildTopItems($activeOrders);

        $reservations = Reservation::with(['table', 'tables'])
            ->whereBetween('start_time', [$start, $end])
            ->orderByDesc('start_time')
            ->get();

        $depositsVerified = (float) $reservations
            ->whereIn('deposit_status', [Reservation::DEPOSIT_PAID, Reservation::DEPOSIT_PARTIALLY_REFUNDED])
            ->sum(fn (Reservation $r) => (float) ($r->deposit_paid_amount > 0 ? $r->deposit_paid_amount : $r->deposit_amount));

        $depositsRefunded = (float) $reservations
            ->whereIn('deposit_status', [Reservation::DEPOSIT_REFUNDED, Reservation::DEPOSIT_PARTIALLY_REFUNDED])
            ->sum(fn (Reservation $r) => (float) ($r->deposit_refunded_amount ?? $r->deposit_amount));

        $reservationSummary = [
            'total' => $reservations->count(),
            'confirmed_or_completed' => $reservations->whereIn('status', [Reservation::STATUS_CONFIRMED, Reservation::STATUS_SEATED, Reservation::STATUS_COMPLETED])->count(),
            'pending_review' => $reservations->where('status', Reservation::STATUS_PENDING_REVIEW)->count(),
            'cancelled_or_rejected' => $reservations->whereIn('status', [Reservation::STATUS_CANCELLED, Reservation::STATUS_REJECTED, Reservation::STATUS_EXPIRED, Reservation::STATUS_NO_SHOW])->count(),
            'total_guests' => (int) $reservations->whereIn('status', [Reservation::STATUS_PENDING_REVIEW, Reservation::STATUS_CONFIRMED, Reservation::STATUS_SEATED, Reservation::STATUS_COMPLETED])->sum('party_size'),
            'deposits_verified' => $depositsVerified,
            'deposits_refunded' => $depositsRefunded,
            'net_deposits' => max(0.0, $depositsVerified - $depositsRefunded),
        ];

        return [
            'period' => $period,
            'date' => $anchorDate->format('Y-m-d'),
            'anchorDate' => $anchorDate,
            'rangeLabel' => $rangeLabel,
            'summary' => $summary,
            'breakdown' => $breakdown,
            'chartSeries' => $chartSeries,
            'topItems' => $topItems,
            'orders' => $orders,
            'reservations' => $reservations,
            'reservationSummary' => $reservationSummary,
        ];
    }

    /**
     * Build a continuous time-series array (with zero-filled buckets) for the line chart.
     *
     * @return array<int, array{label: string, short_label: string, orders_count: int, revenue: float}>
     */
    private function buildChartSeries(
        Collection $activeOrders,
        string $period,
        Carbon $start,
        Carbon $end,
        string $groupFormat
    ): array {
        $grouped = $activeOrders->groupBy(
            fn (Order $order) => $order->created_at?->format($groupFormat) ?? 'Unknown'
        );

        $series = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $key = $cursor->format($groupFormat);
            $bucket = $grouped->get($key, collect());

            [$label, $shortLabel] = match ($period) {
                'weekly' => [$cursor->format('D, M j'), $cursor->format('D')],
                'monthly' => [$cursor->format('M j, Y'), $cursor->format('j')],
                'yearly' => [$cursor->format('F Y'), $cursor->format('M')],
                default => [$cursor->format('H:00'), $cursor->format('H:00')],
            };

            $series[] = [
                'label' => $label,
                'short_label' => $shortLabel,
                'orders_count' => $bucket->count(),
                'revenue' => round((float) $bucket->sum(fn (Order $o) => max(0.0, (float) $o->subtotal - (float) ($o->tax_amount ?? 0))), 2),
            ];

            match ($period) {
                'weekly', 'monthly' => $cursor->addDay(),
                'yearly' => $cursor->addMonth(),
                default => $cursor->addHour(),
            };
        }

        return $series;
    }

    private function buildBreakdown(Collection $activeOrders, string $groupFormat, string $labelFormat): array
    {
        return $activeOrders
            ->groupBy(fn (Order $order) => $order->created_at?->format($groupFormat) ?? 'Unknown')
            ->sortKeys()
            ->map(function (Collection $group) use ($labelFormat) {
                $first = $group->first();

                return [
                    'label' => $first?->created_at?->format($labelFormat) ?? 'Unknown',
                    'orders_count' => $group->count(),
                    'revenue' => (float) $group->sum(fn (Order $o) => max(0.0, (float) $o->subtotal - (float) ($o->tax_amount ?? 0))),
                    'tax_collected' => (float) $group->sum(fn (Order $o) => (float) ($o->tax_amount ?? 0)),
                ];
            })
            ->values()
            ->all();
    }

    private function buildTopItems(Collection $activeOrders): array
    {
        $items = [];

        foreach ($activeOrders as $order) {
            foreach ($order->items as $item) {
                $key = $item->menu_id ?? 'removed-'.$item->id;
                $name = $item->menu?->name ?? 'Removed menu item';
                if (! isset($items[$key])) {
                    $items[$key] = [
                        'name' => $name,
                        'quantity' => 0,
                        'revenue' => 0.0,
                    ];
                }
                $items[$key]['quantity'] += (int) $item->quantity;
                $items[$key]['revenue'] += (float) $item->unit_price * (int) $item->quantity;
            }
        }

        usort($items, fn (array $a, array $b) => $b['quantity'] <=> $a['quantity'] ?: $b['revenue'] <=> $a['revenue']);

        return array_slice(array_values($items), 0, 10);
    }
}
