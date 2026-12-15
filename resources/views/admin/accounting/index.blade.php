@extends('admin.layouts.app')

@section('title', 'Accounting, Expenses & Vouchers | Admin Panel')
@section('page-title', 'Accounting & Expenses')
@section('page-subtitle', 'Auditable expenses, accounting vouchers, chart of accounts, and balanced journal entries')

@section('content')
    <div class="space-y-6">
        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50/90 p-3 text-sm text-rose-700 dark:border-rose-500/40 dark:bg-rose-900/30 dark:text-rose-200">
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $inputClass = 'w-full rounded-xl border border-stone-300/80 bg-white/80 px-3.5 py-2.5 text-sm font-medium text-stone-900 outline-none transition hover:border-orange-300 focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-100 dark:hover:border-orange-500/40 dark:focus:border-orange-400';
            $labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-orange-700 dark:text-orange-300';
            $expenseOptions = $expenseAccounts->mapWithKeys(fn ($a) => [$a->id => "{$a->code} · {$a->name}"])->all();
            $paymentOptions = $paymentAccounts->mapWithKeys(fn ($a) => [$a->id => "{$a->code} · {$a->name}"])->all();
            $allAccountOptions = $accounts->mapWithKeys(fn ($a) => [$a->id => "{$a->code} · {$a->name}"])->all();
            $secondAccountId = $accounts->get(1)?->id ?? $accounts->first()?->id;
        @endphp

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Record Expense --}}
            <section class="admin-glass-card p-5">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Record Expense</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Posted expenses create balanced journal entries and cannot be edited or deleted (use Reversal to correct).
                </p>

                <form method="POST" action="{{ route('admin.accounting.expenses.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label class="{{ $labelClass }}">Date</label>
                        <input type="date" name="expense_date" value="{{ now()->toDateString() }}" required class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Amount (MMK)</label>
                        <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Expense Account</label>
                        <x-orange-select name="expense_account_id" :options="$expenseOptions" />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Paid From</label>
                        <x-orange-select name="payment_account_id" :options="$paymentOptions" />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Vendor (Optional)</label>
                        <input type="text" name="vendor" maxlength="120" placeholder="Supplier name" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Description</label>
                        <input type="text" name="description" maxlength="255" required placeholder="e.g. Fresh produce purchase" class="{{ $inputClass }}">
                    </div>
                    <div class="sm:col-span-2 flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                            <input type="checkbox" name="post_now" value="1" checked class="rounded border-stone-300 text-orange-500 focus:ring-orange-500">
                            <span>Post immediately to ledger</span>
                        </label>
                        <button type="submit" class="admin-btn-primary px-4 py-2 text-xs">Save Expense</button>
                    </div>
                </form>
            </section>

            {{-- Create Accounting Voucher --}}
            <section class="admin-glass-card p-5">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Create Accounting Voucher</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Move money or record a balanced entry between two accounts (Debit automatically equals Credit).
                </p>

                <form method="POST" action="{{ route('admin.accounting.vouchers.store') }}" id="voucher-simple-form" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label class="{{ $labelClass }}">Voucher Type</label>
                        <x-orange-select
                            name="voucher_type"
                            :options="[
                                'journal' => 'Journal (Transfer / Adjustment)',
                                'payment' => 'Payment Voucher',
                                'receipt' => 'Receipt Voucher',
                            ]"
                            selected="journal"
                        />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Date</label>
                        <input type="date" name="voucher_date" value="{{ now()->toDateString() }}" required class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Debit Account (Receiving / Increase)</label>
                        <x-orange-select name="lines[0][account_id]" :options="$allAccountOptions" />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Credit Account (Source / Decrease)</label>
                        <x-orange-select name="lines[1][account_id]" :options="$allAccountOptions" :selected="$secondAccountId" />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Amount (MMK)</label>
                        <input type="number" step="0.01" min="0.01" id="voucher-amount-input" required placeholder="0.00" class="{{ $inputClass }}">
                        <input type="hidden" name="lines[0][debit]" id="voucher-line0-debit" value="0">
                        <input type="hidden" name="lines[0][credit]" value="0">
                        <input type="hidden" name="lines[1][debit]" value="0">
                        <input type="hidden" name="lines[1][credit]" id="voucher-line1-credit" value="0">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Description</label>
                        <input type="text" name="description" required maxlength="255" placeholder="e.g. Cash deposit to MMQR" class="{{ $inputClass }}">
                    </div>

                    <div class="sm:col-span-2 flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                            <input type="checkbox" name="post_now" value="1" checked class="rounded border-stone-300 text-orange-500 focus:ring-orange-500">
                            <span>Post immediately</span>
                        </label>
                        <button type="submit" class="admin-btn-primary px-4 py-2 text-xs">Save Voucher</button>
                    </div>
                </form>

                <script>
                    (() => {
                        const form = document.getElementById('voucher-simple-form');
                        const amountInput = document.getElementById('voucher-amount-input');
                        const d0 = document.getElementById('voucher-line0-debit');
                        const c1 = document.getElementById('voucher-line1-credit');
                        if (!form || !amountInput || !d0 || !c1) return;

                        const sync = () => {
                            const val = amountInput.value || '0';
                            d0.value = val;
                            c1.value = val;
                        };
                        amountInput.addEventListener('input', sync);
                        form.addEventListener('submit', sync);
                    })();
                </script>
            </section>
        </div>

        {{-- Chart of Accounts (Add Account) --}}
        <section class="admin-glass-card p-5">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Chart of Accounts</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Dropdown options above come from the <code class="rounded bg-stone-200/70 px-1.5 py-0.5 dark:bg-stone-800">accounts</code> table. Add new accounts here if needed.
            </p>
            <form method="POST" action="{{ route('admin.accounting.accounts.store') }}" class="mt-4 grid gap-3 sm:grid-cols-4">
                @csrf
                <div>
                    <label class="{{ $labelClass }}">Account Code</label>
                    <input type="text" name="code" required maxlength="32" placeholder="e.g. 5040" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Account Name</label>
                    <input type="text" name="name" required maxlength="120" placeholder="e.g. Marketing Expense" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">Type</label>
                    <x-orange-select
                        name="type"
                        :options="[
                            'expense' => 'Expense',
                            'asset' => 'Asset (Cash / Bank / Wallet)',
                            'liability' => 'Liability',
                            'revenue' => 'Revenue',
                            'equity' => 'Equity',
                        ]"
                        selected="expense"
                    />
                </div>
                <div class="flex items-end">
                    <button type="submit" class="admin-btn-primary w-full justify-center py-2.5 text-xs">Add Account</button>
                </div>
            </form>
        </section>

        {{-- Unposted Order Receipts --}}
        @if ($unpostedReceipts->isNotEmpty())
            <section class="admin-glass-card p-5">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Unposted Verified Order Receipts</h2>
                <div class="mt-3 divide-y divide-stone-200/70 text-sm dark:divide-stone-800">
                    @foreach ($unpostedReceipts as $receipt)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-2.5">
                            <div>
                                <span class="font-mono font-semibold">{{ $receipt->receipt_number }}</span>
                                <span class="ml-2 text-xs text-slate-500">Order {{ $receipt->order_number }} · {{ strtoupper($receipt->payment_method) }} · {{ number_format((float) $receipt->total_paid, 0) }} MMK</span>
                            </div>
                            <form method="POST" action="{{ route('admin.accounting.receipts.post', $receipt) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Post to Ledger</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Expenses & Vouchers Lists --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <section class="admin-glass-card overflow-hidden">
                <div class="border-b border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Expenses</h2>
                </div>
                <div class="divide-y divide-stone-200/70 p-4 text-xs dark:divide-stone-800">
                    @forelse ($expenses as $expense)
                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-semibold text-slate-900 dark:text-white">{{ $expense->expense_number }} · {{ $expense->description }}</p>
                                <p class="text-slate-500">{{ $expense->expense_date?->format('Y-m-d') }} · {{ number_format((float) $expense->amount, 0) }} MMK · Status: <span class="uppercase font-semibold">{{ $expense->status }}</span></p>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($expense->status === 'draft')
                                    <form method="POST" action="{{ route('admin.accounting.expenses.post', $expense) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-white">Post</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.accounting.expenses.destroy', $expense) }}" onsubmit="return confirm('Delete this draft expense?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-stone-600 px-2.5 py-1 text-white hover:bg-stone-700">Delete</button>
                                    </form>
                                @elseif ($expense->status === 'posted')
                                    <form method="POST" action="{{ route('admin.accounting.expenses.reverse', $expense) }}" class="flex items-center gap-1">
                                        @csrf
                                        <input type="text" name="reversal_reason" required placeholder="Reversal reason" class="w-32 rounded-lg border border-stone-300 px-2 py-1 text-xs dark:border-stone-700 dark:bg-stone-800">
                                        <button type="submit" class="rounded-lg bg-rose-600 px-2.5 py-1 text-white">Reverse</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-slate-500">No expenses recorded yet.</p>
                    @endforelse
                </div>
            </section>

            <section class="admin-glass-card overflow-hidden">
                <div class="border-b border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Accounting Vouchers</h2>
                </div>
                <div class="divide-y divide-stone-200/70 p-4 text-xs dark:divide-stone-800">
                    @forelse ($vouchers as $voucher)
                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-semibold text-slate-900 dark:text-white">{{ $voucher->voucher_number }} ({{ strtoupper($voucher->voucher_type) }}) · {{ $voucher->description }}</p>
                                <p class="text-slate-500">{{ $voucher->voucher_date?->format('Y-m-d') }} · Status: <span class="uppercase font-semibold">{{ $voucher->status }}</span></p>
                            </div>
                            <div>
                                @if ($voucher->status === 'draft')
                                    <div class="flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('admin.accounting.vouchers.post', $voucher) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-white">Post</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.accounting.vouchers.destroy', $voucher) }}" onsubmit="return confirm('Delete this draft voucher?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg bg-stone-600 px-2.5 py-1 text-white hover:bg-stone-700">Delete</button>
                                        </form>
                                    </div>
                                @elseif ($voucher->status === 'posted')
                                    <form method="POST" action="{{ route('admin.accounting.vouchers.reverse', $voucher) }}" class="flex items-center gap-1">
                                        @csrf
                                        <input type="text" name="reversal_reason" required placeholder="Reversal reason" class="w-32 rounded-lg border border-stone-300 px-2 py-1 text-xs dark:border-stone-700 dark:bg-stone-800">
                                        <button type="submit" class="rounded-lg bg-rose-600 px-2.5 py-1 text-white">Reverse</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-slate-500">No accounting vouchers yet.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Immutable Journal Entries --}}
        <section class="admin-glass-card overflow-hidden">
            <div class="border-b border-stone-200/70 px-5 py-4 dark:border-stone-700/60">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Journal Ledger (Immutable)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="admin-table-head">
                        <tr>
                            <th class="px-4 py-3">Entry #</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3">Lines</th>
                        </tr>
                    </thead>
                    <tbody class="admin-table-body">
                        @forelse ($journalEntries as $entry)
                            <tr class="admin-table-row">
                                <td class="px-4 py-3 font-mono font-semibold">{{ $entry->entry_number }}</td>
                                <td class="px-4 py-3">{{ $entry->entry_date?->format('Y-m-d') }}</td>
                                <td class="px-4 py-3">{{ $entry->description }}</td>
                                <td class="px-4 py-3 space-y-0.5">
                                    @foreach ($entry->lines as $line)
                                        <div>
                                            {{ $line->account?->code }} {{ $line->account?->name }}:
                                            @if ((float) $line->debit > 0)
                                                <span class="font-semibold text-emerald-600">Dr {{ number_format((float) $line->debit, 2) }}</span>
                                            @else
                                                <span class="font-semibold text-orange-600">Cr {{ number_format((float) $line->credit, 2) }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No journal entries posted yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const dropdowns = Array.from(document.querySelectorAll('[data-orange-select]'));
            if (!dropdowns.length) return;

            const activeClasses = ['bg-orange-500', 'text-white'];
            const inactiveClasses = ['text-stone-700', 'hover:bg-orange-50', 'hover:text-orange-700', 'dark:text-stone-100', 'dark:hover:bg-orange-500/15', 'dark:hover:text-orange-300'];

            const closeAll = (except = null) => {
                dropdowns.forEach((dd) => {
                    if (dd === except) return;
                    const menu = dd._orangeMenu || dd.querySelector('[data-orange-select-menu]');
                    if (menu) {
                        menu.classList.add('hidden');
                        if (menu.parentElement !== dd) dd.appendChild(menu);
                    }
                    dd.querySelector('[data-orange-select-trigger]')?.setAttribute('aria-expanded', 'false');
                    dd.querySelector('[data-orange-select-chevron]')?.classList.remove('rotate-180');
                });
            };

            dropdowns.forEach((dd) => {
                const trigger = dd.querySelector('[data-orange-select-trigger]');
                const menu = dd.querySelector('[data-orange-select-menu]');
                dd._orangeMenu = menu;
                const input = dd.querySelector('[data-orange-select-input]');
                const labelEl = dd.querySelector('[data-orange-select-label]');
                const chevron = dd.querySelector('[data-orange-select-chevron]');
                const options = Array.from(dd.querySelectorAll('[data-orange-select-option]'));

                trigger?.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const isOpen = !menu.classList.contains('hidden');
                    closeAll(dd);
                    if (isOpen) {
                        menu.classList.add('hidden');
                        if (menu.parentElement !== dd) dd.appendChild(menu);
                        trigger.setAttribute('aria-expanded', 'false');
                        chevron?.classList.remove('rotate-180');
                        return;
                    }

                    document.body.appendChild(menu);
                    menu.style.position = 'fixed';
                    menu.style.zIndex = '9999';
                    menu.classList.remove('hidden');

                    const rect = trigger.getBoundingClientRect();
                    menu.style.left = `${rect.left}px`;
                    menu.style.right = 'auto';
                    menu.style.width = `${rect.width}px`;
                    const menuHeight = menu.offsetHeight || 200;
                    const openAbove = rect.bottom + 6 + menuHeight > window.innerHeight && rect.top > menuHeight;
                    menu.style.top = openAbove ? `${rect.top - menuHeight - 6}px` : `${rect.bottom + 6}px`;

                    trigger.setAttribute('aria-expanded', 'true');
                    chevron?.classList.add('rotate-180');
                });

                options.forEach((optBtn) => {
                    optBtn.addEventListener('click', () => {
                        const val = optBtn.dataset.orangeSelectOption ?? '';
                        const text = optBtn.dataset.orangeSelectText ?? optBtn.textContent?.trim() ?? '';
                        if (input) input.value = val;
                        if (labelEl) labelEl.textContent = text;

                        options.forEach((o) => {
                            const isSelected = o === optBtn;
                            o.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                            o.classList.remove(...(isSelected ? inactiveClasses : activeClasses));
                            o.classList.add(...(isSelected ? activeClasses : inactiveClasses));
                        });

                        closeAll();
                    });
                });
            });

            document.addEventListener('click', () => closeAll());
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAll();
            });
        });
    </script>
@endsection
