<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Table;
use App\Models\TableSession;
use App\Models\User;
use App\Services\BillingInvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SessionInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_granular_staff_role_helpers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $accountant = User::factory()->create(['role' => 'accountant']);
        $cashier = User::factory()->create(['role' => 'cashier']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->assertTrue($admin->canManageAccounting());
        $this->assertTrue($admin->canCollectPayments());
        $this->assertTrue($accountant->canManageAccounting());
        $this->assertFalse($accountant->canCollectPayments());
        $this->assertTrue($cashier->canCollectPayments());
        $this->assertFalse($cashier->canManageAccounting());
        $this->assertFalse($customer->canManageAccounting());
        $this->assertFalse($customer->canCollectPayments());
    }

    public function test_session_invoice_consolidates_multiple_orders_prevents_double_billing_and_tracks_partial_payments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $table = Table::create(['name' => 'S1', 'capacity' => 4, 'status' => 'available', 'is_active' => true]);
        $menu = Menu::create([
            'name' => 'Noodles',
            'description' => 'Bowl',
            'price' => 5000,
            'category' => 'Mains',
            'is_available' => true,
            'stock_quantity' => 50,
        ]);

        Setting::setValue(Setting::TAX_ENABLED_KEY, '1');
        Setting::setValue(Setting::TAX_RATE_KEY, '10.00');

        // Order 1: 1 * 5000 + 500 tax = 5500
        $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $session = TableSession::firstOrFail();

        // Order 2 in same session: 1 * 5000 + 500 tax = 5500
        $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'session_join_code' => $session->join_code,
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->assertSame(2, Order::where('table_session_id', $session->id)->count());

        // Create consolidated invoice -> total 11000
        $this->actingAs($admin)
            ->post(route('admin.invoices.store-for-session', $session))
            ->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $this->assertSame('10000.00', (string) $invoice->items_subtotal);
        $this->assertSame('1000.00', (string) $invoice->tax_amount);
        $this->assertSame('11000.00', (string) $invoice->total_amount);
        $this->assertSame('11000.00', (string) $invoice->balance_due);
        $this->assertSame('unpaid', $invoice->status);

        // Partial cash payment of 6000 -> immediately verified, balance_due = 5000
        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.store', $invoice), [
                'payment_method' => 'cash',
                'amount' => '6000.00',
            ])
            ->assertRedirect();

        $invoice->refresh();
        $this->assertSame('6000.00', (string) $invoice->amount_paid);
        $this->assertSame('5000.00', (string) $invoice->balance_due);
        $this->assertSame('partial', $invoice->status);

        // Partial MMQR payment of 5000 -> pending until verified, balance_due remains 5000
        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.store', $invoice), [
                'payment_method' => 'mmqr',
                'amount' => '5000.00',
                'payment_reference' => '998877',
            ])
            ->assertRedirect();

        $invoice->refresh();
        $this->assertSame('6000.00', (string) $invoice->amount_paid);
        $this->assertSame('5000.00', (string) $invoice->balance_due);
        $this->assertSame('partial', $invoice->status);

        // Verify MMQR payment -> invoice becomes paid, balance_due = 0
        $pendingPayment = InvoicePayment::where('status', 'pending')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.invoices.payments.verify', $pendingPayment), [
                'action' => 'accept',
            ])
            ->assertRedirect();

        $invoice->refresh();
        $this->assertSame('11000.00', (string) $invoice->amount_paid);
        $this->assertSame('0.00', (string) $invoice->balance_due);
        $this->assertSame('paid', $invoice->status);

        // Linked orders are automatically marked verified and issued PaymentReceipts
        foreach (Order::where('table_session_id', $session->id)->get() as $order) {
            $this->assertSame('verified', $order->payment_status);
            $this->assertNotNull($order->receipt);
        }

        // Double-billing the same session orders is prevented
        $this->expectException(RuntimeException::class);
        BillingInvoiceService::createForSession($session);
    }
}
