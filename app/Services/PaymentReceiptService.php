<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentReceipt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Generates immutable payment receipts / vouchers for verified orders.
 *
 * Ensures one receipt per verified order, atomic unique receipt numbering,
 * and frozen item, discount, tax, and total snapshots.
 */
class PaymentReceiptService
{
    public static function issueForVerifiedOrder(
        Order $order,
        ?int $issuedBy = null,
        ?string $collectionPoint = null,
    ): PaymentReceipt {
        return DB::transaction(function () use ($order, $issuedBy, $collectionPoint) {
            $lockedOrder = Order::query()
                ->with(['items.menu'])
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->payment_status !== 'verified' || $lockedOrder->status === 'cancelled') {
                throw new InvalidArgumentException('A payment receipt can only be issued for a verified, non-cancelled order.');
            }

            $existing = PaymentReceipt::query()
                ->where('order_id', $lockedOrder->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            $itemsSnapshot = $lockedOrder->items->map(function ($item) {
                $qty = (int) $item->quantity;
                $unitPrice = (float) $item->unit_price;

                return [
                    'menu_id' => $item->menu_id,
                    'name' => $item->menu?->name ?? 'Menu item',
                    'quantity' => $qty,
                    'unit_price' => number_format($unitPrice, 2, '.', ''),
                    'line_total' => number_format($unitPrice * $qty, 2, '.', ''),
                    'notes' => $item->notes,
                ];
            })->values()->all();

            $itemsSubtotal = (float) ($lockedOrder->items_subtotal ?? 0) > 0
                ? $lockedOrder->items_subtotal
                : OrderPricingService::calculateItemsSubtotal($itemsSnapshot);

            return PaymentReceipt::create([
                'order_id' => $lockedOrder->id,
                'table_session_id' => $lockedOrder->table_session_id,
                'receipt_number' => self::generateReceiptNumber(),
                'order_number' => $lockedOrder->order_number,
                'payment_method' => (string) ($lockedOrder->payment_method ?? 'mmqr'),
                'payment_reference' => $lockedOrder->payment_reference,
                'collection_point' => $collectionPoint ?? $lockedOrder->cash_collection_point,
                'items_subtotal' => $itemsSubtotal,
                'discount_amount' => $lockedOrder->discount_amount ?? '0.00',
                'delivery_fee' => $lockedOrder->delivery_fee ?? '0.00',
                'tax_rate' => $lockedOrder->tax_rate ?? '0.00',
                'tax_amount' => $lockedOrder->tax_amount ?? '0.00',
                'total_paid' => $lockedOrder->subtotal,
                'items_snapshot' => $itemsSnapshot,
                'issued_by' => $issuedBy ?? $lockedOrder->cash_collected_by ?? $lockedOrder->payment_reviewed_by,
                'issued_at' => now(),
            ]);
        });
    }

    private static function generateReceiptNumber(): string
    {
        $prefix = 'RCP-'.now()->format('Ymd').'-';

        $latest = PaymentReceipt::query()
            ->where('receipt_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('receipt_number');

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (PaymentReceipt::where('receipt_number', $candidate)->exists());

        return $candidate;
    }
}
