<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountingVoucher;
use App\Models\Expense;
use App\Models\JournalEntry;
use App\Models\PaymentReceipt;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class AdminAccountingController extends Controller
{
    public function index(): View
    {
        AccountingService::ensureDefaultAccounts();

        $accounts = Account::query()->orderBy('code')->get();
        $expenseAccounts = $accounts->where('type', 'expense')->where('is_active', true)->values();
        $paymentAccounts = $accounts->where('type', 'asset')->where('is_active', true)->values();

        $expenses = Expense::with(['expenseAccount', 'paymentAccount', 'journalEntry'])
            ->latest('id')
            ->limit(25)
            ->get();

        $vouchers = AccountingVoucher::with(['lines.account', 'journalEntry'])
            ->latest('id')
            ->limit(25)
            ->get();

        $journalEntries = JournalEntry::with(['lines.account', 'postedBy'])
            ->latest('id')
            ->limit(30)
            ->get();

        $postedReceiptIds = JournalEntry::query()
            ->where('source_type', 'payment_receipt')
            ->pluck('source_id');

        $unpostedReceipts = PaymentReceipt::query()
            ->whereNotIn('id', $postedReceiptIds)
            ->latest('id')
            ->limit(20)
            ->get();

        return view('admin.accounting.index', compact(
            'accounts',
            'expenseAccounts',
            'paymentAccounts',
            'expenses',
            'vouchers',
            'journalEntries',
            'unpostedReceipts',
        ));
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:accounts,code'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:asset,liability,equity,revenue,expense'],
        ]);

        Account::create([
            'code' => trim($data['code']),
            'name' => trim($data['name']),
            'type' => $data['type'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Account added to Chart of Accounts.');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'expense_account_id' => ['required', 'exists:accounts,id'],
            'payment_account_id' => ['required', 'exists:accounts,id'],
            'vendor' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'post_now' => ['nullable', 'boolean'],
        ]);

        $expense = DB::transaction(function () use ($data) {
            return Expense::create([
                'expense_number' => AccountingService::generateSequenceNumber('expenses', 'expense_number', 'EXP'),
                'expense_date' => $data['expense_date'],
                'expense_account_id' => $data['expense_account_id'],
                'payment_account_id' => $data['payment_account_id'],
                'vendor' => filled($data['vendor'] ?? null) ? trim($data['vendor']) : null,
                'description' => trim($data['description']),
                'amount' => number_format((float) $data['amount'], 2, '.', ''),
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);
        });

        if ($request->boolean('post_now')) {
            AccountingService::postExpense($expense, (int) Auth::id());

            return back()->with('success', "Expense {$expense->expense_number} recorded and posted to the ledger.");
        }

        return back()->with('success', "Expense {$expense->expense_number} saved as draft.");
    }

    public function postExpense(Expense $expense): RedirectResponse
    {
        try {
            AccountingService::postExpense($expense, (int) Auth::id());
        } catch (RuntimeException|InvalidArgumentException $e) {
            return back()->withErrors(['accounting' => $e->getMessage()]);
        }

        return back()->with('success', "Expense {$expense->expense_number} posted to the ledger.");
    }

    public function reverseExpense(Request $request, Expense $expense): RedirectResponse
    {
        $data = $request->validate([
            'reversal_reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            AccountingService::reverseExpense($expense, (int) Auth::id(), $data['reversal_reason']);
        } catch (RuntimeException|InvalidArgumentException $e) {
            return back()->withErrors(['accounting' => $e->getMessage()]);
        }

        return back()->with('success', "Expense {$expense->expense_number} reversed with an audit journal entry.");
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'voucher_type' => ['required', 'in:receipt,payment,journal'],
            'voucher_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'exists:accounts,id'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string', 'max:255'],
            'post_now' => ['nullable', 'boolean'],
        ]);

        try {
            $voucher = DB::transaction(function () use ($request, $data) {
                $voucher = AccountingVoucher::create([
                    'voucher_number' => AccountingService::generateSequenceNumber('accounting_vouchers', 'voucher_number', 'VCH'),
                    'voucher_type' => $data['voucher_type'],
                    'voucher_date' => $data['voucher_date'],
                    'description' => trim($data['description']),
                    'status' => 'draft',
                    'created_by' => Auth::id(),
                ]);

                $lines = collect($data['lines'])->map(fn (array $line) => [
                    'account_id' => (int) $line['account_id'],
                    'debit' => number_format((float) ($line['debit'] ?? 0), 2, '.', ''),
                    'credit' => number_format((float) ($line['credit'] ?? 0), 2, '.', ''),
                    'memo' => $line['memo'] ?? null,
                ])->all();

                $voucher->lines()->createMany($lines);

                if ($request->boolean('post_now')) {
                    AccountingService::postVoucher($voucher, (int) Auth::id());
                }

                return $voucher;
            });

            if ($request->boolean('post_now')) {
                return back()->with('success', "Voucher {$voucher->voucher_number} created and posted.");
            }
        } catch (RuntimeException|InvalidArgumentException $e) {
            return back()->withErrors(['accounting' => $e->getMessage()])->withInput();
        }

        return back()->with('success', "Voucher {$voucher->voucher_number} saved as draft.");
    }

    public function postVoucher(AccountingVoucher $voucher): RedirectResponse
    {
        try {
            AccountingService::postVoucher($voucher, (int) Auth::id());
        } catch (RuntimeException|InvalidArgumentException $e) {
            return back()->withErrors(['accounting' => $e->getMessage()]);
        }

        return back()->with('success', "Voucher {$voucher->voucher_number} posted to the ledger.");
    }

    public function reverseVoucher(Request $request, AccountingVoucher $voucher): RedirectResponse
    {
        $data = $request->validate([
            'reversal_reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            AccountingService::reverseVoucher($voucher, (int) Auth::id(), $data['reversal_reason']);
        } catch (RuntimeException|InvalidArgumentException $e) {
            return back()->withErrors(['accounting' => $e->getMessage()]);
        }

        return back()->with('success', "Voucher {$voucher->voucher_number} reversed.");
    }

    public function postReceipt(PaymentReceipt $receipt): RedirectResponse
    {
        try {
            AccountingService::postPaymentReceipt($receipt, (int) Auth::id());
        } catch (RuntimeException|InvalidArgumentException $e) {
            return back()->withErrors(['accounting' => $e->getMessage()]);
        }

        return back()->with('success', "Receipt {$receipt->receipt_number} posted to the ledger.");
    }

    public function destroyDraftExpense(Expense $expense): RedirectResponse
    {
        abort_unless($expense->status === 'draft', 422, 'Only draft expenses can be deleted. Posted expenses must be reversed.');

        $number = $expense->expense_number;
        $expense->delete();

        return back()->with('success', "Draft expense {$number} deleted.");
    }

    public function destroyDraftVoucher(AccountingVoucher $voucher): RedirectResponse
    {
        abort_unless($voucher->status === 'draft', 422, 'Only draft vouchers can be deleted. Posted vouchers must be reversed.');

        $number = $voucher->voucher_number;
        $voucher->delete();

        return back()->with('success', "Draft voucher {$number} deleted.");
    }
}
