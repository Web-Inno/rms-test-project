<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\PaymentReceipt;
use App\Models\Setting;
use App\Models\Table;
use App\Models\User;
use App\Services\PaymentReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class PaymentReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function createMenu(float $price = 4000.00): Menu
    {
        return Menu::create([
            'name' => 'Receipt Dish ' . uniqid(),
            'description' => 'Test',
            'price' => $price,
            'category' => 'Mains',
            'is_available' => true,
            'stock_quantity' => 50,
        ]);
    }

    public function test_unverified_order_cannot_receive_payment_receipt(): void
    {
        $menu = $this->createMenu(4000);

        $this->postJson(route('orders.store'), [
            'order_type' => 'pickup',
            'customer_name' => 'Kyaw Kyaw',
            'customer_phone' => '09111222333',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $order = Order::firstOrFail();
        $this->assertNull($order->receipt);

        $this->get(route('orders.receipt', ['order' => $order->order_number, 'phone' => '09111222333']))
            ->assertNotFound();

        $this->expectException(InvalidArgumentException::class);
        PaymentReceiptService::issueForVerifiedOrder($order);
    }

    public function test_collecting_cash_issues_immutable_receipt_with_tax_snapshot(): void
    {
        $admin = $this->createAdmin();
        $table = Table::create([
            'name' => 'T1',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
        ]);
        $menu = $this->createMenu(5000);

        Setting::setValue(Setting::TAX_ENABLED_KEY, '1');
        Setting::setValue(Setting::TAX_RATE_KEY, '5.00');

        $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertCreated();

        $order = Order::firstOrFail();
        $this->assertDatabaseCount('payment_receipts', 0);

        $this->actingAs($admin)
            ->patch(route('admin.orders.collect-cash', $order->id), [
                'collection_point' => 'table',
            ])
            ->assertRedirect();

        $order->refresh();
        $receipt = $order->receipt;
        $this->assertNotNull($receipt);
        $this->assertStringStartsWith('RCP-', $receipt->receipt_number);
        $this->assertSame('cash', $receipt->payment_method);
        $this->assertSame('table', $receipt->collection_point);
        $this->assertSame($admin->id, $receipt->issued_by);
        $this->assertSame('10000.00', (string) $receipt->items_subtotal);
        $this->assertSame('5.00', (string) $receipt->tax_rate);
        $this->assertSame('500.00', (string) $receipt->tax_amount);
        $this->assertSame('10500.00', (string) $receipt->total_paid);
        $this->assertCount(1, $receipt->items_snapshot);

        // Idempotent: re-issuing returns the same receipt without duplicating
        $second = PaymentReceiptService::issueForVerifiedOrder($order, $admin->id);
        $this->assertSame($receipt->id, $second->id);
        $this->assertDatabaseCount('payment_receipts', 1);

        // Dine-in customer and admin can view printable receipt
        $this->get(route('orders.receipt', ['order' => $order->order_number]))
            ->assertOk()
            ->assertSee($receipt->receipt_number);

        $this->actingAs($admin)
            ->get(route('admin.orders.receipt', $order->id))
            ->assertOk()
            ->assertSee($receipt->receipt_number);
    }

    public function test_mmqr_accept_issues_receipt_and_reject_does_not_and_phone_is_checked(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $menu = $this->createMenu(6000);

        // 1) Accepted MMQR pickup order
        $this->postJson(route('orders.store'), [
            'order_type' => 'pickup',
            'customer_name' => 'Mya Mya',
            'customer_phone' => '09777888999',
            'payment_method' => 'mmqr',
            'payment_reference' => '654321',
            'payment_proof' => UploadedFile::fake()->image('mmqr.png'),
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $acceptedOrder = Order::where('payment_reference', '654321')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.orders.payment.review', $acceptedOrder->id), [
                'action' => 'accept',
            ])
            ->assertRedirect();

        $acceptedOrder->refresh();
        $this->assertNotNull($acceptedOrder->receipt);
        $this->assertSame('mmqr', $acceptedOrder->receipt->payment_method);
        $this->assertSame('654321', $acceptedOrder->receipt->payment_reference);
        $this->assertSame('6000.00', (string) $acceptedOrder->receipt->total_paid);

        // Customer receipt requires matching phone for pickup/delivery
        $this->get(route('orders.receipt', ['order' => $acceptedOrder->order_number]))
            ->assertForbidden();
        $this->get(route('orders.receipt', ['order' => $acceptedOrder->order_number, 'phone' => '09777888999']))
            ->assertOk()
            ->assertSee($acceptedOrder->receipt->receipt_number);

        // Non-admin cannot view admin receipt
        $customerUser = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customerUser)
            ->get(route('admin.orders.receipt', $acceptedOrder->id))
            ->assertForbidden();

        // 2) Rejected MMQR order does not get a receipt
        $this->postJson(route('orders.store'), [
            'order_type' => 'pickup',
            'customer_name' => 'Aye Aye',
            'customer_phone' => '09555444333',
            'payment_method' => 'mmqr',
            'payment_reference' => '112233',
            'payment_proof' => UploadedFile::fake()->image('mmqr2.png'),
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $rejectedOrder = Order::where('payment_reference', '112233')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.orders.payment.review', $rejectedOrder->id), [
                'action' => 'reject_refund',
                'rejection_reason' => 'Invalid slip',
            ])
            ->assertRedirect();

        $this->assertNull($rejectedOrder->fresh()->receipt);
        $this->assertSame(1, PaymentReceipt::count());
    }
}
