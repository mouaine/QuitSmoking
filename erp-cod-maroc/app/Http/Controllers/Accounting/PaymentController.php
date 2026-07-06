<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingPayment;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $payments = AccountingPayment::with('order')
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('payment_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('payment_date', '<=', $request->date_to))
            ->latest('payment_date')
            ->paginate(20)
            ->withQueryString();

        return view('accounting.payments.index', compact('payments'));
    }

    public function create(): View
    {
        $orders = Order::whereIn('status', [Order::STATUS_LIVREE, Order::STATUS_EXPEDIEE])->latest()->get();

        return view('accounting.payments.form', ['payment' => new AccountingPayment, 'orders' => $orders]);
    }

    public function store(Request $request): RedirectResponse
    {
        AccountingPayment::create($this->validated($request));

        return redirect()->route('accounting.payments.index')->with('success', 'Paiement enregistré.');
    }

    public function edit(AccountingPayment $payment): View
    {
        $orders = Order::whereIn('status', [Order::STATUS_LIVREE, Order::STATUS_EXPEDIEE])->latest()->get();

        return view('accounting.payments.form', compact('payment', 'orders'));
    }

    public function update(Request $request, AccountingPayment $payment): RedirectResponse
    {
        $payment->update($this->validated($request));

        return redirect()->route('accounting.payments.index')->with('success', 'Paiement mis à jour.');
    }

    public function destroy(AccountingPayment $payment): RedirectResponse
    {
        $payment->delete();

        return redirect()->route('accounting.payments.index')->with('success', 'Paiement supprimé.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'order_id' => ['nullable', 'exists:orders,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'payment_date' => ['required', 'date'],
            'method' => ['required', 'in:cash,virement,autre'],
            'note' => ['nullable', 'string'],
        ]);
    }
}
