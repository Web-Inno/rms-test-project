<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceOrder;
use App\Models\InvoicePayment;
use App\Models\Order;
use App\Models\TableSession;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Consolidated dining-session invoicing and partial payment service.
 *
 * Prevents double-billing via unique order/item constraints, snapshots
 * frozen amounts, and requires verification before crediting payments.
 */
class BillingInvoiceService
{
    /**
     * @param  array<int, int>|null  $orderIds
     */
    public static function createForSession(
        TableSession $session,
        ?array $orderIds = null,
        ?int $issuedBy = null,
    ): Invoice {
        return DB::transaction(function () use ($session, $orderIds, $issuedBy) {
            $lockedSession = TableSession::query()->whereKey($session->id)->lockForUpdate()->firstOrFail();

            $query = Order::query()
                ->with(['items.menu'])
                ->where('table_session_id', $lockedSession->id)
                ->where('status', '!=', 'cancelled')
                ->where('payment_status', '!=', 'rejected_refunded')
                ->orderBy('id')
                ->lockForUpdate();

            if ($orderIds !== null && $orderIds !== []) {
                $query->whereIn('id', $orderIds);
            }

            $orders = $query->get();

            if ($orders->isEmpty()) {
                throw new RuntimeException('No eligible orders found in this dining session.');
            }

            $alreadyBilledIds = InvoiceOrder::query()
                ->whereIn('order_id', $orders->pluck('id'))
                ->lockForUpdate()
                ->pluck('order_id')
                ->all();

            if ($alreadyBilledIds !== []) {
                throw new RuntimeException('One or more selected orders have already been billed on an invoice.');
            }

            $itemsSubtotal = '0.00';
            $discountAmount = '0.00';
            $deliveryFee = '0.00';
            $taxAmount = '0.00';
            $totalAmount = '0.00';
            $verifiedOrdersPaid = '0.00';

            $invoiceOrderRows = [];
            $invoiceItemRows = [];

            foreach ($orders as $order) {
                $orderItemsSub = (float) ($order->items_subtotal ?? 0) > 0
                    ? (string) $order->items_subtotal
                    : OrderPricingService::calculateItemsSubtotal($order->items->toArray());

                $itemsSubtotal = bcadd($itemsSubtotal, OrderPricingService::roundHalfUp($orderItemsSub, 2), 2);
                $discountAmount = bcadd($discountAmount, OrderPricingService::roundHalfUp((string) ($order->discount_amount ?? 0), 2), 2);
                $deliveryFee = bcadd($deliveryFee, OrderPricingService::roundHalfUp((string) ($order->delivery_fee ?? 0), 2), 2);
                $taxAmount = bcadd($taxAmount, OrderPricingService::roundHalfUp((string) ($order->tax_amount ?? 0), 2), 2);
                $orderTotal = OrderPricingService::roundHalfUp((string) $order->subtotal, 2);
                $totalAmount = bcadd($totalAmount, $orderTotal, 2);

                if ($order->payment_status === 'verified') {
                    $verifiedOrdersPaid = bcadd($verifiedOrdersPaid, $orderTotal, 2);
                }

                $invoiceOrderRows[] = [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'subtotal' => $orderTotal,
                ];

                foreach ($order->items as $item) {
                    $qty = (int) $item->quantity;
                    $unitPrice = OrderPricingService::roundHalfUp((string) $item->unit_price, 2);
                    $lineTotal = bcmul($unitPrice, (string) $qty, 2);

                    $invoiceItemRows[] = [
                        'order_id' => $order->id,
                        'order_item_id' => $item->id,
                        'item_name' => $item->menu?->name ?? 'Menu item',
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'line_total' => $lineTotal,
                    ];
                }
            }

            $balanceDue = bcsub($totalAmount, $verifiedOrdersPaid, 2);
            if (bccomp($balanceDue, '0.00', 2) < 0) {
                $balanceDue = '0.00';
            }

            $status = 'unpaid';
            if (bccomp($balanceDue, '0.00', 2) === 0 && bccomp($totalAmount, '0.00', 2) > 0) {
                $status = 'paid';
            } elseif (bccomp($verifiedOrdersPaid, '0.00', 2) > 0) {
                $status = 'partial';
            }

            $invoice = Invoice::create([
                'invoice_number' => AccountingService::generateSequenceNumber('invoices', 'invoice_number', 'INV'),
                'table_session_id' => $lockedSession->id,
                'items_subtotal' => $itemsSubtotal,
                'discount_amount' => $discountAmount,
                'delivery_fee' => $deliveryFee,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'amount_paid' => $verifiedOrdersPaid,
                'balance_due' => $balanceDue,
                'status' => $status,
                'issued_by' => $issuedBy,
                'issued_at' => now(),
            ]);

            foreach ($invoiceOrderRows as $row) {
                InvoiceOrder::create(array_merge($row, ['invoice_id' => $invoice->id]));
            }

            foreach ($invoiceItemRows as $row) {
                InvoiceItem::create(array_merge($row, ['invoice_id' => $invoice->id]));
            }

            if (bccomp($verifiedOrdersPaid, '0.00', 2) > 0) {
                InvoicePayment::create([
                    'invoice_id' => $invoice->id,
                    'payment_number' => AccountingService::generateSequenceNumber('invoice_payments', 'payment_number', 'PAY'),
                    'payment_method' => 'verified_orders',
                    'amount' => $verifiedOrdersPaid,
                    'status' => 'verified',
                    'received_by' => $issuedBy,
                    'verified_by' => $issuedBy,
                    'verified_at' => now(),
                    'notes' => 'Pre-verified order payments included in session invoice.',
                ]);
            }

            return $invoice->load(['items', 'invoiceOrders', 'payments']);
        });
    }

