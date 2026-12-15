<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AccountingVoucher;
use App\Models\Expense;
use App\Models\JournalEntry;
use App\Models\PaymentReceipt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Auditable double-entry accounting service.
 *
 * Enforces balanced journal entries, prevents duplicate posting, and
 * requires reversal entries instead of mutating or deleting posted records.
 */
class AccountingService
{
    public static function ensureDefaultAccounts(): void
    {
        $defaults = [
            ['code' => '1010', 'name' => 'Cash on Hand', 'type' => 'asset'],
            ['code' => '1020', 'name' => 'Mobile Wallet / MMQR', 'type' => 'asset'],
            ['code' => '1030', 'name' => 'Bank Account', 'type' => 'asset'],
            ['code' => '2100', 'name' => 'Sales Tax Payable', 'type' => 'liability'],
            ['code' => '2200', 'name' => 'Customer Reservation Deposits', 'type' => 'liability'],
            ['code' => '3010', 'name' => 'Owner Capital / Equity', 'type' => 'equity'],
            ['code' => '4010', 'name' => 'Food & Beverage Sales', 'type' => 'revenue'],
            ['code' => '4020', 'name' => 'Delivery Fee Income', 'type' => 'revenue'],
            ['code' => '5010', 'name' => 'Ingredients & Supplies Expense', 'type' => 'expense'],
            ['code' => '5020', 'name' => 'Utilities & Rent Expense', 'type' => 'expense'],
            ['code' => '5030', 'name' => 'Staff & Operations Expense', 'type' => 'expense'],
            ['code' => '5040', 'name' => 'Packaging & Delivery Expense', 'type' => 'expense'],
        ];

        foreach ($defaults as $row) {
            Account::firstOrCreate(
                ['code' => $row['code']],
                ['name' => $row['name'], 'type' => $row['type'], 'is_active' => true]
            );
        }
    }

    public static function generateSequenceNumber(string $table, string $column, string $prefix): string
    {
        $fullPrefix = $prefix.'-'.now()->format('Ymd').'-';

        $latest = DB::table($table)
            ->where($column, 'like', $fullPrefix.'%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value($column);

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d+)$/', (string) $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $fullPrefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;
        } while (DB::table($table)->where($column, $candidate)->exists());

