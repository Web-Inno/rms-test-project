<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerCoupon;
use App\Models\DeliveryArea;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\PromotionRedemption;
use App\Models\Setting;
use App\Models\Table;
use App\Models\TableSession;
use App\Services\OrderPricingService;
use App\Services\PaymentReceiptService;
use App\Services\StaffNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function edit(int $id): View
    {
        return $this->resourceForm(
            Order::with([
                'table',
                'session.orders',
                'deliveryArea',
                'items.menu',
                'paymentReviewer',
                'cashCollector',
                'receipt',
            ])->findOrFail($id)
        );
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $filterOrderType = (string) $request->query('order_type', '');
        $filterPaymentStatus = (string) $request->query('payment_status', '');
        $filterStatus = (string) $request->query('status', '');
        $sort = (string) $request->query('sort', '');

        $orders = Order::with([
            'table',
            'session',
            'deliveryArea',
            'items.menu',
            'paymentReviewer',
            'cashCollector',
            'receipt',
        ])
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($search) {
                $query->where('order_number', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhere('payment_status', 'like', "%{$search}%")
                    ->orWhere('order_type', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('delivery_area_name', 'like', "%{$search}%")
                    ->orWhereHas('table', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"));
            }))
            ->when(in_array($filterOrderType, ['dine_in', 'delivery', 'pickup'], true), fn (Builder $query) => $query->where('order_type', $filterOrderType))
            ->when(in_array($filterPaymentStatus, ['pending', 'verified', 'rejected_refunded'], true), fn (Builder $query) => $query->where('payment_status', $filterPaymentStatus))
            ->when(in_array($filterStatus, ['pending', 'in_progress', 'out_for_delivery', 'completed', 'cancelled'], true), fn (Builder $query) => $query->where('status', $filterStatus))
            ->when($sort === 'oldest', fn (Builder $query) => $query->orderBy('created_at')->orderBy('id'))
            ->when($sort === 'total_desc', fn (Builder $query) => $query->orderByDesc('subtotal')->orderByDesc('id'))
            ->when($sort === 'total_asc', fn (Builder $query) => $query->orderBy('subtotal')->orderByDesc('id'))
            ->when(! in_array($sort, ['oldest', 'total_desc', 'total_asc'], true), fn (Builder $query) => $query->latest()->orderByDesc('id'))
            ->when(
                in_array($filterOrderType, ['dine_in', 'delivery', 'pickup'], true),
                fn (Builder $query) => $query->where('order_type', $filterOrderType)
            )
            ->when(
                in_array($filterPaymentStatus, ['pending', 'verified', 'rejected_refunded'], true),
                fn (Builder $query) => $query->where('payment_status', $filterPaymentStatus)
            )
            ->when(
                in_array($filterStatus, ['pending', 'in_progress', 'out_for_delivery', 'completed', 'cancelled'], true),
                fn (Builder $query) => $query->where('status', $filterStatus)
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $resource = 'orders';
        $title = 'Order';
        $columns = [
            'order_number' => 'Order',
            'order_type' => 'Customer / Table',
            'items_summary' => 'Items',
            'payment_status' => 'Payment',
            'status' => 'Status',
            'subtotal' => 'Total',
        ];
        $fields = $this->formFields();
        $records = $orders;
        $filters = [
            'order_type' => [
                'label' => 'All Types',
                'value' => $filterOrderType,
                'options' => ['dine_in' => 'Dine-in', 'delivery' => 'Delivery', 'pickup' => 'Pickup'],
            ],
            'payment_status' => [
                'label' => 'All Payments',
                'value' => $filterPaymentStatus,
                'options' => ['pending' => 'Pending / Unpaid', 'verified' => 'Verified / Paid', 'rejected_refunded' => 'Rejected & Refunded'],
            ],
            'status' => [
                'label' => 'All Statuses',
                'value' => $filterStatus,
                'options' => ['pending' => 'Pending', 'in_progress' => 'In progress', 'out_for_delivery' => 'Out for delivery', 'completed' => 'Completed', 'cancelled' => 'Cancelled'],
            ],
            'sort' => [
                'label' => 'Sort: Latest',
                'value' => in_array($sort, ['oldest', 'total_desc', 'total_asc'], true) ? $sort : '',
                'options' => [
                    'oldest' => 'Oldest First',
                    'total_desc' => 'Highest Total',
                    'total_asc' => 'Lowest Total',
                ],
            ],
        ];

        return view('admin.crud.index', compact('resource', 'title', 'columns', 'fields', 'records', 'search', 'filters'));
    }

    /**
     * Display the live kitchen board of paid orders awaiting preparation.
     */
    public function kitchenDisplay(): View
    {
        $orders = Order::with(['table', 'items.menu'])
            ->whereIn('status', ['pending', 'in_progress'])
            ->where('payment_status', 'verified')
            ->oldest('created_at')
            ->get();

        return view('kitchen.kitchen', compact('orders'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        abort_unless(Setting::isStoreOpen(), 422, 'The restaurant is currently closed for new orders.');

        $data = $request->validate([
            'table_token' => ['nullable', 'exists:tables,public_token'],
            'session_join_code' => ['nullable', 'string', 'max:8'],
            'order_type' => ['nullable', 'in:dine_in,pickup,delivery'],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'delivery_area_id' => ['nullable', 'integer'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'in:mmqr,cash'],
            'payment_reference' => ['nullable', 'string', 'digits:6'],
            'payment_proof' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'coupon_code' => ['nullable', 'string', 'max:255'],
        ], [
            'payment_reference.digits' => 'Transaction ID must be the last 6 digits (numbers only).',
        ]);

        $orderType = ! empty($data['table_token'])
            ? 'dine_in'
            : ($data['order_type'] ?? 'pickup');

        $errors = [];

        if ($orderType === 'dine_in' && empty($data['table_token'])) {
            $errors['table_token'] = ['Please scan a table QR code to place a dine-in order.'];
        }

        $deliveryArea = null;
        if ($orderType === 'delivery') {
            if (! Setting::isDeliveryEnabled()) {
                $errors['order_type'] = ['Home delivery is currently disabled.'];
            } else {
                $areaId = $data['delivery_area_id'] ?? null;
                if (blank($areaId)) {
                    $errors['delivery_area_id'] = ['Please select a delivery area.'];
                } else {
                    $deliveryArea = DeliveryArea::query()->find((int) $areaId);
                    if (! $deliveryArea || ! $deliveryArea->is_active) {
                        $errors['delivery_area_id'] = ['The selected delivery area is unavailable. Please choose an active area.'];
                        $deliveryArea = null;
                    }
                }
            }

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
            if (blank($data['payment_reference'] ?? null)) {
                $errors['payment_reference'] = ['Please enter the last 6 digits of your transaction ID.'];
            }
            if (! $request->hasFile('payment_proof')) {
                $errors['payment_proof'] = ['Please upload your MMQR payment screenshot.'];
            }
        }

        $paymentRef = filled($data['payment_reference'] ?? null)
            ? trim((string) $data['payment_reference'])
            : null;

        if (
            $paymentRef !== null &&
            Order::where('payment_reference', $paymentRef)
                ->where('payment_status', '!=', 'rejected_refunded')
                ->exists()
        ) {
            $errors['payment_reference'] = ['This transaction reference ID has already been used for another order.'];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $table = null;
        if (! empty($data['table_token'])) {
            $table = Table::where('public_token', $data['table_token'])->firstOrFail();
            abort_unless(
                in_array($table->status, ['available', 'occupied', 'reserved'], true),
                422,
                'This table cannot accept orders right now.'
            );
        }

        $paymentProofPath = $request->hasFile('payment_proof')
            ? $request->file('payment_proof')->store('payment-proofs', 'public')
            : null;

        if ($paymentProofPath) {
            \App\Support\PublicStorageMirror::sync($paymentProofPath);
        }

        try {
            $order = DB::transaction(function () use (
                $data,
                $table,
                $deliveryArea,
                $orderType,
                $paymentMethod,
                $paymentRef,
                $paymentProofPath
            ) {
                $menus = Menu::query()
                    ->whereIn('id', collect($data['items'])->pluck('menu_id'))
                    ->where('is_available', true)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $selectedMenuIds = collect($data['items'])->pluck('menu_id')->unique();
                abort_if(
                    $selectedMenuIds->diff($menus->keys())->isNotEmpty(),
                    422,
                    'One or more selected menu items are unavailable.'
                );

                $requestedQuantities = collect($data['items'])
                    ->groupBy('menu_id')
                    ->map(fn ($rows) => (int) collect($rows)->sum('quantity'));

                foreach ($requestedQuantities as $menuId => $requestedQty) {
                    $menu = $menus->get((int) $menuId);
                    if ($menu && $menu->stock_quantity !== null && $requestedQty > (int) $menu->stock_quantity) {
                        $message = (int) $menu->stock_quantity <= 0
                            ? "{$menu->name} is currently out of stock."
                            : "Only {$menu->stock_quantity} {$menu->name} left in stock.";
                        abort(422, $message);
                    }
                }

                $lineItems = collect($data['items'])->map(function (array $item) use ($menus) {
                    $menu = $menus->get($item['menu_id']);

                    return [
                        'menu_id' => $menu->id,
                        'quantity' => $item['quantity'],
                        'unit_price' => $menu->price,
                        'notes' => filled($item['notes'] ?? null) ? trim((string) $item['notes']) : null,
                    ];
                });

                $itemsSubtotal = OrderPricingService::calculateItemsSubtotal($lineItems);

                $deliveryFee = '0.00';
                if ($orderType === 'delivery') {
                    $minDeliveryOrder = Setting::minDeliveryOrder();
                    abort_if(
                        $minDeliveryOrder > 0 && (float) $itemsSubtotal < $minDeliveryOrder,
                        422,
                        'Minimum order for delivery is ' . number_format($minDeliveryOrder, 0) . ' MMK.'
                    );
                    $deliveryFee = number_format(Setting::deliveryFee(), 2, '.', '');
                }

                // Find or create a CRM customer using the customer's phone number.
                $customer = null;
                $customerPhone = trim((string) ($data['customer_phone'] ?? ''));
                $customerName = trim((string) ($data['customer_name'] ?? ''));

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

                // Preserve the main branch's table-session joining and creation logic.
                $tableSession = null;
                if ($table && $orderType === 'dine_in') {
                    $lockedTable = Table::where('id', $table->id)->lockForUpdate()->firstOrFail();
                    $activeSession = TableSession::activeForTable($lockedTable->id, true);

                    if ($activeSession) {
                        $providedCode = trim((string) ($data['session_join_code'] ?? ''));
                        if ($providedCode === '' || ! hash_equals($activeSession->join_code, $providedCode)) {
                            throw ValidationException::withMessages([
                                'session_join_code' => ['This table has an active dining session. Enter the 4-digit session code to join.'],
                            ]);
                        }
                        $tableSession = $activeSession;
                    } else {
                        $tableSession = TableSession::create([
                            'table_id' => $lockedTable->id,
                            'join_code' => TableSession::generateJoinCode(),
                            'status' => 'active',
                            'opened_at' => now(),
                        ]);
                        $tableSession->tables()->sync([$lockedTable->id]);
                    }
                }

                // Validate and calculate the coupon discount.
                $coupon = null;
                $discountAmount = '0.00';
                $couponCode = strtoupper(trim((string) ($data['coupon_code'] ?? '')));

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
                        (int) $coupon->customer_id !== (int) $customer->id
                    ) {
                        throw ValidationException::withMessages([
                            'coupon_code' => 'This coupon is invalid, expired, or already used.',
                        ]);
                    }

                    $couponError = $this->resolveCouponEligibilityError($coupon, $tableSession, (float) $itemsSubtotal);
                    if ($couponError !== null) {
                        throw ValidationException::withMessages([
                            'coupon_code' => $couponError,
                        ]);
                    }

                    $discountAmount = OrderPricingService::calculateCouponDiscount($itemsSubtotal, $coupon);
                }

                $pricing = OrderPricingService::calculateTotals(
                    $itemsSubtotal,
                    $discountAmount,
                    $deliveryFee,
                    Setting::isTaxEnabled(),
                    Setting::taxRate(),
                );

                // Create the order with both main-branch and CRM fields.
                $order = Order::create([
                    'table_id' => $table?->id,
                    'table_session_id' => $tableSession?->id,
                    'delivery_area_id' => $orderType === 'delivery' ? $deliveryArea?->id : null,
                    'delivery_area_name' => $orderType === 'delivery' ? $deliveryArea?->name : null,
                    'customer_id' => $customer?->id,
                    'customer_coupon_id' => $coupon?->id,
                    'order_type' => $orderType,
                    'customer_name' => $data['customer_name'] ?? null,
                    'customer_phone' => $data['customer_phone'] ?? null,
                    'delivery_address' => $data['delivery_address'] ?? null,
                    'order_number' => $this->generateShortOrderNumber(),
                    'status' => 'pending',
                    'items_subtotal' => $pricing['items_subtotal'],
                    'discount_amount' => $pricing['discount_amount'],
                    'subtotal' => $pricing['amount_due'],
                    'delivery_fee' => $pricing['delivery_fee'],
                    'tax_rate' => $pricing['tax_rate'],
                    'tax_amount' => $pricing['tax_amount'],
                    'payment_method' => $paymentMethod,
                    'payment_status' => 'pending',
                    'payment_reference' => $paymentRef,
                    'payment_proof_path' => $paymentProofPath,
                    'notes' => $data['notes'] ?? null,
                ]);

                // Create order items once.
                $order->items()->createMany($lineItems->all());

                // Mark the coupon as used and record its redemption.
                if ($coupon) {
                    $coupon->update(['used_at' => now()]);

                    PromotionRedemption::create([
                        'customer_coupon_id' => $coupon->id,
                        'order_id' => $order->id,
                        'discount_amount' => $discountAmount,
                    ]);
                }

                // Preserve stock deduction and low-stock notifications.
                foreach ($requestedQuantities as $menuId => $requestedQty) {
                    $menu = $menus->get((int) $menuId);
                    if ($menu && $menu->stock_quantity !== null) {
                        $menu->decrement('stock_quantity', $requestedQty);
                        $menu->refresh();

                        if ((int) $menu->stock_quantity <= 5) {
                            StaffNotificationService::notifyLowStock($menu, $order->id);
                        }
                    }
                }

                if ($table && in_array($table->status, ['available', 'reserved'], true)) {
                    $table->update(['status' => 'occupied']);
                }

                StaffNotificationService::notifyOrderPlaced($order);

                return $order;
            });
        } catch (\Throwable $e) {
            if ($paymentProofPath) {
                Storage::disk('public')->delete($paymentProofPath);
                \App\Support\PublicStorageMirror::delete($paymentProofPath);
            }
            throw $e;
        }

        $order->load(['items.menu', 'table', 'session']);

        return response()->json(array_merge($order->toArray(), [
            'table_name' => $order->table?->name,
            'session_join_code' => $order->session?->join_code,
        ]), 201);
    }

    /**
     * Return available coupons for a customer identified by phone number.
     */
    public function availableCoupons(Request $request)
    {
        $data = $request->validate([
            'customer_phone' => ['required', 'string', 'max:40'],
        ]);

        $customer = Customer::where('phone', trim($data['customer_phone']))->first();

        if (! $customer) {
            return response()->json(['coupons' => []]);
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
                    'promotion_name' => $coupon->promotion?->name ?? ($coupon->reservation_id ? 'Reservation Meal Voucher' : 'Customer Reward'),
                    'reservation_restricted' => $coupon->reservation_id !== null || $coupon->table_session_id !== null,
                ];
            })->values(),
        ]);
    }

    /**
     * Validate a coupon before checkout.
     */
    public function validateCoupon(Request $request)
    {
        $data = $request->validate([
            'coupon_code' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'items_subtotal' => ['required', 'numeric', 'min:0'],
            'table_token' => ['nullable', 'exists:tables,public_token'],
            'session_join_code' => ['nullable', 'string', 'max:8'],
        ]);

        $customer = Customer::where('phone', trim($data['customer_phone']))->first();

        if (! $customer) {
            return response()->json([
                'message' => 'Customer not found. Please check your phone number.',
            ], 422);
        }

        $code = strtoupper(trim($data['coupon_code']));
        $coupon = CustomerCoupon::where('coupon_code', $code)
            ->where('customer_id', $customer->id)
            ->first();

        if (! $coupon) {
            return response()->json([
                'message' => 'Coupon is invalid, expired, or already used.',
            ], 422);
        }

        $tableSession = null;
        if (! empty($data['table_token'])) {
            $table = Table::where('public_token', $data['table_token'])->first();
            if ($table) {
                $candidateSession = TableSession::activeForTable($table->id);
                $providedCode = trim((string) ($data['session_join_code'] ?? ''));
                if ($candidateSession && $providedCode !== '' && hash_equals($candidateSession->join_code, $providedCode)) {
                    $tableSession = $candidateSession;
                }
            }
        }

        $itemsSubtotal = (float) $data['items_subtotal'];
        $couponError = $this->resolveCouponEligibilityError($coupon, $tableSession, $itemsSubtotal);
        if ($couponError !== null) {
            return response()->json([
                'message' => $couponError,
            ], 422);
        }

        $discount = (float) OrderPricingService::calculateCouponDiscount($itemsSubtotal, $coupon);

        return response()->json([
            'valid' => true,
            'coupon_code' => $coupon->coupon_code,
            'discount_amount' => $discount,
            'message' => 'Coupon applied successfully!',
        ]);
    }

    private function resolveCouponEligibilityError(
        CustomerCoupon $coupon,
        ?TableSession $tableSession,
        float $itemsSubtotal
    ): ?string {
        if ($coupon->used_at || ($coupon->expires_at && $coupon->expires_at->isPast())) {
            return 'This coupon is invalid, expired, or already used.';
        }

        if ($itemsSubtotal < (float) $coupon->minimum_order_amount) {
            return 'Your order does not meet the minimum amount for this coupon.';
        }

        if ($coupon->promotion_id) {
            $promotion = Promotion::find($coupon->promotion_id);

            if (
                ! $promotion ||
                ! $promotion->is_active ||
                ($promotion->starts_at && $promotion->starts_at->isFuture()) ||
                ($promotion->ends_at && $promotion->ends_at->isPast())
            ) {
                return 'This promotion is no longer active.';
            }
        }

        if ($coupon->reservation_id !== null) {
            if (! $tableSession || (int) $tableSession->reservation_id !== (int) $coupon->reservation_id) {
                return 'This voucher is only valid for the dine-in table session linked to its reservation.';
            }

            $reservation = $coupon->reservation;
            if (
                ! $reservation ||
                ! in_array($reservation->status, [
                    \App\Models\Reservation::STATUS_CONFIRMED,
                    \App\Models\Reservation::STATUS_SEATED,
                    \App\Models\Reservation::STATUS_COMPLETED,
                ], true)
            ) {
                return 'The reservation for this voucher is not active.';
            }
        }

        if ($coupon->table_session_id !== null) {
            if (! $tableSession || (int) $tableSession->id !== (int) $coupon->table_session_id) {
                return 'This voucher is restricted to a specific dining session.';
            }
        }

        if (! in_array($coupon->discount_type, ['percentage', 'fixed', 'fixed_amount'], true)) {
            return 'Unsupported coupon discount type.';
        }

        return null;
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        return response()->json($order->load(['table', 'items.menu']));
    }

    public function lookup(Request $request): View
    {
        $orderNumber = strtoupper(trim((string) $request->query('order_number', '')));
        $phone = trim((string) $request->query('phone', ''));
        $order = null;
        $lookupError = null;

        if ($orderNumber !== '') {
            $candidate = Order::with(['table', 'items.menu', 'receipt'])
                ->where('order_number', $orderNumber)
                ->first();

            if (! $candidate) {
                $lookupError = 'No order found with that order number.';
            } elseif (
                in_array($candidate->order_type, ['delivery', 'pickup'], true) &&
                filled($candidate->customer_phone)
            ) {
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
            'session_join_code' => $order->session?->join_code,
            'items_subtotal' => (float) $order->items_subtotal,
            'discount_amount' => (float) $order->discount_amount,
            'delivery_fee' => (float) $order->delivery_fee,
            'tax_rate' => (float) $order->tax_rate,
            'tax_amount' => (float) $order->tax_amount,
            'subtotal' => (float) $order->subtotal,
            'receipt_number' => $order->receipt?->receipt_number,
            'updated_at' => $order->updated_at?->toIso8601String(),
        ]);
    }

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
            'delivery_area_id' => ['nullable', 'integer'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'order_number' => ['sometimes', 'required', 'string', 'max:255', 'unique:orders,order_number,' . $order->id],
            'status' => ['sometimes', 'in:pending,in_progress,out_for_delivery,completed,cancelled'],
            'payment_status' => ['sometimes', 'in:pending,verified,rejected_refunded'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
            'subtotal' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            DB::transaction(function () use ($id, $data) {
                $locked = Order::query()->whereKey($id)->lockForUpdate()->firstOrFail();

                $targetPaymentStatus = $data['payment_status'] ?? $locked->payment_status;
                $targetStatus = $data['status'] ?? $locked->status;

                if ($targetPaymentStatus === 'rejected_refunded' && ! array_key_exists('status', $data)) {
                    $targetStatus = 'cancelled';
                    $data['status'] = 'cancelled';
                }

                $advancingKitchen = in_array($targetStatus, ['in_progress', 'out_for_delivery', 'completed'], true);
                if ($advancingKitchen && $targetPaymentStatus !== 'verified') {
                    throw ValidationException::withMessages([
                        'status' => 'Verify or collect payment before accepting or preparing this order.',
                    ]);
                }

                if ($targetPaymentStatus === 'verified' && $locked->payment_status !== 'verified') {
                    $data['payment_reviewed_at'] = $locked->payment_reviewed_at ?? now();
                    $data['payment_reviewed_by'] = $locked->payment_reviewed_by ?? Auth::id();
                    $data['rejection_reason'] = null;
                } elseif ($targetPaymentStatus === 'rejected_refunded' && $locked->payment_status !== 'rejected_refunded') {
                    $data['payment_reviewed_at'] = now();
                    $data['payment_reviewed_by'] = Auth::id();
                }

                $wasCancelled = $locked->status === 'cancelled';
                $locked->update($data);

                if ($targetPaymentStatus === 'verified' && $targetStatus !== 'cancelled') {
                    PaymentReceiptService::issueForVerifiedOrder($locked, Auth::id());
                }

                if ($locked->stock_restored_at === null && ($targetStatus === 'cancelled' || $targetPaymentStatus === 'rejected_refunded')) {
                    $this->restoreOrderStock($locked);
                }

                if (! $wasCancelled && $targetStatus === 'cancelled') {
                    StaffNotificationService::notifyOrderCancelled($locked);
                }
            });
        } catch (ValidationException $exception) {
            return redirect()->back()->withInput()->withErrors($exception->errors());
        }
        // Validate state transitions before saving the update.
        $nextStatus = $data['status'] ?? $order->status;
        $nextPaymentStatus = $data['payment_status'] ?? $order->payment_status;

        if ($order->status === 'cancelled' && $nextStatus !== 'cancelled') {
            throw ValidationException::withMessages([
                'status' => 'Cancelled orders cannot be reopened.',
            ]);
        }

        if ($order->payment_status === 'rejected_refunded' && $nextPaymentStatus !== 'rejected_refunded') {
            throw ValidationException::withMessages([
                'payment_status' => 'Rejected and refunded orders cannot be reactivated.',
            ]);
        }

        $order->update($data);

        return redirect()->route('admin.orders')->with('success', 'Order updated successfully.');
    }

    public function reviewPayment(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:accept,reject_refund'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $order = DB::transaction(function () use ($id, $data) {
            $order = Order::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($order->status === 'cancelled', 422, 'Cannot review payment for a cancelled order.');
            abort_if($order->payment_method === 'cash', 422, 'Use cash collection for cash orders.');

            if ($data['action'] === 'accept') {
                $order->update([
                    'payment_status' => 'verified',
                    'status' => $order->status === 'pending' ? 'in_progress' : $order->status,
                    'rejection_reason' => null,
                    'payment_reviewed_at' => now(),
                    'payment_reviewed_by' => Auth::id(),
                ]);

                PaymentReceiptService::issueForVerifiedOrder($order, Auth::id());

                StaffNotificationService::notifyPaymentApproved($order);

                return $order;
            }

            $order->update([
                'payment_status' => 'rejected_refunded',
                'status' => 'cancelled',
                'rejection_reason' => filled($data['rejection_reason'] ?? null)
                    ? trim((string) $data['rejection_reason'])
                    : 'Payment could not be verified. Refund initiated.',
                'payment_reviewed_at' => now(),
                'payment_reviewed_by' => Auth::id(),
            ]);

            if ($order->stock_restored_at === null) {
                $this->restoreOrderStock($order);
            }

            StaffNotificationService::notifyPaymentRejected($order);

            return $order;
        });

        if ($data['action'] === 'accept') {
            return redirect()->back()->with('success', "Payment verified and order {$order->order_number} accepted.");
        }

        return redirect()->back()->with('success', "Order {$order->order_number} rejected and marked for refund.");
    }

    public function collectCash(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'collection_point' => ['nullable', 'in:counter,table'],
        ]);

        $point = $data['collection_point'] ?? 'counter';

        $order = DB::transaction(function () use ($id, $point) {
            $order = Order::query()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($order->payment_method !== 'cash', 422, 'Cash collection only applies to cash orders.');
            abort_if($order->status === 'cancelled', 422, 'Cannot collect cash for a cancelled order.');
            abort_if($order->payment_status === 'verified', 422, 'Cash has already been collected for this order.');

            $order->update([
                'payment_status' => 'verified',
                'cash_collected_by' => Auth::id(),
                'cash_collected_at' => now(),
                'cash_collection_point' => $point,
            ]);

            PaymentReceiptService::issueForVerifiedOrder($order, Auth::id(), $point);

            return $order;
        });

        return redirect()->back()->with('success', "Cash collected ({$point}) for order {$order->order_number}.");
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,out_for_delivery,completed,cancelled'],
        ]);

        try {
            $order = DB::transaction(function () use ($id, $data) {
                $order = Order::query()->whereKey($id)->lockForUpdate()->firstOrFail();

                if ($order->status === 'cancelled' && $data['status'] !== 'cancelled') {
                    throw ValidationException::withMessages([
                        'status' => 'Cancelled orders cannot be reopened.',
                    ]);
                }

                if (
                    $order->payment_status === 'rejected_refunded' &&
                    $data['status'] !== 'cancelled'
                ) {
                    throw ValidationException::withMessages([
                        'status' => 'Rejected and refunded orders cannot be reactivated.',
                    ]);
                }

                $advancingKitchen = in_array(
                    $data['status'],
                    ['in_progress', 'out_for_delivery', 'completed'],
                    true
                );

                if ($advancingKitchen && $order->payment_status !== 'verified') {
                    throw ValidationException::withMessages([
                        'status' => 'Verify or collect payment before accepting or preparing this order.',
                    ]);
                }

                $wasCancelled = $order->status === 'cancelled';
                $order->update(['status' => $data['status']]);

                if ($order->stock_restored_at === null && $data['status'] === 'cancelled') {
                    $this->restoreOrderStock($order);
                }

                if (! $wasCancelled && $data['status'] === 'cancelled') {
                    StaffNotificationService::notifyOrderCancelled($order);
                }

                return $order;
            });
        } catch (ValidationException $exception) {
            return redirect()->back()->withErrors($exception->errors());
        }

        return redirect()->route('admin.orders')->with(
            'success',
            "Order {$order->order_number} marked as " . str_replace('_', ' ', $data['status']) . '.'
        );
    }

    public function adminReceipt(int $id): View
    {
        $order = Order::with(['table', 'receipt.issuer'])->findOrFail($id);
        abort_unless($order->receipt !== null, 404, 'No verified payment receipt exists for this order.');

        return view('orders.receipt', [
            'order' => $order,
            'receipt' => $order->receipt,
            'backUrl' => route('admin.orders.edit', $order->id),
            'isAdmin' => true,
        ]);
    }

    public function customerReceipt(Request $request, Order $order): View
    {
        $order->loadMissing(['table', 'receipt.issuer']);
        abort_unless($order->receipt !== null, 404, 'No verified payment receipt exists for this order.');

        if (
            in_array($order->order_type, ['delivery', 'pickup'], true) &&
            filled($order->customer_phone)
        ) {
            $normalizedInput = preg_replace('/\D+/', '', (string) $request->query('phone', ''));
            $normalizedStored = preg_replace('/\D+/', '', (string) $order->customer_phone);

            abort_unless(
                $normalizedInput !== '' && $normalizedInput === $normalizedStored,
                403,
                'A matching phone number is required to view this receipt.'
            );
        }

        return view('orders.receipt', [
            'order' => $order,
            'receipt' => $order->receipt,
            'backUrl' => route('orders.lookup', array_filter([
                'order_number' => $order->order_number,
                'phone' => $request->query('phone'),
            ])),
            'isAdmin' => false,
        ]);
    }

    private function generateShortOrderNumber(): string
    {
        do {
            $code = 'ORD-' . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        } while (Order::where('order_number', $code)->exists());

        return $code;
    }

    private function restoreOrderStock(Order $order): void
    {
        if ($order->stock_restored_at !== null) {
            return;
        }

        $order->loadMissing('items.menu');

        foreach ($order->items as $item) {
            if ($item->menu && $item->menu->stock_quantity !== null) {
                $item->menu->increment('stock_quantity', (int) $item->quantity);
            }
        }

        $order->forceFill(['stock_restored_at' => now()])->save();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): RedirectResponse
    {
        $order = Order::findOrFail($id);
        if ($order->payment_proof_path) {
            Storage::disk('public')->delete($order->payment_proof_path);
            \App\Support\PublicStorageMirror::delete($order->payment_proof_path);
        }
        $order->delete();

        return redirect()->route('admin.orders')->with('success', 'Order deleted successfully.');
    }

    public function batchDestroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $orders = Order::whereIn('id', $data['ids'])->get();
        foreach ($orders as $order) {
            if ($order->payment_proof_path) {
                Storage::disk('public')->delete($order->payment_proof_path);
                \App\Support\PublicStorageMirror::delete($order->payment_proof_path);
            }
            $order->delete();
        }

        return redirect()->route('admin.orders')->with('success', $orders->count().' order(s) deleted successfully.');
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