    public static function recordPayment(
        Invoice $invoice,
        string $method,
        string|float|int $amount,
        ?string $reference = null,
        ?int $staffId = null,
        ?string $notes = null,
    ): InvoicePayment {
        if (! in_array($method, ['cash', 'mmqr'], true)) {
            throw new InvalidArgumentException('Unsupported payment method.');
        }

        return DB::transaction(function () use ($invoice, $method, $amount, $reference, $staffId, $notes) {
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, ['paid', 'void'], true)) {
                throw new RuntimeException('Cannot record payment on a paid or void invoice.');
            }

            $normalizedAmount = OrderPricingService::roundHalfUp((string) $amount, 2);
            if (bccomp($normalizedAmount, '0.00', 2) <= 0) {
                throw new InvalidArgumentException('Payment amount must be greater than zero.');
            }

            if (bccomp($normalizedAmount, (string) $locked->balance_due, 2) > 0) {
                throw new InvalidArgumentException("Payment amount ({$normalizedAmount}) exceeds balance due ({$locked->balance_due}).");
            }

            // Cash collected by staff is verified immediately; MMQR requires explicit staff verification.
            $isCash = $method === 'cash';

            $payment = InvoicePayment::create([
                'invoice_id' => $locked->id,
                'payment_number' => AccountingService::generateSequenceNumber('invoice_payments', 'payment_number', 'PAY'),
                'payment_method' => $method,
                'amount' => $normalizedAmount,
                'payment_reference' => filled($reference) ? trim($reference) : null,
                'status' => $isCash ? 'verified' : 'pending',
                'received_by' => $staffId,
                'verified_by' => $isCash ? $staffId : null,
                'verified_at' => $isCash ? now() : null,
                'notes' => $notes,
            ]);

            if ($isCash) {
                self::recalculateInvoiceTotals($locked, $staffId);
            }

            return $payment;
        });
    }

    public static function verifyPayment(InvoicePayment $payment, string $action, int $staffId): InvoicePayment
    {
        if (! in_array($action, ['accept', 'reject'], true)) {
            throw new InvalidArgumentException('Invalid verification action.');
        }

        return DB::transaction(function () use ($payment, $action, $staffId) {
            $lockedPayment = InvoicePayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $lockedInvoice = Invoice::query()->whereKey($lockedPayment->invoice_id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== 'pending') {
                throw new RuntimeException('Only pending payments can be verified or rejected.');
            }

            if ($action === 'accept') {
                if (bccomp((string) $lockedPayment->amount, (string) $lockedInvoice->balance_due, 2) > 0) {
                    throw new RuntimeException('Payment amount exceeds remaining invoice balance.');
                }

                $lockedPayment->update([
                    'status' => 'verified',
                    'verified_by' => $staffId,
                    'verified_at' => now(),
                ]);

                self::recalculateInvoiceTotals($lockedInvoice, $staffId);
            } else {
                $lockedPayment->update([
                    'status' => 'rejected',
                    'verified_by' => $staffId,
                    'verified_at' => now(),
                ]);
            }

            return $lockedPayment->fresh();
        });
    }

    private static function recalculateInvoiceTotals(Invoice $invoice, ?int $staffId = null): void
    {
        $verifiedSum = (string) InvoicePayment::query()
            ->where('invoice_id', $invoice->id)
            ->where('status', 'verified')
            ->sum('amount');

        $paid = OrderPricingService::roundHalfUp($verifiedSum, 2);
        $total = OrderPricingService::roundHalfUp((string) $invoice->total_amount, 2);
        $balance = bcsub($total, $paid, 2);
        if (bccomp($balance, '0.00', 2) < 0) {
            $balance = '0.00';
        }

        $status = 'unpaid';
        if (bccomp($balance, '0.00', 2) === 0 && bccomp($total, '0.00', 2) > 0) {
            $status = 'paid';
        } elseif (bccomp($paid, '0.00', 2) > 0) {
            $status = 'partial';
        }

        $invoice->update([
            'amount_paid' => $paid,
            'balance_due' => $balance,
            'status' => $status,
        ]);

        if ($status === 'paid') {
            $orderIds = InvoiceOrder::query()
                ->where('invoice_id', $invoice->id)
                ->pluck('order_id');

            if ($orderIds->isNotEmpty()) {
                $orders = Order::query()
                    ->whereIn('id', $orderIds)
                    ->lockForUpdate()
                    ->get();

                foreach ($orders as $order) {
                    if ($order->status === 'cancelled') {
                        continue;
                    }

                    if ($order->payment_status === 'pending') {
                        $updates = [
                            'payment_status' => 'verified',
                            'payment_reviewed_at' => $order->payment_reviewed_at ?? now(),
                            'payment_reviewed_by' => $order->payment_reviewed_by ?? $staffId,
                        ];

                        if ($order->payment_method === 'cash') {
                            $updates['cash_collected_by'] = $order->cash_collected_by ?? $staffId;
                            $updates['cash_collected_at'] = $order->cash_collected_at ?? now();
                            $updates['cash_collection_point'] = $order->cash_collection_point ?? 'counter';
                        }

                        $order->update($updates);
                    }

                    if ($order->payment_status === 'verified') {
                        PaymentReceiptService::issueForVerifiedOrder($order, $staffId);
                    }
                }
            }
        }
    }
}
