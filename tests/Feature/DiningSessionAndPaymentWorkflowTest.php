<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiningSessionAndPaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dine_in_session_lifecycle_and_join_code_enforcement(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $table = Table::create(['name' => '1', 'capacity' => 4, 'status' => 'available']);
        $menu = Menu::create(['name' => 'Mohinga', 'price' => 3000, 'is_available' => true, 'stock_quantity' => 5]);

        // First order opens a dining session and returns a 4-digit join code.
        $first = $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'order_type' => 'dine_in',
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertCreated();

        $joinCode = $first->json('session_join_code');
        $this->assertNotEmpty($joinCode);
        $this->assertSame('occupied', $table->fresh()->status);
        $this->assertSame(3, $menu->fresh()->stock_quantity);

        // Second device without join code is blocked.
        $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'order_type' => 'dine_in',
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['session_join_code']);

        // Second device with valid join code joins the same session.
        $second = $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'session_join_code' => $joinCode,
            'order_type' => 'dine_in',
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->assertSame($first->json('table_session_id'), $second->json('table_session_id'));
        $this->assertSame(2, $menu->fresh()->stock_quantity);

        // Staff closes the session -> table moves to cleaning.
        $this->actingAs($admin)
            ->post(route('admin.tables.close-session', $table->id), ['next_status' => 'cleaning'])
            ->assertRedirect(route('admin.tables'));

        $this->assertSame('cleaning', $table->fresh()->status);
        $this->assertSame('closed', TableSession::firstOrFail()->status);
    }

    public function test_cash_order_acceptance_is_separate_from_cash_collection(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $table = Table::create(['name' => '2', 'capacity' => 4, 'status' => 'available']);
        $menu = Menu::create(['name' => 'Shan Noodles', 'price' => 3500, 'is_available' => true]);

        $response = $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'order_type' => 'dine_in',
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $order = Order::findOrFail($response->json('id'));
        $this->assertMatchesRegularExpression('/^ORD-\d{4}$/', $order->order_number);

        // Unpaid cash order cannot be accepted into kitchen before payment is collected.
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order->id), ['status' => 'in_progress'])
            ->assertSessionHasErrors(['status']);
        $this->assertSame('pending', $order->fresh()->status);

        // Cashier records cash collection at table.
        $this->actingAs($admin)
            ->patch(route('admin.orders.collect-cash', $order->id), ['collection_point' => 'table'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('verified', $order->payment_status);
        $this->assertSame($admin->id, $order->cash_collected_by);
        $this->assertSame('table', $order->cash_collection_point);
        $this->assertNotNull($order->cash_collected_at);

        // Now kitchen can accept the paid cash order.
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order->id), ['status' => 'in_progress'])
            ->assertRedirect(route('admin.orders'));

        $this->assertSame('in_progress', $order->fresh()->status);
    }

    public function test_unpaid_mmqr_order_cannot_advance_and_stock_restores_once_on_cancel(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $menu = Menu::create(['name' => 'Tea Salad', 'price' => 2500, 'is_available' => true, 'stock_quantity' => 4]);

        $response = $this->postJson(route('orders.store'), [
            'order_type' => 'pickup',
            'customer_name' => 'Kyaw Kyaw',
            'customer_phone' => '09111222333',
            'payment_method' => 'mmqr',
            'payment_reference' => 'MMQR-778899',
            'items' => [['menu_id' => $menu->id, 'quantity' => 2]],
        ])->assertCreated();

        $order = Order::findOrFail($response->json('id'));
        $this->assertSame(2, $menu->fresh()->stock_quantity);

        // Cannot move unpaid MMQR order to in_progress.
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order->id), ['status' => 'in_progress'])
            ->assertSessionHasErrors(['status']);
        $this->assertSame('pending', $order->fresh()->status);

        // Reject & refund restores stock once.
        $this->actingAs($admin)
            ->patch(route('admin.orders.payment.review', $order->id), [
                'action' => 'reject_refund',
                'rejection_reason' => 'Invalid slip',
            ])->assertRedirect();

        $this->assertSame(4, $menu->fresh()->stock_quantity);

        // Cancelling again does not double-restore stock.
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order->id), ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertSame(4, $menu->fresh()->stock_quantity);

        // Cannot collect cash on a cancelled order.
        $this->actingAs($admin)
            ->patch(route('admin.orders.collect-cash', $order->id))
            ->assertStatus(422);
    }
}