        return $candidate;
    }

    /**
     * @param  array<int, array{account_id: int, debit: string|float|int, credit: string|float|int, memo?: string|null}>  $lines
     */
    public static function createBalancedJournalEntry(
        string $entryDate,
        string $description,
        array $lines,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?int $postedBy = null,
        ?int $reversedEntryId = null,
    ): JournalEntry {
        return DB::transaction(function () use (
            $entryDate,
            $description,
            $lines,
            $sourceType,
            $sourceId,
            $postedBy,
            $reversedEntryId
        ) {
            if ($sourceType !== null && $sourceId !== null) {
                $existing = JournalEntry::query()
                    ->where('source_type', $sourceType)
                    ->where('source_id', $sourceId)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    throw new RuntimeException('This record has already been posted to the ledger.');
                }
            }

            if (count($lines) < 2) {
                throw new InvalidArgumentException('A journal entry must contain at least two lines.');
            }

            $totalDebit = '0.00';
            $totalCredit = '0.00';
            $normalizedLines = [];

            foreach ($lines as $line) {
                $debit = OrderPricingService::roundHalfUp((string) ($line['debit'] ?? '0'), 2);
                $credit = OrderPricingService::roundHalfUp((string) ($line['credit'] ?? '0'), 2);

                if (bccomp($debit, '0.00', 2) < 0 || bccomp($credit, '0.00', 2) < 0) {
                    throw new InvalidArgumentException('Journal line amounts cannot be negative.');
                }
                if (bccomp($debit, '0.00', 2) > 0 && bccomp($credit, '0.00', 2) > 0) {
                    throw new InvalidArgumentException('A journal line cannot have both debit and credit.');
                }
                if (bccomp($debit, '0.00', 2) === 0 && bccomp($credit, '0.00', 2) === 0) {
                    continue;
                }

                $totalDebit = bcadd($totalDebit, $debit, 2);
                $totalCredit = bcadd($totalCredit, $credit, 2);
                $normalizedLines[] = [
                    'account_id' => (int) $line['account_id'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'memo' => $line['memo'] ?? null,
                ];
            }

            if (count($normalizedLines) < 2 || bccomp($totalDebit, '0.00', 2) <= 0) {
                throw new InvalidArgumentException('Journal entry total must be greater than zero.');
            }

            if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
                throw new InvalidArgumentException("Journal entry is unbalanced (Debit {$totalDebit} vs Credit {$totalCredit}).");
            }

            $entry = JournalEntry::create([
                'entry_number' => self::generateSequenceNumber('journal_entries', 'entry_number', 'JRN'),
                'entry_date' => $entryDate,
                'description' => $description,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'reversed_entry_id' => $reversedEntryId,
                'posted_by' => $postedBy,
                'posted_at' => now(),
            ]);

            $entry->lines()->createMany($normalizedLines);

            return $entry->load('lines.account');
        });
    }

    public static function postExpense(Expense $expense, int $userId): Expense
    {
        return DB::transaction(function () use ($expense, $userId) {
            $locked = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'draft') {
                throw new RuntimeException('Only draft expenses can be posted.');
            }

            $entry = self::createBalancedJournalEntry(
                entryDate: $locked->expense_date->toDateString(),
                description: "Expense {$locked->expense_number}: {$locked->description}",
                lines: [
                    [
                        'account_id' => $locked->expense_account_id,
                        'debit' => (string) $locked->amount,
                        'credit' => '0.00',
                        'memo' => $locked->vendor ?: $locked->description,
                    ],
                    [
                        'account_id' => $locked->payment_account_id,
                        'debit' => '0.00',
                        'credit' => (string) $locked->amount,
                        'memo' => "Paid for {$locked->expense_number}",
                    ],
                ],
                sourceType: 'expense',
                sourceId: $locked->id,
                postedBy: $userId,
            );

            $locked->update([
                'status' => 'posted',
                'journal_entry_id' => $entry->id,
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public static function reverseExpense(Expense $expense, int $userId, string $reason): Expense
    {
        return DB::transaction(function () use ($expense, $userId, $reason) {
            $locked = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'posted' || ! $locked->journal_entry_id) {
                throw new RuntimeException('Only posted expenses can be reversed.');
            }

            $original = JournalEntry::with('lines')->whereKey($locked->journal_entry_id)->lockForUpdate()->firstOrFail();

            $reversalLines = $original->lines->map(fn ($line) => [
                'account_id' => $line->account_id,
                'debit' => (string) $line->credit,
                'credit' => (string) $line->debit,
                'memo' => "Reversal: {$reason}",
            ])->all();

            $reversalEntry = self::createBalancedJournalEntry(
                entryDate: now()->toDateString(),
                description: "Reversal of {$locked->expense_number}: {$reason}",
                lines: $reversalLines,
                sourceType: 'expense_reversal',
                sourceId: $locked->id,
                postedBy: $userId,
                reversedEntryId: $original->id,
            );

            $locked->update([
                'status' => 'reversed',
                'reversal_journal_entry_id' => $reversalEntry->id,
                'reversed_by' => $userId,
                'reversed_at' => now(),
                'reversal_reason' => trim($reason),
            ]);

            return $locked->fresh();
        });
    }

    public static function postVoucher(AccountingVoucher $voucher, int $userId): AccountingVoucher
    {
        return DB::transaction(function () use ($voucher, $userId) {
            $locked = AccountingVoucher::with('lines')->whereKey($voucher->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'draft') {
                throw new RuntimeException('Only draft vouchers can be posted.');
            }

            $lines = $locked->lines->map(fn ($line) => [
                'account_id' => $line->account_id,
                'debit' => (string) $line->debit,
                'credit' => (string) $line->credit,
                'memo' => $line->memo,
            ])->all();

            $entry = self::createBalancedJournalEntry(
                entryDate: $locked->voucher_date->toDateString(),
                description: ucfirst($locked->voucher_type)." Voucher {$locked->voucher_number}: {$locked->description}",
                lines: $lines,
                sourceType: 'accounting_voucher',
                sourceId: $locked->id,
                postedBy: $userId,
            );

            $locked->update([
                'status' => 'posted',
                'journal_entry_id' => $entry->id,
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public static function reverseVoucher(AccountingVoucher $voucher, int $userId, string $reason): AccountingVoucher
    {
        return DB::transaction(function () use ($voucher, $userId, $reason) {
            $locked = AccountingVoucher::query()->whereKey($voucher->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'posted' || ! $locked->journal_entry_id) {
                throw new RuntimeException('Only posted vouchers can be reversed.');
            }

            $original = JournalEntry::with('lines')->whereKey($locked->journal_entry_id)->lockForUpdate()->firstOrFail();

            $reversalLines = $original->lines->map(fn ($line) => [
                'account_id' => $line->account_id,
                'debit' => (string) $line->credit,
                'credit' => (string) $line->debit,
                'memo' => "Reversal: {$reason}",
            ])->all();

            $reversalEntry = self::createBalancedJournalEntry(
                entryDate: now()->toDateString(),
                description: "Reversal of {$locked->voucher_number}: {$reason}",
                lines: $reversalLines,
                sourceType: 'accounting_voucher_reversal',
                sourceId: $locked->id,
                postedBy: $userId,
                reversedEntryId: $original->id,
            );

            $locked->update([
                'status' => 'reversed',
                'reversal_journal_entry_id' => $reversalEntry->id,
                'reversed_by' => $userId,
                'reversed_at' => now(),
                'reversal_reason' => trim($reason),
            ]);

            return $locked->fresh();
        });
    }

    public static function postPaymentReceipt(PaymentReceipt $receipt, int $userId): JournalEntry
    {
        self::ensureDefaultAccounts();

        $cashCode = $receipt->payment_method === 'cash' ? '1010' : '1020';
        $cashAccount = Account::where('code', $cashCode)->firstOrFail();
        $salesAccount = Account::where('code', '4010')->firstOrFail();
        $deliveryAccount = Account::where('code', '4020')->firstOrFail();
        $taxAccount = Account::where('code', '2100')->firstOrFail();

        $netFood = bcsub((string) $receipt->items_subtotal, (string) $receipt->discount_amount, 2);
        if (bccomp($netFood, '0.00', 2) < 0) {
            $netFood = '0.00';
        }

        $lines = [
            [
                'account_id' => $cashAccount->id,
                'debit' => (string) $receipt->total_paid,
                'credit' => '0.00',
                'memo' => "Receipt {$receipt->receipt_number} ({$receipt->payment_method})",
            ],
        ];

        if (bccomp($netFood, '0.00', 2) > 0) {
            $lines[] = [
                'account_id' => $salesAccount->id,
                'debit' => '0.00',
                'credit' => $netFood,
                'memo' => "Order {$receipt->order_number} food sales",
            ];
        }

        if (bccomp((string) $receipt->delivery_fee, '0.00', 2) > 0) {
            $lines[] = [
                'account_id' => $deliveryAccount->id,
                'debit' => '0.00',
                'credit' => (string) $receipt->delivery_fee,
                'memo' => "Order {$receipt->order_number} delivery fee",
            ];
        }

        if (bccomp((string) $receipt->tax_amount, '0.00', 2) > 0) {
            $lines[] = [
                'account_id' => $taxAccount->id,
                'debit' => '0.00',
                'credit' => (string) $receipt->tax_amount,
                'memo' => "Order {$receipt->order_number} tax collected",
            ];
        }

        return self::createBalancedJournalEntry(
            entryDate: ($receipt->issued_at ?? now())->toDateString(),
            description: "Order Payment Receipt {$receipt->receipt_number} ({$receipt->order_number})",
            lines: $lines,
            sourceType: 'payment_receipt',
            sourceId: $receipt->id,
            postedBy: $userId,
        );
    }
}
