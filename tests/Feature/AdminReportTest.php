<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_financial_reports(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.reports'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.reports.export'))
            ->assertForbidden();
    }

    public function test_admin_can_view_daily_weekly_monthly_yearly_reports_and_export_xlsx(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $menu = Menu::create(['name' => 'Grilled Salmon', 'price' => 15.00, 'is_available' => true]);

        $completedOrder = Order::create([
            'order_number' => 'ORD-REP1001',
            'status' => 'completed',
            'subtotal' => 30.00,
        ]);
        $completedOrder->items()->create([
            'menu_id' => $menu->id,
            'quantity' => 2,
            'unit_price' => 15.00,
        ]);

        Order::create([
            'order_number' => 'ORD-REP1002',
            'status' => 'cancelled',
            'subtotal' => 50.00,
        ]);

        $today = now()->format('Y-m-d');

        foreach (['daily', 'weekly', 'monthly', 'yearly'] as $period) {
            $this->actingAs($admin)
                ->get(route('admin.reports', ['period' => $period, 'date' => $today]))
                ->assertOk()
                ->assertSee('Financial Reports')
                ->assertSee('30 MMK')
                ->assertSee('Grilled Salmon')
                ->assertSee('ORD-REP1001');
        }

        $exportResponse = $this->actingAs($admin)
            ->get(route('admin.reports.export', ['period' => 'monthly', 'date' => $today]));

        $exportResponse->assertOk()
            ->assertHeader('content-disposition', "attachment; filename=financial-report-monthly-{$today}.xlsx");
    }

    public function test_admin_dashboard_displays_live_analytics(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $menu = Menu::create(['name' => 'Spicy Ramen', 'price' => 12.00, 'category' => 'Noodles', 'is_available' => true]);
        $order = Order::create([
            'order_number' => 'ORD-DASH1001',
            'status' => 'completed',
            'subtotal' => 24.00,
        ]);
        $order->items()->create([
            'menu_id' => $menu->id,
            'quantity' => 2,
            'unit_price' => 12.00,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('24 MMK')
            ->assertSee('Spicy Ramen')
            ->assertSee('ORD-DASH1001')
            ->assertSee('Noodles');
    }

    public function test_custom_error_pages_render_for_403_and_404(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('Error 403')
            ->assertSee('Access Denied');

        $this->get('/non-existent-route-xyz')
            ->assertNotFound()
            ->assertSee('Error 404')
            ->assertSee('Page Not Found');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get('/admin/menus/createfdf')
            ->assertNotFound()
            ->assertSee('Error 404');
    }

    public function test_dashboard_and_reports_include_reservation_analytics_and_deposits(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $table = \App\Models\Table::create([
            'name' => '1',
            'capacity' => 4,
            'status' => 'available',
            'is_active' => true,
            'is_reservable' => true,
        ]);

        $start = now()->addHours(2);
        \App\Models\Reservation::create([
            'booking_reference' => 'RES-REP101',
            'table_id' => $table->id,
            'customer_name' => 'Aung Aung',
            'customer_phone' => '09123456789',
            'party_size' => 3,
            'reservation_date' => $start->toDateString(),
            'start_time' => $start,
            'end_time' => $start->copy()->addMinutes(90),
            'duration_minutes' => 90,
            'buffer_minutes' => 15,
            'status' => \App\Models\Reservation::STATUS_CONFIRMED,
            'deposit_amount' => 15000,
            'deposit_paid_amount' => 15000,
            'deposit_status' => \App\Models\Reservation::DEPOSIT_PAID,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Reservations today')
            ->assertSee('RES-REP101')
            ->assertSee('15,000 MMK');

        $this->actingAs($admin)
            ->get(route('admin.reports', ['period' => 'daily', 'date' => $start->toDateString()]))
            ->assertOk()
            ->assertSee('Reservations &amp; Deposits in Period', false)
            ->assertSee('RES-REP101')
            ->assertSee('Aung Aung')
            ->assertSee('15,000 MMK');
    }

    public function test_reports_distinguish_food_discounts_delivery_tax_and_payment_statuses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Verified active order: food 10000 - discount 1000 + delivery 2000 = 11000, + 5% tax 550 = 11550
        Order::create([
            'order_type' => 'delivery',
            'order_number' => 'ORD-FIN1',
            'status' => 'completed',
            'payment_method' => 'mmqr',
            'payment_status' => 'verified',
            'items_subtotal' => '10000.00',
            'discount_amount' => '1000.00',
            'delivery_fee' => '2000.00',
            'tax_rate' => '5.00',
            'tax_amount' => '550.00',
            'subtotal' => '11550.00',
        ]);

        // Unverified pending order: 4000 (excluded from revenue, shown in pending_unverified)
        Order::create([
            'order_type' => 'pickup',
            'order_number' => 'ORD-FIN2',
            'status' => 'pending',
            'payment_method' => 'mmqr',
            'payment_status' => 'pending',
            'items_subtotal' => '4000.00',
            'discount_amount' => '0.00',
            'delivery_fee' => '0.00',
            'tax_rate' => '0.00',
            'tax_amount' => '0.00',
            'subtotal' => '4000.00',
        ]);

        // Rejected/refunded order: 3000 (excluded from revenue, shown in rejected_refunded_total)
        Order::create([
            'order_type' => 'pickup',
            'order_number' => 'ORD-FIN3',
            'status' => 'cancelled',
            'payment_method' => 'mmqr',
            'payment_status' => 'rejected_refunded',
            'items_subtotal' => '3000.00',
            'discount_amount' => '0.00',
            'delivery_fee' => '0.00',
            'tax_rate' => '0.00',
            'tax_amount' => '0.00',
            'subtotal' => '3000.00',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports', [
            'period' => 'daily',
            'date' => now()->toDateString(),
        ]));

        $response->assertOk();
        $response->assertViewHas('summary', function (array $s) {
            return abs($s['gross_food_sales'] - 10000.0) < 0.01
                && abs($s['discounts_given'] - 1000.0) < 0.01
                && abs($s['net_food_sales'] - 9000.0) < 0.01
                && abs($s['delivery_fees'] - 2000.0) < 0.01
                && abs($s['total_revenue'] - 11000.0) < 0.01
                && abs($s['tax_collected'] - 550.0) < 0.01
                && abs($s['verified_paid'] - 11550.0) < 0.01
                && abs($s['pending_unverified'] - 4000.0) < 0.01
                && abs($s['rejected_refunded_total'] - 3000.0) < 0.01;
        });
    }
}
