<?php

namespace Tests\Feature;

use App\Models\DeliveryArea;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeliveryAndPaymentQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_customer_can_place_delivery_order_with_mmqr_payment_proof(): void
    {
        Storage::fake('public');
        $area = DeliveryArea::create(['name' => 'Sanchaung Township', 'is_active' => true]);
        $menu = Menu::create(['name' => 'Mohinga', 'price' => 4.50, 'is_available' => true]);
        $proof = UploadedFile::fake()->image('slip.png', 400, 600);

        $response = $this->post(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Su Su',
            'customer_phone' => '09123456789',
            'delivery_area_id' => $area->id,
            'delivery_address' => 'No. 12, Pyay Road, Yangon',
            'payment_method' => 'mmqr',
            'payment_reference' => '998877',
            'payment_proof' => $proof,
            'notes' => 'Allergy Alert, No Cutlery',
            'items' => [
                ['menu_id' => $menu->id, 'quantity' => 2, 'notes' => 'Spice: Extra Spicy | No Peanuts'],
            ],
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('order_type', 'delivery')
            ->assertJsonPath('customer_name', 'Su Su')
            ->assertJsonPath('payment_status', 'pending')
            ->assertJsonPath('subtotal', '9.00');

        $order = Order::firstOrFail();
        $this->assertNotNull($order->payment_proof_path);
        Storage::disk('public')->assertExists($order->payment_proof_path);
        $this->assertSame('Allergy Alert, No Cutlery', $order->notes);
        $this->assertSame('Spice: Extra Spicy | No Peanuts', $order->items()->firstOrFail()->notes);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.orders'))->assertOk()->assertSee('Spice: Extra Spicy | No Peanuts');
        $this->actingAs($admin)->get(route('admin.orders.edit', $order->id))->assertOk()->assertSee('Spice: Extra Spicy | No Peanuts');
    }

    public function test_delivery_order_requires_address_and_mmqr_proof_or_reference(): void
    {
        $menu = Menu::create(['name' => 'Shan Noodles', 'price' => 5.00, 'is_available' => true]);

        $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Kyaw Kyaw',
            'customer_phone' => '09111222333',
            'payment_method' => 'mmqr',
            'items' => [
                ['menu_id' => $menu->id, 'quantity' => 1],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['delivery_address', 'payment_proof']);
    }

    public function test_admin_can_verify_and_accept_or_reject_and_refund_order_payment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $acceptedOrder = Order::create([
            'order_type' => 'delivery',
            'customer_name' => 'Mya Mya',
            'customer_phone' => '09444555666',
            'delivery_address' => 'Insein Township',
            'order_number' => 'ORD-ACCEPT123',
            'status' => 'pending',
            'subtotal' => 15.00,
            'payment_method' => 'mmqr',
            'payment_status' => 'pending',
            'payment_reference' => 'MMQR12345',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.payment.review', $acceptedOrder->id), [
                'action' => 'accept',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $acceptedOrder->id,
            'payment_status' => 'verified',
            'status' => 'in_progress',
        ]);

        $rejectedOrder = Order::create([
            'order_type' => 'delivery',
            'customer_name' => 'Hla Hla',
            'customer_phone' => '09777888999',
            'delivery_address' => 'Sanchaung Township',
            'order_number' => 'ORD-REJECT123',
            'status' => 'pending',
            'subtotal' => 20.00,
            'payment_method' => 'mmqr',
            'payment_status' => 'pending',
            'payment_reference' => 'BADREF',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.payment.review', $rejectedOrder->id), [
                'action' => 'reject_refund',
                'rejection_reason' => 'Amount did not match.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $rejectedOrder->id,
            'payment_status' => 'rejected_refunded',
            'status' => 'cancelled',
            'rejection_reason' => 'Amount did not match.',
        ]);

        $this->getJson(route('orders.status', $rejectedOrder->order_number))
            ->assertOk()
            ->assertJsonPath('status', 'cancelled')
            ->assertJsonPath('payment_status', 'rejected_refunded')
            ->assertJsonPath('rejection_reason', 'Amount did not match.');
    }

    public function test_admin_can_view_and_update_payment_qr_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.payment-qr'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.payment-qr'))
            ->assertOk()
            ->assertSee('Payment QR Code');

        $newQr = UploadedFile::fake()->image('new-mmqr.png', 500, 500);

        $this->actingAs($admin)
            ->post(route('admin.payment-qr.update'), [
                'qr_image' => $newQr,
            ])
            ->assertRedirect(route('admin.payment-qr'));

        $storedPath = Setting::getValue(Setting::PAYMENT_QR_KEY);
        $this->assertNotNull($storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $this->actingAs($admin)
            ->post(route('admin.settings.payments.wallet.update'), [
                'payment_wallet_phone' => '09-777888999',
                'payment_wallet_account_name' => 'RestoMenu Pay',
            ])
            ->assertRedirect(route('admin.settings.payments'));

        $this->get('/')
            ->assertOk()
            ->assertSee('09-777888999')
            ->assertSee('RestoMenu Pay');
    }

    public function test_unverified_pending_orders_are_excluded_from_revenue_reports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Order::create([
            'order_number' => 'ORD-UNVERIFIED1',
            'status' => 'pending',
            'payment_status' => 'pending',
            'subtotal' => 100.00,
        ]);
        Order::create([
            'order_number' => 'ORD-VERIFIED1',
            'status' => 'in_progress',
            'payment_status' => 'verified',
            'subtotal' => 25.00,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('25 MMK')
            ->assertDontSee('125 MMK');
    }

    public function test_store_closed_and_delivery_fee_and_min_order_are_enforced(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $area = DeliveryArea::create(['name' => 'Yangon Central', 'is_active' => true]);
        $menu = Menu::create(['name' => 'Fried Rice', 'price' => 5.00, 'is_available' => true]);

        $this->actingAs($admin)
            ->post(route('admin.store-settings.update'), [
                'store_is_open' => '0',
                'delivery_fee' => '2.50',
                'min_delivery_order' => '10.00',
            ])
            ->assertRedirect(route('admin.payment-qr'));

        $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Test User',
            'customer_phone' => '0912345',
            'delivery_address' => 'Yangon',
            'payment_method' => 'mmqr',
            'payment_reference' => '11223344',
            'items' => [['menu_id' => $menu->id, 'quantity' => 3]],
        ])->assertUnprocessable();

        Setting::setValue(Setting::STORE_OPEN_KEY, '1');

        // Below minimum delivery order ($5.00 < $10.00)
        $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Test User',
            'customer_phone' => '0912345',
            'delivery_area_id' => $area->id,
            'delivery_address' => 'Yangon',
            'payment_method' => 'mmqr',
            'payment_reference' => '22334455',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertUnprocessable();

        // Valid delivery order ($10.00 items + $2.50 fee = $12.50)
        $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Test User',
            'customer_phone' => '0912345',
            'delivery_area_id' => $area->id,
            'delivery_address' => 'Yangon',
            'payment_method' => 'mmqr',
            'payment_reference' => '33445566',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertCreated()
            ->assertJsonPath('delivery_fee', '2.50')
            ->assertJsonPath('subtotal', '12.50');

        // Duplicate payment reference is rejected
        $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Test User 2',
            'customer_phone' => '0912345',
            'delivery_area_id' => $area->id,
            'delivery_address' => 'Yangon',
            'payment_method' => 'mmqr',
            'payment_reference' => '33445566',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['payment_reference']);

        // Non-numeric characters or too-short transaction ID are rejected
        $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Test User 3',
            'customer_phone' => '0912345',
            'delivery_area_id' => $area->id,
            'delivery_address' => 'Yangon',
            'payment_method' => 'mmqr',
            'payment_reference' => 'TXN123456',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['payment_reference']);

        $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Test User 4',
            'customer_phone' => '0912345',
            'delivery_area_id' => $area->id,
            'delivery_address' => 'Yangon',
            'payment_method' => 'mmqr',
            'payment_reference' => '12345',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['payment_reference']);
    }

    public function test_public_order_lookup_and_out_for_delivery_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::create([
            'order_type' => 'delivery',
            'customer_name' => 'Ko Ko',
            'customer_phone' => '09999888777',
            'delivery_address' => 'Hlaing Township',
            'order_number' => 'ORD-LOOKUP1',
            'status' => 'in_progress',
            'payment_status' => 'verified',
            'subtotal' => 18.00,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order->id), ['status' => 'out_for_delivery'])
            ->assertRedirect(route('admin.orders'));

        $this->get(route('orders.lookup', ['order_number' => 'ORD-LOOKUP1', 'phone' => '09000000000']))
            ->assertOk()
            ->assertSee('Please enter the matching phone number');

        $this->get(route('orders.lookup', ['order_number' => 'ORD-LOOKUP1', 'phone' => '09999888777']))
            ->assertOk()
            ->assertSee('ORD-LOOKUP1')
            ->assertSee('Out for delivery');
    }

    public function test_dine_in_qr_cash_order_marks_table_occupied_and_blocks_remote_dine_in(): void
    {
        $menu = Menu::create(['name' => 'Green Tea', 'price' => 2.00, 'is_available' => true]);
        $table = \App\Models\Table::create(['name' => 'T5', 'capacity' => 4, 'status' => 'available']);

        // Remote dine-in without table_token is rejected
        $this->postJson(route('orders.store'), [
            'order_type' => 'dine_in',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['table_token']);

        // Table QR cash order succeeds and marks table occupied
        $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'order_type' => 'dine_in',
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertCreated()
            ->assertJsonPath('payment_method', 'cash')
            ->assertJsonPath('subtotal', '4.00');

        $this->assertDatabaseHas('tables', ['id' => $table->id, 'status' => 'occupied']);
    }
}
