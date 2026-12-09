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
                ->assertSee('$30.00')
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
            ->assertSee('$24.00')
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
}
