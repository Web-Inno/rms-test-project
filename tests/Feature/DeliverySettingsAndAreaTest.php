<?php

namespace Tests\Feature;

use App\Models\DeliveryArea;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliverySettingsAndAreaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_authorization_is_required_for_delivery_settings_and_areas(): void
    {
        $staff = User::factory()->create(['role' => 'user']);
        $area = DeliveryArea::create(['name' => 'Bahan Township', 'is_active' => true]);

        $this->get(route('admin.settings.delivery'))->assertRedirect('/login');
        $this->actingAs($staff)->get(route('admin.settings.delivery'))->assertForbidden();
        $this->actingAs($staff)->post(route('admin.settings.delivery.update'), [
            'delivery_enabled' => '1',
            'delivery_fee' => 1500,
            'min_delivery_order' => 5000,
        ])->assertForbidden();
        $this->actingAs($staff)->post(route('admin.settings.delivery.areas.store'), [
            'name' => 'Kamayut Township',
        ])->assertForbidden();
        $this->actingAs($staff)->patch(route('admin.settings.delivery.areas.toggle', $area))->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.settings.delivery.areas.destroy', $area))->assertForbidden();
    }

    public function test_admin_can_configure_delivery_settings_and_manage_areas(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.settings.delivery.update'), [
            'delivery_enabled' => '1',
            'delivery_fee' => 2500,
            'min_delivery_order' => 10000,
        ])->assertRedirect(route('admin.settings.delivery'));

        $this->assertTrue(Setting::isDeliveryEnabled());
        $this->assertSame(2500.0, Setting::deliveryFee());
        $this->assertSame(10000.0, Setting::minDeliveryOrder());

        $this->actingAs($admin)->post(route('admin.settings.delivery.areas.store'), [
            'name' => 'Sanchaung Township',
            'is_active' => '1',
        ])->assertRedirect(route('admin.settings.delivery'));

        $area = DeliveryArea::where('name', 'Sanchaung Township')->firstOrFail();
        $this->assertTrue($area->is_active);

        // Duplicate area name rejected
        $this->actingAs($admin)->post(route('admin.settings.delivery.areas.store'), [
            'name' => 'Sanchaung Township',
        ])->assertSessionHasErrors('name');

        // Edit & toggle area
        $this->actingAs($admin)->patch(route('admin.settings.delivery.areas.update', $area), [
            'name' => 'Sanchaung North',
        ])->assertRedirect(route('admin.settings.delivery'));
        $this->assertSame('Sanchaung North', $area->fresh()->name);

        $this->actingAs($admin)->patch(route('admin.settings.delivery.areas.toggle', $area))
            ->assertRedirect(route('admin.settings.delivery'));
        $this->assertFalse($area->fresh()->is_active);

        // Unused area can be deleted
        $this->actingAs($admin)->delete(route('admin.settings.delivery.areas.destroy', $area))
            ->assertRedirect(route('admin.settings.delivery'));
        $this->assertDatabaseMissing('delivery_areas', ['id' => $area->id]);
    }

    public function test_cart_only_lists_active_delivery_areas_and_handles_disabled_or_empty_delivery(): void
    {
        $activeArea = DeliveryArea::create(['name' => 'Active Zone A', 'is_active' => true]);
        DeliveryArea::create(['name' => 'Inactive Zone B', 'is_active' => false]);
        Menu::create(['name' => 'Mohinga', 'price' => 3500, 'is_available' => true]);

        Setting::setValue(Setting::DELIVERY_ENABLED_KEY, '1');
        $this->get('/')
            ->assertOk()
            ->assertSee('Active Zone A')
            ->assertDontSee('Inactive Zone B')
            ->assertSee('data-delivery-enabled="1"', false)
            ->assertSee('data-has-delivery-areas="1"', false);

        // Deactivate all areas -> delivery becomes unavailable in cart
        $activeArea->update(['is_active' => false]);
        $this->get('/')
            ->assertOk()
            ->assertSee('no delivery areas are active')
            ->assertSee('data-has-delivery-areas="0"', false);

        // Re-activate area, but disable delivery globally
        $activeArea->update(['is_active' => true]);
        Setting::setValue(Setting::DELIVERY_ENABLED_KEY, '0');
        $this->get('/')
            ->assertOk()
            ->assertSee('Home delivery is currently disabled')
            ->assertSee('data-delivery-enabled="0"', false);
    }

    public function test_server_rejects_disabled_delivery_and_invalid_or_inactive_areas_while_preserving_pickup_and_dine_in(): void
    {
        $activeArea = DeliveryArea::create(['name' => 'Bahan', 'is_active' => true]);
        $inactiveArea = DeliveryArea::create(['name' => 'Insein', 'is_active' => false]);
        $menu = Menu::create(['name' => 'Tea Leaf Salad', 'price' => 4000, 'is_available' => true]);
        $table = Table::create(['name' => '1', 'public_token' => 'table-token-1', 'status' => 'available']);

        // Reject inactive area
        $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Aye Aye',
            'customer_phone' => '09111222333',
            'delivery_area_id' => $inactiveArea->id,
            'delivery_address' => 'No. 5, Main Street',
            'payment_method' => 'mmqr',
            'payment_reference' => '100001',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['delivery_area_id']);

        // Reject non-existent area
        $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Aye Aye',
            'customer_phone' => '09111222333',
            'delivery_area_id' => 999999,
            'delivery_address' => 'No. 5, Main Street',
            'payment_method' => 'mmqr',
            'payment_reference' => '100002',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['delivery_area_id']);

        // Disable delivery -> reject delivery, allow pickup and dine_in
        Setting::setValue(Setting::DELIVERY_ENABLED_KEY, '0');

        $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Aye Aye',
            'customer_phone' => '09111222333',
            'delivery_area_id' => $activeArea->id,
            'delivery_address' => 'No. 5, Main Street',
            'payment_method' => 'mmqr',
            'payment_reference' => '100003',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['order_type']);

        $this->postJson(route('orders.store'), [
            'order_type' => 'pickup',
            'customer_name' => 'Aye Aye',
            'customer_phone' => '09111222333',
            'payment_method' => 'mmqr',
            'payment_reference' => '100004',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('order_type', 'pickup');

        $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'order_type' => 'dine_in',
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated()->assertJsonPath('order_type', 'dine_in');
    }

    public function test_server_calculates_fee_enforces_minimum_and_preserves_historical_order_snapshot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $area = DeliveryArea::create(['name' => 'Yankin Township', 'is_active' => true]);
        $menu = Menu::create(['name' => 'Shan Noodles', 'price' => 3000, 'is_available' => true]);

        Setting::setValue(Setting::DELIVERY_ENABLED_KEY, '1');
        Setting::setValue(Setting::DELIVERY_FEE_KEY, '1500.00');
        Setting::setValue(Setting::MIN_DELIVERY_ORDER_KEY, '5000.00');

        // Below minimum order (3000 < 5000) -> rejected
        $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Min Thu',
            'customer_phone' => '09444555666',
            'delivery_area_id' => $area->id,
            'delivery_address' => 'Building 4, Yankin',
            'payment_method' => 'mmqr',
            'payment_reference' => '100005',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertUnprocessable();

        // Meets minimum (6000 >= 5000) & ignores client-tampered fee/name
        $response = $this->postJson(route('orders.store'), [
            'order_type' => 'delivery',
            'customer_name' => 'Min Thu',
            'customer_phone' => '09444555666',
            'delivery_area_id' => $area->id,
            'delivery_area_name' => 'Tampered Area',
            'delivery_fee' => 0,
            'delivery_address' => 'Building 4, Yankin',
            'payment_method' => 'mmqr',
            'payment_reference' => '100006',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertCreated();

        $order = Order::findOrFail($response->json('id'));
        $this->assertSame($area->id, $order->delivery_area_id);
        $this->assertSame('Yankin Township', $order->delivery_area_name);
        $this->assertSame('1500.00', $order->delivery_fee);
        $this->assertSame('7500.00', $order->subtotal);

        // Mutate settings and area name; attempt to delete area used by order
        Setting::setValue(Setting::DELIVERY_FEE_KEY, '3000.00');
        $this->actingAs($admin)->patch(route('admin.settings.delivery.areas.update', $area), [
            'name' => 'Yankin New Name',
        ])->assertRedirect(route('admin.settings.delivery'));

        // Deleting an area with orders deactivates instead of deleting
        $this->actingAs($admin)->delete(route('admin.settings.delivery.areas.destroy', $area))
            ->assertRedirect(route('admin.settings.delivery'));
        $this->assertDatabaseHas('delivery_areas', [
            'id' => $area->id,
            'is_active' => false,
        ]);

        // Historical order preserves original area name, fee, and subtotal
        $order->refresh();
        $this->assertSame('Yankin Township', $order->delivery_area_name);
        $this->assertSame('1500.00', $order->delivery_fee);
        $this->assertSame('7500.00', $order->subtotal);

        // Admin order list & edit show the historical area name
        $this->actingAs($admin)->get(route('admin.orders'))->assertOk()->assertSee('Yankin Township');
        $this->actingAs($admin)->get(route('admin.orders.edit', $order->id))->assertOk()->assertSee('Yankin Township');
    }
}
