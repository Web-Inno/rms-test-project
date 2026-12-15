<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\AccountingVoucher;
use App\Models\Expense;
use App\Models\JournalEntry;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Table;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class AccountingLedgerTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_non_admin_cannot_access_accounting(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.accounting'))
            ->assertForbidden();
    }

    public function test_unbalanced_journal_entry_is_rejected(): void
    {
        AccountingService::ensureDefaultAccounts();
        $cash = Account::where('code', '1010')->firstOrFail();
        $expense = Account::where('code', '5010')->firstOrFail();

        $this->expectException(InvalidArgumentException::class);

        AccountingService::createBalancedJournalEntry(
            entryDate: now()->toDateString(),
            description: 'Unbalanced test',
            lines: [
                ['account_id' => $expense->id, 'debit' => '1000.00', 'credit' => '0.00'],
                ['account_id' => $cash->id, 'debit' => '0.00', 'credit' => '900.00'],
            ]
        );
    }

    public function test_expense_posting_and_reversal_are_balanced_and_reflected_in_reports(): void
    {
        $admin = $this->createAdmin();
        AccountingService::ensureDefaultAccounts();

        $cash = Account::where('code', '1010')->firstOrFail();
        $ingredients = Account::where('code', '5010')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.accounting.expenses.store'), [
            'expense_date' => now()->toDateString(),
            'expense_account_id' => $ingredients->id,
            'payment_account_id' => $cash->id,
            'vendor' => 'Fresh Market',
            'description' => 'Vegetables',
            'amount' => '12500.00',
            'post_now' => '1',
        ])->assertRedirect();

        $expense = Expense::firstOrFail();
        $this->assertSame('posted', $expense->status);
        $this->assertNotNull($expense->journal_entry_id);

        $entry = JournalEntry::with('lines')->findOrFail($expense->journal_entry_id);
        $this->assertSame('12500.00', number_format((float) $entry->lines->sum('debit'), 2, '.', ''));
        $this->assertSame('12500.00', number_format((float) $entry->lines->sum('credit'), 2, '.', ''));

        // Report shows 12500 posted expenses
        $this->actingAs($admin)
            ->get(route('admin.reports', ['period' => 'daily', 'date' => now()->toDateString()]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $s) => abs($s['expenses_total'] - 12500.0) < 0.01);

        // Reverse expense
        $this->actingAs($admin)->post(route('admin.accounting.expenses.reverse', $expense), [
            'reversal_reason' => 'Duplicate entry',
        ])->assertRedirect();

        $expense->refresh();
        $this->assertSame('reversed', $expense->status);
        $this->assertNotNull($expense->reversal_journal_entry_id);

        // Report no longer counts reversed expense
        $this->actingAs($admin)
            ->get(route('admin.reports', ['period' => 'daily', 'date' => now()->toDateString()]))
            ->assertOk()
            ->assertViewHas('summary', fn (array $s) => abs($s['expenses_total'] - 0.0) < 0.01);
    }

    public function test_voucher_posting_reversal_and_payment_receipt_posting_prevent_duplicates(): void
    {
        $admin = $this->createAdmin();
        AccountingService::ensureDefaultAccounts();

        $cash = Account::where('code', '1010')->firstOrFail();
        $utilities = Account::where('code', '5020')->firstOrFail();

        // Create & post voucher
        $this->actingAs($admin)->post(route('admin.accounting.vouchers.store'), [
            'voucher_type' => 'payment',
            'voucher_date' => now()->toDateString(),
            'description' => 'Electricity bill',
            'post_now' => '1',
            'lines' => [
                ['account_id' => $utilities->id, 'debit' => '5000.00', 'credit' => '0.00'],
                ['account_id' => $cash->id, 'debit' => '0.00', 'credit' => '5000.00'],
            ],
        ])->assertRedirect();

        $voucher = AccountingVoucher::firstOrFail();
        $this->assertSame('posted', $voucher->status);

        // Reverse voucher
        $this->actingAs($admin)->post(route('admin.accounting.vouchers.reverse', $voucher), [
            'reversal_reason' => 'Wrong date',
        ])->assertRedirect();
        $this->assertSame('reversed', $voucher->fresh()->status);

        // Verified order receipt posting
        Setting::setValue(Setting::TAX_ENABLED_KEY, '1');
        Setting::setValue(Setting::TAX_RATE_KEY, '5.00');
        $table = Table::create(['name' => 'A1', 'capacity' => 4, 'status' => 'available', 'is_active' => true]);
        $menu = Menu::create([
            'name' => 'Soup',
            'description' => 'Hot',
            'price' => 10000,
            'category' => 'Mains',
            'is_available' => true,
            'stock_quantity' => 10,
        ]);

        $this->postJson(route('orders.store'), [
            'table_token' => $table->public_token,
            'payment_method' => 'cash',
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ])->assertCreated();

        $order = Order::firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.orders.collect-cash', $order->id), ['collection_point' => 'counter'])
            ->assertRedirect();

        $receipt = $order->fresh()->receipt;
        $this->actingAs($admin)
            ->post(route('admin.accounting.receipts.post', $receipt))
            ->assertRedirect();

        $receiptEntry = JournalEntry::with('lines')
            ->where('source_type', 'payment_receipt')
            ->where('source_id', $receipt->id)
            ->firstOrFail();

        $this->assertSame('10500.00', number_format((float) $receiptEntry->lines->sum('debit'), 2, '.', ''));
        $this->assertSame('10500.00', number_format((float) $receiptEntry->lines->sum('credit'), 2, '.', ''));

        // Duplicate receipt posting is blocked
        $this->expectException(RuntimeException::class);
        AccountingService::postPaymentReceipt($receipt, $admin->id);
    }

    public function test_draft_expense_and_voucher_can_be_deleted_but_posted_cannot(): void
    {
        $admin = $this->createAdmin();
        AccountingService::ensureDefaultAccounts();

        $cash = Account::where('code', '1010')->firstOrFail();
        $ingredients = Account::where('code', '5010')->firstOrFail();

        // Draft expense -> can be deleted
        $this->actingAs($admin)->post(route('admin.accounting.expenses.store'), [
            'expense_date' => now()->toDateString(),
            'expense_account_id' => $ingredients->id,
            'payment_account_id' => $cash->id,
            'description' => 'Draft item',
            'amount' => '1000.00',
        ])->assertRedirect();

        $draftExpense = Expense::firstOrFail();
        $this->assertSame('draft', $draftExpense->status);

        $this->actingAs($admin)
            ->delete(route('admin.accounting.expenses.destroy', $draftExpense))
            ->assertRedirect();
        $this->assertDatabaseCount('expenses', 0);

        // Posted voucher -> cannot be deleted (422)
        $this->actingAs($admin)->post(route('admin.accounting.vouchers.store'), [
            'voucher_type' => 'journal',
            'voucher_date' => now()->toDateString(),
            'description' => 'Posted voucher',
            'post_now' => '1',
            'lines' => [
                ['account_id' => $ingredients->id, 'debit' => '2000.00', 'credit' => '0.00'],
                ['account_id' => $cash->id, 'debit' => '0.00', 'credit' => '2000.00'],
            ],
        ])->assertRedirect();

        $postedVoucher = AccountingVoucher::firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.accounting.vouchers.destroy', $postedVoucher))
            ->assertStatus(422);
        $this->assertDatabaseCount('accounting_vouchers', 1);
    }
}
