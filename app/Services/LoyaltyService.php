<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerLoyalty;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use App\Models\Promotion;
use App\Models\CustomerCoupon;
use Illuminate\Support\Str;

class LoyaltyService
{
    public function processCompletedOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {

            // Lock the order to prevent duplicate processing.
            $lockedOrder = Order::whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedOrder) {
                return;
            }

            // Already added to loyalty spending.
            if ($lockedOrder->loyalty_processed_at !== null) {
                return;
            }

            // Only completed and verified orders qualify.
            if (
                $lockedOrder->status !== 'completed' ||
                $lockedOrder->payment_status !== 'verified' ||
                !$lockedOrder->customer_id
            ) {
                return;
            }

            // Lock the customer to prevent concurrent balance updates.
            $customer = Customer::whereKey($lockedOrder->customer_id)
                ->lockForUpdate()
                ->first();

            if (!$customer) {
                return;
            }

            // Create loyalty record if it does not exist.
            $loyalty = CustomerLoyalty::firstOrCreate(
                ['customer_id' => $customer->id],
                [
                    'lifetime_spending' => 0,
                    'lifetime_orders' => 0,
                ]
            );

            // Exclude delivery fee from loyalty spending.
            $spending = max(
                0,
                round(
                    (float) $lockedOrder->subtotal -
                        (float) $lockedOrder->delivery_fee,
                    2
                )
            );

            $loyalty->increment('lifetime_spending', $spending);
            $loyalty->increment('lifetime_orders');

            $loyalty->update([
                'last_order_at' => now(),
            ]);

            // Refresh the latest lifetime spending.
            $loyalty->refresh();

            // Find all eligible active threshold promotions.
            $promotions = Promotion::where('trigger_type', 'threshold')
                ->where('is_active', true)
                ->whereNotNull('target_spending')
                ->where('target_spending', '<=', $loyalty->lifetime_spending)
                ->where(function ($query) {
                    $query->whereNull('starts_at')
                        ->orWhere('starts_at', '<=', now());
                })
                ->where(function ($query) {
                    $query->whereNull('ends_at')
                        ->orWhere('ends_at', '>=', now());
                })
                ->get();

            foreach ($promotions as $promotion) {

                // Do not issue the same promotion twice.
                $alreadyReceived = CustomerCoupon::where('customer_id', $customer->id)
                    ->where('promotion_id', $promotion->id)
                    ->exists();

                if ($alreadyReceived) {
                    continue;
                }

                CustomerCoupon::create([
                    'customer_id' => $customer->id,
                    'promotion_id' => $promotion->id,
                    'coupon_code' => Str::upper(Str::random(10)),
                    'discount_type' => $promotion->discount_type,
                    'discount_value' => $promotion->discount_value,
                    'minimum_order_amount' => $promotion->minimum_order_amount,
                    'maximum_discount' => $promotion->maximum_discount,
                    'expires_at' => now()->addDays($promotion->coupon_validity_days),
                ]);
            }

            // Mark this order as processed.
            $lockedOrder->forceFill([
                'loyalty_processed_at' => now(),
            ])->saveQuietly();
        }, 3);
    }
}
