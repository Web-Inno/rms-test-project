<?php

namespace Tests\Feature;

use App\Events\NewOrderPlaced;
use App\Models\AdminNotification;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Table;
use App\Models\User;
use App\Services\StaffNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RealtimeOrderBroadcastTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_order_dispatches_broadcast_event_after_commit_with_safe_payload(): void
    {
        Event::fake([NewOrderPlaced::class]);

        $table = Table::create(['name' => '5', 'capacity' => 4, 'status' => 'available']);
        $menu = Menu::create(['name' => 'Mohinga', 'price' => 3000, 'is_available' => true]);

        $res = $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'order_type' => 'dine_in',
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $order = Order::findOrFail($res->json('id'));

        Event::assertDispatched(NewOrderPlaced::class, function (NewOrderPlaced $event) use ($order) {
            $payload = $event->broadcastWith();
            $channels = array_map(fn ($ch) => $ch->name, $event->broadcastOn());

            return $event->orderId === $order->id
                && $event->orderNumber === $order->order_number
                && $event->tableName === '5'
                && $channels === ['private-admin.orders']
                && ! array_key_exists('customer_phone', $payload)
                && ! array_key_exists('delivery_address', $payload)
                && ! array_key_exists('payment_proof_path', $payload);
        });
    }

    public function test_rolled_back_order_transaction_does_not_broadcast_or_persist_notification(): void
    {
        Event::fake([NewOrderPlaced::class]);

        $menu = Menu::create(['name' => 'Shan Noodles', 'price' => 3500, 'is_available' => true]);

        try {
            DB::transaction(function () use ($menu) {
                $order = Order::create([
                    'order_type' => 'pickup',
                    'customer_name' => 'Test',
                    'customer_phone' => '0911111111',
                    'order_number' => 'ORD-9999',
                    'status' => 'pending',
                    'subtotal' => 3500,
                    'payment_method' => 'mmqr',
                    'payment_status' => 'pending',
                ]);
                $order->items()->create([
                    'menu_id' => $menu->id,
                    'quantity' => 1,
                    'unit_price' => 3500,
                ]);
                StaffNotificationService::notifyOrderPlaced($order);
                throw new \RuntimeException('Simulated rollback');
            });
        } catch (\RuntimeException) {
            // Expected rollback
        }

        Event::assertNotDispatched(NewOrderPlaced::class);
        $this->assertSame(0, AdminNotification::count());
    }

    public function test_private_admin_orders_channel_authorizes_only_admins(): void
    {
        config(['broadcasting.default' => 'reverb']);

        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->postJson('/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => 'private-admin.orders',
        ])->assertForbidden();

        $this->actingAs($customer)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => 'private-admin.orders',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->postJson('/broadcasting/auth', [
                'socket_id' => '1234.5678',
                'channel_name' => 'private-admin.orders',
            ])
            ->assertOk()
            ->assertJsonStructure(['auth']);
    }

    public function test_duplicate_notify_order_placed_persists_single_notification(): void
    {
        Event::fake([NewOrderPlaced::class]);

        $menu = Menu::create(['name' => 'Tea Salad', 'price' => 2500, 'is_available' => true]);
        $order = Order::create([
            'order_type' => 'pickup',
            'customer_name' => 'Su Su',
            'customer_phone' => '0912345678',
            'order_number' => 'ORD-1122',
            'status' => 'pending',
            'subtotal' => 2500,
            'payment_method' => 'mmqr',
            'payment_status' => 'pending',
        ]);
        $order->items()->create(['menu_id' => $menu->id, 'quantity' => 1, 'unit_price' => 2500]);

        StaffNotificationService::notifyOrderPlaced($order);
        StaffNotificationService::notifyOrderPlaced($order);

        $this->assertSame(1, AdminNotification::where('order_id', $order->id)->count());
    }
}
