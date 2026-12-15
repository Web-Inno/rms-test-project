<?php

namespace App\Services;

use App\Models\CustomerCoupon;

/**
 * Decimal-safe order pricing calculator.
 *
 * Uses BCMath arithmetic and explicit half-up rounding to 2 decimal places
 * so tax, discount, and order totals avoid binary floating-point drift.
 */
class OrderPricingService
{
    private const SCALE = 6;

    /**
     * Sum line items (unit_price * quantity) using decimal-safe arithmetic.
     *
     * @param  iterable<int, array{unit_price: float|int|string, quantity: int|string}>  $lineItems
     */
    public static function calculateItemsSubtotal(iterable $lineItems): string
    {
        $total = '0.00';

        foreach ($lineItems as $item) {
            $unitPrice = self::normalizeDecimal($item['unit_price'] ?? '0');
            $quantity = (string) ((int) ($item['quantity'] ?? 0));
            $lineTotal = bcmul($unitPrice, $quantity, self::SCALE);
            $total = bcadd($total, $lineTotal, self::SCALE);
        }

        return self::roundHalfUp($total, 2);
    }

    /**
     * Calculate coupon discount against pre-tax food subtotal, rounded half-up to 2 decimals.
     */
    public static function calculateCouponDiscount(string|float|int $itemsSubtotal, ?CustomerCoupon $coupon): string
    {
        if (! $coupon) {
            return '0.00';
        }

        $subtotal = self::normalizeDecimal($itemsSubtotal);
        if (bccomp($subtotal, '0', 2) <= 0) {
            return '0.00';
        }

        $discountValue = self::normalizeDecimal($coupon->discount_value ?? '0');

        if ($coupon->discount_type === 'percentage') {
            $discount = bcdiv(bcmul($subtotal, $discountValue, self::SCALE), '100', self::SCALE);
        } elseif (in_array($coupon->discount_type, ['fixed', 'fixed_amount'], true)) {
            $discount = $discountValue;
        } else {
            return '0.00';
        }

        if ($coupon->maximum_discount !== null) {
            $maxDiscount = self::normalizeDecimal($coupon->maximum_discount);
            if (bccomp($discount, $maxDiscount, self::SCALE) > 0) {
                $discount = $maxDiscount;
            }
        }

        if (bccomp($discount, $subtotal, self::SCALE) > 0) {
            $discount = $subtotal;
        }

        if (bccomp($discount, '0', self::SCALE) < 0) {
            return '0.00';
        }

        return self::roundHalfUp($discount, 2);
    }

    /**
     * Calculate exclusive percentage tax and final amount due.
     *
     * Order of operations:
     * 1. discounted_food = max(0, items_subtotal - discount_amount)
     * 2. taxable_amount = discounted_food + delivery_fee
     * 3. tax_amount = round_half_up(taxable_amount * effective_tax_rate / 100, 2)
     * 4. amount_due = taxable_amount + tax_amount
     *
     * @return array{
     *     items_subtotal: string,
     *     discount_amount: string,
     *     discounted_food: string,
     *     delivery_fee: string,
     *     taxable_amount: string,
     *     tax_rate: string,
     *     tax_amount: string,
     *     amount_due: string
     * }
     */
    public static function calculateTotals(
        string|float|int $itemsSubtotal,
        string|float|int $discountAmount,
        string|float|int $deliveryFee,
        bool $taxEnabled,
        string|float|int $taxRate,
    ): array {
        $items = self::roundHalfUp(self::normalizeDecimal($itemsSubtotal), 2);
        $discount = self::roundHalfUp(self::normalizeDecimal($discountAmount), 2);
        $delivery = self::roundHalfUp(self::normalizeDecimal($deliveryFee), 2);

        if (bccomp($discount, $items, 2) > 0) {
            $discount = $items;
        }
        if (bccomp($discount, '0', 2) < 0) {
            $discount = '0.00';
        }
        if (bccomp($delivery, '0', 2) < 0) {
            $delivery = '0.00';
        }

        $discountedFood = bcsub($items, $discount, 2);
        if (bccomp($discountedFood, '0', 2) < 0) {
            $discountedFood = '0.00';
        }

        $taxableAmount = bcadd($discountedFood, $delivery, 2);

        $normalizedRate = self::roundHalfUp(self::normalizeDecimal($taxRate), 2);
        if (! $taxEnabled || bccomp($normalizedRate, '0', 2) <= 0) {
            $effectiveRate = '0.00';
            $taxAmount = '0.00';
        } else {
            if (bccomp($normalizedRate, '100', 2) > 0) {
                $normalizedRate = '100.00';
            }
            $effectiveRate = $normalizedRate;
            $rawTax = bcdiv(bcmul($taxableAmount, $effectiveRate, self::SCALE), '100', self::SCALE);
            $taxAmount = self::roundHalfUp($rawTax, 2);
        }

        $amountDue = bcadd($taxableAmount, $taxAmount, 2);

        return [
            'items_subtotal' => $items,
            'discount_amount' => $discount,
            'discounted_food' => $discountedFood,
            'delivery_fee' => $delivery,
            'taxable_amount' => $taxableAmount,
            'tax_rate' => $effectiveRate,
            'tax_amount' => $taxAmount,
            'amount_due' => $amountDue,
        ];
    }

    /**
     * Half-up decimal rounding using BCMath string representation.
     */
    public static function roundHalfUp(string $value, int $precision = 2): string
    {
        $value = self::normalizeDecimal($value);
        $isNegative = str_starts_with($value, '-');
        $abs = $isNegative ? substr($value, 1) : $value;

        if (! str_contains($abs, '.')) {
            return ($isNegative ? '-' : '').bcadd($abs, '0', $precision);
        }

        [$intPart, $fracPart] = explode('.', $abs, 2);
        $fracPart = str_pad($fracPart, $precision + 1, '0');
        $nextDigit = (int) $fracPart[$precision];
        $truncated = $intPart.'.'.substr($fracPart, 0, $precision);

        if ($nextDigit >= 5) {
            $increment = $precision === 0 ? '1' : '0.'.str_repeat('0', $precision - 1).'1';
            $rounded = bcadd($truncated, $increment, $precision);
        } else {
            $rounded = bcadd($truncated, '0', $precision);
        }

        if ($isNegative && bccomp($rounded, '0', $precision) !== 0) {
            return '-'.$rounded;
        }

        return $rounded;
    }

    private static function normalizeDecimal(string|float|int $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return number_format($value, self::SCALE, '.', '');
        }

        $trimmed = trim($value);

        return is_numeric($trimmed) ? $trimmed : '0';
    }
}
