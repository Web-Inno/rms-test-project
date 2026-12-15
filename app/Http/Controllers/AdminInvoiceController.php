<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceOrder;
use App\Models\InvoicePayment;
use App\Models\TableSession;
use App\Services\BillingInvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class AdminInvoiceController extends Controller
{
    public function index(): View
    {
        $invoices = Invoice::with(['session.table', 'invoiceOrders'])
            ->latest('id')
            ->paginate(20);

        $billedOrderIds = InvoiceOrder::query()->pluck('order_id');
        $billableSessions = TableSession::with(['table', 'orders' => function ($q) use ($billedOrderIds) {
            $q->where('status', '!=', 'cancelled')
                ->where('payment_status', '!=', 'rejected_refunded')
                ->whereNotIn('id', $billedOrderIds);
        }])
            ->whereHas('orders', function ($q) use ($billedOrderIds) {
                $q->where('status', '!=', 'cancelled')
                    ->where('payment_status', '!=', 'rejected_refunded')
                    ->whereNotIn('id', $billedOrderIds);
            })
            ->latest('id')
            ->limit(20)
            ->get();

        return view('admin.invoices.index', compact('invoices', 'billableSessions'));
    }

    public function storeForSession(Request $request, TableSession $session): RedirectResponse
    {
        $data = $request->validate([
            'order_ids' => ['nullable', 'array'],
            'order_ids.*' => ['integer'],
        ]);

        try {
            $invoice = BillingInvoiceService::createForSession(
                $session,
                $data['order_ids'] ?? null,
                Auth::id(),
            );
        } catch (RuntimeException|InvalidArgumentException $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.invoices.show', $invoice)
            ->with('success', "Consolidated invoice {$invoice->invoice_number} created.");
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['session.table', 'invoiceOrders', 'items', 'payments.receiver', 'payments.verifier', 'issuer']);

        return view('admin.invoices.show', compact('invoice'));
    }

    public function recordPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:cash,mmqr'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $payment = BillingInvoiceService::recordPayment(
                $invoice,
                $data['payment_method'],
                $data['amount'],
                $data['payment_reference'] ?? null,
                Auth::id(),
                $data['notes'] ?? null,
            );
        } catch (RuntimeException|InvalidArgumentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()])->withInput();
        }

        $msg = $payment->status === 'verified'
            ? "Payment {$payment->payment_number} recorded and verified."
            : "MMQR payment {$payment->payment_number} recorded as pending verification.";

        return back()->with('success', $msg);
    }

    public function verifyPayment(Request $request, InvoicePayment $payment): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:accept,reject'],
        ]);

        try {
            BillingInvoiceService::verifyPayment($payment, $data['action'], (int) Auth::id());
        } catch (RuntimeException|InvalidArgumentException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('success', "Payment {$payment->payment_number} {$data['action']}ed.");
    }
}
