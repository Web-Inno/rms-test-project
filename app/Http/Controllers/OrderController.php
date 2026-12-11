<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use App\Models\CustomerCoupon;
use App\Models\Promotion;
use App\Models\PromotionRedemption;

class OrderController extends Controller
{
    public function edit(int $id): View
    {
        return $this->resourceForm(Order::findOrFail($id));
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $orders = Order::with(['table', 'items.menu'])
            ->when($search !== '', fn(Builder $query) => $query->where(function (Builder $query) use ($search) {
                $query->where('order_number', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhere('payment_status', 'like', "%{$search}%")
                    ->orWhere('order_type', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhereHas('table', fn(Builder $query) => $query->where('name', 'like', "%{$search}%"));
            }))
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $resource = 'orders';
        $title = 'Order';
        $columns = [
            'order_number' => 'Order number',
            'order_type' => 'Type & Destination',
            'payment_status' => 'Payment',
            'status' => 'Status',
            'subtotal' => 'Subtotal',
        ];
        $fields = $this->formFields();
        $records = $orders;

        return view('admin.crud.index', compact('resource', 'title', 'columns', 'fields', 'records', 'search'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        abort_unless(Setting::isStoreOpen(), 422, 'The restaurant is currently closed for new orders.');

        $data = $request->validate([
            'table_token' => ['nullable', 'exists:tables,public_token'],
            'order_type' => ['nullable', 'in:dine_in,pickup,delivery'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'in:mmqr,cash'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'payment_proof' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'coupon_code' => ['nullable', 'string', 'max:255'],
        ]);

        $orderType = ! empty($data['table_token'])
            ? 'dine_in'
            : ($data['order_type'] ?? 'pickup');

        $errors = [];
        if ($orderType === 'dine_in' && empty($data['table_token'])) {
            $errors['table_token'] = ['Please scan a table QR code to place a dine-in order.'];
        }
        if ($orderType === 'delivery') {
            if (blank($data['customer_name'] ?? null)) {
                $errors['customer_name'] = ['Customer name is required for delivery orders.'];
            }
            if (blank($data['customer_phone'] ?? null)) {
                $errors['customer_phone'] = ['Phone number is required for delivery orders.'];
            }
            if (blank($data['delivery_address'] ?? null)) {
                $errors['delivery_address'] = ['Delivery address is required for delivery orders.'];
            }
        } elseif ($orderType === 'pickup' && $request->has('order_type')) {
            if (blank($data['customer_name'] ?? null)) {
                $errors['customer_name'] = ['Customer name is required for pickup orders.'];
            }
            if (blank($data['customer_phone'] ?? null)) {
                $errors['customer_phone'] = ['Phone number is required for pickup orders.'];
            }
        }

        $paymentMethod = $data['payment_method'] ?? 'mmqr';
        if ($paymentMethod === 'cash' && $orderType !== 'dine_in') {
            $errors['payment_method'] = ['Cash / Pay at Counter is only available for dine-in table orders.'];
        }
        if ($request->has('payment_method') && $paymentMethod === 'mmqr') {
            if (! $request->hasFile('payment_proof') && blank($data['payment_reference'] ?? null)) {
                $errors['payment_proof'] = ['Please upload your MMQR payment screenshot or enter the transaction reference ID.'];
            }
        }

        $paymentRef = filled($data['payment_reference'] ?? null) ? trim((string) $data['payment_reference']) : null;
        if ($paymentRef !== null && Order::where('payment_reference', $paymentRef)->where('payment_status', '!=', 'rejected_refunded')->exists()) {
            $errors['payment_reference'] = ['This transaction reference ID has already been used for another order.'];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $table = null;
        if (! empty($data['table_token'])) {
            $table = Table::where('public_token', $data['table_token'])->firstOrFail();
            abort_unless(in_array($table->status, ['available', 'occupied', 'reserved'], true), 422, 'This table cannot accept orders right now.');
        }

        $paymentProofPath = $request->hasFile('payment_proof')
            ? $request->file('payment_proof')->store('payment-proofs', 'public')
            : null;
        if ($paymentProofPath) {
            \App\Support\PublicStorageMirror::sync($paymentProofPath);
        }

        try {
            $order = DB::transaction(function () use ($data, $table, $orderType, $paymentMethod, $paymentRef, $paymentProofPath) {
                $menus = Menu::query()
                    ->whereIn('id', collect($data['items'])->pluck('menu_id'))
                    ->where('is_available', true)
                    ->get()
                    ->keyBy('id');
                $selectedMenuIds = collect($data['items'])->pluck('menu_id')->unique();
                abort_if($selectedMenuIds->diff($menus->keys())->isNotEmpty(), 422, 'One or more selected menu items are unavailable.');

                $lineItems = collect($data['items'])->map(function (array $item) use ($menus) {
                    $menu = $menus->get($item['menu_id']);

                    return [
                        'menu_id' => $menu->id,
                        'quantity' => $item['quantity'],
                        'unit_price' => $menu->price,
                    ];
                });
                $itemsSubtotal = $lineItems->sum(fn(array $item) => (float) $item['unit_price'] * $item['quantity']);

                $deliveryFee = 0.0;
                if ($orderType === 'delivery') {
                    $minDeliveryOrder = Setting::minDeliveryOrder();
                    abort_if(
                        $minDeliveryOrder > 0 && $itemsSubtotal < $minDeliveryOrder,
                        422,
                        'Minimum order for delivery is $' . number_format($minDeliveryOrder, 2) . '.'
                    );
                    $deliveryFee = Setting::deliveryFee();
                }
                // Find or create customer using phone number.
                $customer = null;

                $customerPhone = trim($data['customer_phone'] ?? '');
                $customerName = trim($data['customer_name'] ?? '');

                if ($customerPhone !== '') {
                    $customer = Customer::where('phone', $customerPhone)->first();

                    if ($customer) {
                        if ($customerName !== '') {
                            $customer->update(['name' => $customerName]);
                        }
                    } elseif ($customerName !== '') {
                        $customer = Customer::create([
                            'name' => $customerName,
                            'phone' => $customerPhone,
                        ]);
                    }
                }

                // Validate and calculate coupon discount.
                $coupon = null;
                $discountAmount = 0;

                $couponCode = strtoupper(trim($data['coupon_code'] ?? ''));

                if ($couponCode !== '') {
                    if (! $customer) {
                        throw ValidationException::withMessages([
                            'coupon_code' => 'A customer name and phone number are required to use a coupon.',
                        ]);
                    }

                    $coupon = CustomerCoupon::where('coupon_code', $couponCode)
                        ->lockForUpdate()
                        ->first();

                    if (
                        ! $coupon ||
                        (int) $coupon->customer_id !== (int) $customer->id ||
                        $coupon->used_at ||
                        ($coupon->expires_at && $coupon->expires_at->isPast())
                    ) {
                        throw ValidationException::withMessages([
                            'coupon_code' => 'This coupon is invalid, expired, or already used.',
                        ]);
                    }

                    if ($itemsSubtotal < (float) $coupon->minimum_order_amount) {
                        throw ValidationException::withMessages([
                            'coupon_code' => 'Your order does not meet the minimum amount for this coupon.',
                        ]);
                    }

                    // Check associated promotion status and dates.
                    if ($coupon->promotion_id) {
                        $promotion = Promotion::find($coupon->promotion_id);

                        if (
                            ! $promotion ||
                            ! $promotion->is_active ||
                            ($promotion->starts_at && $promotion->starts_at->isFuture()) ||
                            ($promotion->ends_at && $promotion->ends_at->isPast())
                        ) {
                            throw ValidationException::withMessages([
                                'coupon_code' => 'This promotion is no longer active.',
                            ]);
                        }
                    }

                    if ($coupon->discount_type === 'percentage') {
                        $discountAmount = $itemsSubtotal * ((float) $coupon->discount_value / 100);
                    } elseif (in_array($coupon->discount_type, ['fixed', 'fixed_amount'], true)) {
                        $discountAmount = (float) $coupon->discount_value;
                    } else {
                        throw ValidationException::withMessages([
                            'coupon_code' => 'Unsupported coupon discount type.',
                        ]);
                    }

                    if ($coupon->maximum_discount !== null) {
                        $discountAmount = min(
                            $discountAmount,
                            (float) $coupon->maximum_discount
                        );
                    }

                    $discountAmount = round(
                        min($discountAmount, $itemsSubtotal),
                        2
                    );
                }

                $finalItemsSubtotal = max(0, $itemsSubtotal - $discountAmount);
                $finalTotal = $finalItemsSubtotal + $deliveryFee;

                // Create order.
                $order = Order::create([
                    'customer_id' => $customer?->id,
                    'customer_coupon_id' => $coupon?->id,
                    'order_type' => $orderType,
                    'customer_name' => $data['customer_name'] ?? null,
                    'customer_phone' => $data['customer_phone'] ?? null,
                    'delivery_address' => $data['delivery_address'] ?? null,
                    'order_number' => 'ORD-' . Str::upper(Str::random(10)),
                    'status' => 'pending',
                    'items_subtotal' => $itemsSubtotal,
                    'discount_amount' => $discountAmount,
                    'subtotal' => $finalTotal,
                    'delivery_fee' => $deliveryFee,
                    'payment_method' => $paymentMethod,
                    'payment_status' => 'pending',
                    'payment_reference' => $paymentRef,
                    'payment_proof_path' => $paymentProofPath,
                    'notes' => $data['notes'] ?? null,
                ]);

                $order->items()->createMany($lineItems->all());

                // Mark coupon as used and save redemption history.
                if ($coupon) {
                    $coupon->update([
                        'used_at' => now(),
                    ]);

                    PromotionRedemption::create([
                        'customer_coupon_id' => $coupon->id,
                        'order_id' => $order->id,
                        'discount_amount' => $discountAmount,
                    ]);
                }
                $order->items()->createMany($lineItems->all());

                if ($table && in_array($table->status, ['available', 'reserved'], true)) {
                    $table->update(['status' => 'occupied']);
                }

                return $order;
            });
        } catch (\Throwable $e) {
            if ($paymentProofPath) {
                Storage::disk('public')->delete($paymentProofPath);
                \App\Support\PublicStorageMirror::delete($paymentProofPath);
            }
            throw $e;
        }

        return response()->json($order->load('items.menu'), 201);
    }
    public function availableCoupons(Request $request)
    {
        $data = $request->validate([
            'customer_phone' => ['required', 'string', 'max:40'],
        ]);

        $customer = Customer::where(
            'phone',
            trim($data['customer_phone'])
        )->first();

        if (! $customer) {
            return response()->json([
                'coupons' => [],
            ]);
        }

        $coupons = CustomerCoupon::query()
            ->with('promotion:id,name,description')
            ->where('customer_id', $customer->id)
            ->whereNull('used_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->where(function ($query) {
                $query->whereNull('promotion_id')
                    ->orWhereHas('promotion', function ($promotion) {
                        $promotion->where('is_active', true)
                            ->where(function ($query) {
                                $query->whereNull('starts_at')
                                    ->orWhere('starts_at', '<=', now());
                            })
                            ->where(function ($query) {
                                $query->whereNull('ends_at')
                                    ->orWhere('ends_at', '>=', now());
                            });
                    });
            })
            ->latest()
            ->get();

        return response()->json([
            'coupons' => $coupons->map(function ($coupon) {
                return [
                    'coupon_code' => $coupon->coupon_code,
                    'discount_type' => $coupon->discount_type,
                    'discount_value' => (float) $coupon->discount_value,
                    'minimum_order_amount' => (float) $coupon->minimum_order_amount,
                    'maximum_discount' => $coupon->maximum_discount !== null
                        ? (float) $coupon->maximum_discount
                        : null,
                    'expires_at' => $coupon->expires_at?->toIso8601String(),
                    'promotion_name' => $coupon->promotion?->name ?? 'Customer Reward',
                ];
            })->values(),
        ]);
    }
    public function validateCoupon(Request $request)
    {
        $data = $request->validate([
            'coupon_code' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'items_subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $customer = Customer::where(
            'phone',
            trim($data['customer_phone'])
        )->first();

        if (! $customer) {
            return response()->json([
                'message' => 'Customer not found. Please check your phone number.',
            ], 422);
        }

        $code = strtoupper(trim($data['coupon_code']));

        $coupon = CustomerCoupon::where('coupon_code', $code)
            ->where('customer_id', $customer->id)
            ->first();

        if (
            ! $coupon ||
            $coupon->used_at ||
            ($coupon->expires_at && $coupon->expires_at->isPast())
        ) {
            return response()->json([
                'message' => 'Coupon is invalid, expired, or already used.',
            ], 422);
        }

        if ($coupon->promotion_id) {
            $promotion = Promotion::find($coupon->promotion_id);

            if (
                ! $promotion ||
                ! $promotion->is_active ||
                ($promotion->starts_at && $promotion->starts_at->isFuture()) ||
                ($promotion->ends_at && $promotion->ends_at->isPast())
            ) {
                return response()->json([
                    'message' => 'This promotion is no longer active.',
                ], 422);
            }
        }

        $itemsSubtotal = (float) $data['items_subtotal'];

        if ($itemsSubtotal < (float) $coupon->minimum_order_amount) {
            return response()->json([
                'message' => 'Your order does not meet the minimum amount for this coupon.',
            ], 422);
        }

        if ($coupon->discount_type === 'percentage') {
            $discount = $itemsSubtotal * ((float) $coupon->discount_value / 100);
        } elseif (in_array($coupon->discount_type, ['fixed', 'fixed_amount'], true)) {
            $discount = (float) $coupon->discount_value;
        } else {
            return response()->json([
                'message' => 'Unsupported coupon discount type.',
            ], 422);
        }

        if ($coupon->maximum_discount !== null) {
            $discount = min($discount, (float) $coupon->maximum_discount);
        }

        $discount = round(min($discount, $itemsSubtotal), 2);

        return response()->json([
            'valid' => true,
            'coupon_code' => $coupon->coupon_code,
            'discount_amount' => $discount,
            'message' => 'Coupon applied successfully!',
        ]);
    }
    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        //no current route for orderdetails
        return response()->json($order->load(['table', 'items.menu']));
    }

    public function lookup(Request $request): View
    {
        $orderNumber = strtoupper(trim((string) $request->query('order_number', '')));
        $phone = trim((string) $request->query('phone', ''));
        $order = null;
        $lookupError = null;

        if ($orderNumber !== '') {
            $candidate = Order::with(['table', 'items.menu'])
                ->where('order_number', $orderNumber)
                ->first();

            if (! $candidate) {
                $lookupError = 'No order found with that order number.';
            } elseif (in_array($candidate->order_type, ['delivery', 'pickup'], true) && filled($candidate->customer_phone)) {
                $normalizedInput = preg_replace('/\D+/', '', $phone);
                $normalizedStored = preg_replace('/\D+/', '', (string) $candidate->customer_phone);

                if ($normalizedInput === '' || $normalizedInput !== $normalizedStored) {
                    $lookupError = 'Please enter the matching phone number used when placing this order.';
                } else {
                    $order = $candidate;
                }
            } else {
                $order = $candidate;
            }
        }

        return view('pages.order-lookup', compact('order', 'orderNumber', 'phone', 'lookupError'));
    }

    public function status(Order $order)
    {
        return response()->json([
            'order_number' => $order->order_number,
            'status' => $order->status,
            'order_type' => $order->order_type,
            'payment_status' => $order->payment_status,
            'rejection_reason' => $order->rejection_reason,
            'table_name' => $order->table?->name,
            'updated_at' => $order->updated_at?->toIso8601String(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);
        $data = $request->validate([
            'table_id' => ['nullable', 'exists:tables,id'],
            'order_type' => ['sometimes', 'in:dine_in,pickup,delivery'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'order_number' => ['sometimes', 'required', 'string', 'max:255', 'unique:orders,order_number,' . $order->id],
            'status' => ['sometimes', 'in:pending,in_progress,out_for_delivery,completed,cancelled'],
            'payment_status' => ['sometimes', 'in:pending,verified,rejected_refunded'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
            'subtotal' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);
        $order->update($data);

        return redirect()->route('admin.orders')->with('success', 'Order updated successfully.');
    }

    public function reviewPayment(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);
        $data = $request->validate([
            'action' => ['required', 'in:accept,reject_refund'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['action'] === 'accept') {
            $order->update([
                'payment_status' => 'verified',
                'status' => $order->status === 'pending' ? 'in_progress' : $order->status,
                'rejection_reason' => null,
                'payment_reviewed_at' => now(),
            ]);

            return redirect()->back()->with('success', "Payment verified and order {$order->order_number} accepted.");
        }

        $order->update([
            'payment_status' => 'rejected_refunded',
            'status' => 'cancelled',
            'rejection_reason' => filled($data['rejection_reason'] ?? null)
                ? trim((string) $data['rejection_reason'])
                : 'Payment could not be verified. Refund initiated.',
            'payment_reviewed_at' => now(),
        ]);

        return redirect()->back()->with('success', "Order {$order->order_number} rejected and marked for refund.");
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);
        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,out_for_delivery,completed,cancelled'],
        ]);
        $order->update(['status' => $data['status']]);

        return redirect()->route('admin.orders')->with('success', "Order {$order->order_number} marked as " . str_replace('_', ' ', $data['status']) . '.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        Order::findOrFail($id)->delete();

        return redirect()->route('admin.orders')->with('success', 'Order deleted successfully.');
    }

    private function resourceForm(?Order $record): View
    {
        $resource = 'orders';
        $title = 'Order';
        $fields = $this->formFields();

        return view('admin.crud.form', compact('resource', 'title', 'fields', 'record'));
    }

    private function formFields(): array
    {
        return [
            'order_type' => ['label' => 'Order type', 'type' => 'select', 'options' => ['dine_in' => 'Dine-in', 'pickup' => 'Pickup', 'delivery' => 'Delivery']],
            'table_id' => ['label' => 'Table', 'type' => 'select', 'options' => Table::query()->orderBy('name')->pluck('name', 'id')->all(), 'nullable' => true],
            'customer_name' => ['label' => 'Customer name', 'type' => 'text'],
            'customer_phone' => ['label' => 'Customer phone', 'type' => 'text'],
            'delivery_address' => ['label' => 'Delivery address', 'type' => 'textarea'],
            'payment_status' => ['label' => 'Payment status', 'type' => 'select', 'options' => ['pending' => 'Pending review', 'verified' => 'Verified', 'rejected_refunded' => 'Rejected & Refunded']],
            'payment_reference' => ['label' => 'Payment reference', 'type' => 'text'],
            'status' => ['label' => 'Status', 'type' => 'select', 'options' => ['pending' => 'Pending', 'in_progress' => 'In progress', 'out_for_delivery' => 'Out for delivery', 'completed' => 'Completed', 'cancelled' => 'Cancelled']],
            'rejection_reason' => ['label' => 'Rejection / refund reason', 'type' => 'textarea'],
            'notes' => ['label' => 'Notes', 'type' => 'textarea'],
        ];
    }
}
