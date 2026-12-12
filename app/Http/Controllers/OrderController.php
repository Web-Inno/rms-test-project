<?php

namespace App\Http\Controllers;

use App\Models\DeliveryArea;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Table;
use App\Models\TableSession;
use App\Services\StaffNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function edit(int $id): View
    {
        return $this->resourceForm(
            Order::with(['table', 'session.orders', 'deliveryArea', 'items.menu', 'paymentReviewer', 'cashCollector'])->findOrFail($id)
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

        $orders = Order::with(['table', 'session', 'deliveryArea', 'items.menu', 'paymentReviewer', 'cashCollector'])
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
            'payment_reference' => ['nullable', 'string', 'min:6', 'max:120', 'regex:/^[0-9]+$/'],
            'payment_proof' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'payment_reference.min' => 'Transaction ID must be at least 6 digits.',
            'payment_reference.regex' => 'Transaction ID must contain numbers only.',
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
            $order = DB::transaction(function () use ($data, $table, $deliveryArea, $orderType, $paymentMethod, $paymentRef, $paymentProofPath) {
                $menus = Menu::query()
                    ->whereIn('id', collect($data['items'])->pluck('menu_id'))
                    ->where('is_available', true)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
                $selectedMenuIds = collect($data['items'])->pluck('menu_id')->unique();
                abort_if($selectedMenuIds->diff($menus->keys())->isNotEmpty(), 422, 'One or more selected menu items are unavailable.');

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
                $itemsSubtotal = $lineItems->sum(fn (array $item) => (float) $item['unit_price'] * $item['quantity']);

                $deliveryFee = 0.0;
                if ($orderType === 'delivery') {
                    $minDeliveryOrder = Setting::minDeliveryOrder();
                    abort_if(
                        $minDeliveryOrder > 0 && $itemsSubtotal < $minDeliveryOrder,
                        422,
                        'Minimum order for delivery is '.number_format($minDeliveryOrder, 0).' MMK.'
                    );
                    $deliveryFee = Setting::deliveryFee();
                }

                $tableSession = null;
                if ($table && $orderType === 'dine_in') {
                    $lockedTable = Table::where('id', $table->id)->lockForUpdate()->firstOrFail();
                    $activeSession = TableSession::where('table_id', $lockedTable->id)
                        ->where('status', 'active')
                        ->lockForUpdate()
                        ->latest('id')
                        ->first();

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
                    }
                }

                $order = Order::create([
                    'table_id' => $table?->id,
                    'table_session_id' => $tableSession?->id,
                    'delivery_area_id' => $orderType === 'delivery' ? $deliveryArea?->id : null,
                    'delivery_area_name' => $orderType === 'delivery' ? $deliveryArea?->name : null,
                    'order_type' => $orderType,
                    'customer_name' => $data['customer_name'] ?? null,
                    'customer_phone' => $data['customer_phone'] ?? null,
                    'delivery_address' => $data['delivery_address'] ?? null,
                    'order_number' => $this->generateShortOrderNumber(),
                    'status' => 'pending',
                    'subtotal' => $itemsSubtotal + $deliveryFee,
                    'delivery_fee' => $deliveryFee,
                    'payment_method' => $paymentMethod,
                    'payment_status' => 'pending',
                    'payment_reference' => $paymentRef,
                    'payment_proof_path' => $paymentProofPath,
                    'notes' => $data['notes'] ?? null,
                ]);
                $order->items()->createMany($lineItems->all());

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
            'session_join_code' => $order->session?->join_code,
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
            'delivery_area_id' => ['nullable', 'integer'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'order_number' => ['sometimes', 'required', 'string', 'max:255', 'unique:orders,order_number,'.$order->id],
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
            $advancingKitchen = in_array($data['status'], ['in_progress', 'out_for_delivery', 'completed'], true);
            if ($advancingKitchen && $order->payment_status !== 'verified') {
                throw ValidationException::withMessages(['status' => 'Verify or collect payment before accepting or preparing this order.']);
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

        return redirect()->route('admin.orders')->with('success', "Order {$order->order_number} marked as ".str_replace('_', ' ', $data['status']).'.');
    }

    private function generateShortOrderNumber(): string
    {
        do {
            $code = 'ORD-'.str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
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
