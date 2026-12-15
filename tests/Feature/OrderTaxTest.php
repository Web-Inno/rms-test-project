<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerCoupon;
use App\Models\DeliveryArea;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderTaxTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function createMenu(float $price = 5000.00): Menu
    {
        return Menu::create([
            'name' => 'Test Dish ' . uniqid(),
            'description' => 'Tasty dish',
            'price' => $price,
            'category' => 'Mains',
            'is_available' => true,
            'stock_quantity' => 50,
        ]);
    }

    public function test_order_pricing_service_uses_half_up_rounding(): void
    {
        // 100.10 * 5% = 5.005 -> rounds half-up to 5.01
        $res = OrderPricingService::calculateTotals('100.10', '0.00', '0.00', true, '5.00');
        $this->assertSame('5.01', $res['tax_amount']);
        $this->assertSame('105.11', $res['amount_due']);

        // 100.05 * 5% = 5.0025 -> rounds half-up to 5.00
        $res2 = OrderPricingService::calculateTotals('100.05', '0.00', '0.00', true, '5.00');
        $this->assertSame('5.00', $res2['tax_amount']);
        $this->assertSame('105.05', $res2['amount_due']);
    }

    public function test_tax_is_disabled_by_default_and_new_orders_have_zero_tax(): void
    {
        $menu = $this->createMenu(5000);

        $response = $this->postJson(route('orders.store'), [
            'order_type' => 'pickup',
            'customer_name' => 'Aung Aung',
            'customer_phone' => '09111222333',
            'items' => [
                ['menu_id' => $menu->id, 'quantity' => 2],
            ],
        ]);

        $response->assertCreated();
        $order = Order::firstOrFail();

        $this->assertSame('0.00', (string) $order->tax_rate);
        $this->assertSame('0.00', (string) $order->tax_amount);
        $this->assertSame('10000.00', (string) $order->items_subtotal);
        $this->assertSame('10000.00', (string) $order->subtotal);
    }

    public function test_admin_can_configure_tax_and_non_admin_is_forbidden(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)
            ->post(route('admin.settings.payments.tax.update'), [
                'tax_enabled' => '1',
                'tax_rate' => '5.00',
            ])
            ->assertForbidden();

        $admin = $this->createAdmin();
        $this->actingAs($admin)
            ->post(route('admin.settings.payments.tax.update'), [
                'tax_enabled' => '1',
                'tax_rate' => '5.00',
            ])
            ->assertRedirect(route('admin.settings.payments'));

        $this->assertTrue(Setting::isTaxEnabled());
        $this->assertSame(5.0, Setting::taxRate());
    }

    public function test_exclusive_tax_applies_after_coupon_discount_and_includes_delivery_fee(): void
    {
        Storage::fake('public');

        Setting::setValue(Setting::TAX_ENABLED_KEY, '1');
        Setting::setValue(Setting::TAX_RATE_KEY, '5.00');
        Setting::setValue(Setting::DELIVERY_ENABLED_KEY, '1');
        Setting::setValue(Setting::DELIVERY_FEE_KEY, '2000.00');
        Setting::setValue(Setting::MIN_DELIVERY_ORDER_KEY, '0');

        $area = DeliveryArea::create(['name' => 'Downtown', 'is_active' => true]);
        $menu = $this->createMenu(5000);

        $customer = Customer::create(['name' => 'Su Su', 'phone' => '09444555666']);
        $promotion = Promotion::create([
            'name' => '10% Off',
            'trigger_type' => 'manual',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'minimum_order_amount' => 0,
            'is_active' => true,
        ]);
        $coupon = CustomerCoupon::create([
            'customer_id' => $customer->id,
            'promotion_id' => $promotion->id,
            'coupon_code' => 'TAX10',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'minimum_order_amount' => 0,
        ]);

        // items = 2 * 5000 = 10000
        // discount = 10% of 10000 = 1000
        // discounted_food = 9000
        // delivery_fee = 2000
        // taxable_amount = 11000
        // tax (5%) = 550
        // amount_due (subtotal) = 11550
        $response = $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Su Su',
            'customer_phone' => '09444555666',
            'delivery_area_id' => $area->id,
            'delivery_address' => '123 Main St',
            'payment_method' => 'mmqr',
            'payment_reference' => '123456',
            'payment_proof' => UploadedFile::fake()->image('slip.png'),
            'coupon_code' => 'TAX10',
            // Attempt to spoof client values — must be ignored
            'tax_rate' => '0',
            'tax_amount' => '0',
            'subtotal' => '100',
            'items' => [
                ['menu_id' => $menu->id, 'quantity' => 2],
            ],
        ]);

        $response->assertCreated();
        $order = Order::firstOrFail();

        $this->assertSame('10000.00', (string) $order->items_subtotal);
        $this->assertSame('1000.00', (string) $order->discount_amount);
        $this->assertSame('2000.00', (string) $order->delivery_fee);
        $this->assertSame('5.00', (string) $order->tax_rate);
        $this->assertSame('550.00', (string) $order->tax_amount);
        $this->assertSame('11550.00', (string) $order->subtotal);
        $this->assertNotNull($coupon->fresh()->used_at);
    }

    public function test_historical_orders_preserve_tax_snapshot_and_reports_separate_tax_from_revenue(): void
    {
        $admin = $this->createAdmin();

        // Historical order before tax was enabled
        $historical = Order::create([
            'order_type' => 'pickup',
            'customer_name' => 'Old Order',
            'customer_phone' => '09111111111',
            'order_number' => 'ORD-OLD1',
            'status' => 'completed',
            'payment_method' => 'mmqr',
            'payment_status' => 'verified',
            'items_subtotal' => '10000.00',
            'discount_amount' => '0.00',
            'delivery_fee' => '0.00',
            'tax_rate' => '0.00',
            'tax_amount' => '0.00',
            'subtotal' => '10000.00',
        ]);

        // Enable 10% tax and place a new order
        Setting::setValue(Setting::TAX_ENABLED_KEY, '1');
        Setting::setValue(Setting::TAX_RATE_KEY, '10.00');

        $menu = $this->createMenu(5000);
        $this->postJson(route('orders.store'), [
            'order_type' => 'pickup',
            'customer_name' => 'New Order',
            'customer_phone' => '09222222222',
            'items' => [
                ['menu_id' => $menu->id, 'quantity' => 1],
            ],
        ])->assertCreated();

        $newOrder = Order::where('order_number', '!=', 'ORD-OLD1')->firstOrFail();
        $newOrder->update(['payment_status' => 'verified', 'status' => 'completed']);

        // Historical order untouched
        $historical->refresh();
        $this->assertSame('0.00', (string) $historical->tax_rate);
        $this->assertSame('0.00', (string) $historical->tax_amount);
        $this->assertSame('10000.00', (string) $historical->subtotal);

        // New order: 5000 + 500 tax = 5500
        $this->assertSame('10.00', (string) $newOrder->tax_rate);
        $this->assertSame('500.00', (string) $newOrder->tax_amount);
        $this->assertSame('5500.00', (string) $newOrder->subtotal);

        // Report separates Net Revenue (10000 + 5000 = 15000) from Tax Collected (500)
        $reportResponse = $this->actingAs($admin)->get(route('admin.reports', [
            'period' => 'daily',
            'date' => now()->toDateString(),
        ]));

        $reportResponse->assertOk();
        $reportResponse->assertViewHas('summary', function (array $summary) {
            return abs($summary['total_revenue'] - 15000.0) < 0.01
                && abs($summary['tax_collected'] - 500.0) < 0.01
                && abs($summary['gross_billed'] - 15500.0) < 0.01;
        });

        // Dashboard separates salesTotal (15000) from taxCollectedTotal (500)
        $dashResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashResponse->assertOk();
        $dashResponse->assertViewHas('salesTotal', fn ($val) => abs($val - 15000.0) < 0.01);
        $dashResponse->assertViewHas('taxCollectedTotal', fn ($val) => abs($val - 500.0) < 0.01);
    }
}
