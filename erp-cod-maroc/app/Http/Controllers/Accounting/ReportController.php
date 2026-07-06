<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingExpense;
use App\Models\AccountingPayment;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $summary = $this->summaryFor(now()->startOfMonth(), now()->endOfMonth());
        $recentExpenses = AccountingExpense::latest('expense_date')->take(5)->get();
        $recentPayments = AccountingPayment::with('order')->latest('payment_date')->take(5)->get();

        return view('accounting.index', compact('summary', 'recentExpenses', 'recentPayments'));
    }

    public function daily(Request $request): View
    {
        $date = $request->filled('date') ? Carbon::parse($request->date) : now();
        $summary = $this->summaryFor($date->copy()->startOfDay(), $date->copy()->endOfDay());
        $orders = Order::with('product')->where('status', Order::STATUS_LIVREE)
            ->whereBetween('delivered_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->get();

        return view('accounting.daily', compact('summary', 'date', 'orders'));
    }

    public function monthly(Request $request): View
    {
        $month = $request->filled('month') ? Carbon::parse($request->month.'-01') : now()->startOfMonth();
        $summary = $this->summaryFor($month->copy()->startOfMonth(), $month->copy()->endOfMonth());
        $orders = Order::with('product')->where('status', Order::STATUS_LIVREE)
            ->whereBetween('delivered_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->get();

        return view('accounting.monthly', compact('summary', 'month', 'orders'));
    }

    private function summaryFor(Carbon $from, Carbon $to): array
    {
        $deliveredOrders = Order::with('product')->where('status', Order::STATUS_LIVREE)
            ->whereBetween('delivered_at', [$from, $to])
            ->get();

        $revenue = (float) $deliveredOrders->sum('total_price');
        $deliveryFees = (float) $deliveredOrders->sum('delivery_fee');
        $margin = (float) $deliveredOrders->sum(fn ($order) => $order->margin());

        $expenses = AccountingExpense::whereBetween('expense_date', [$from, $to])->get();
        $totalExpenses = (float) $expenses->sum('amount');
        $adExpenses = (float) $expenses->where('category', 'publicite')->sum('amount');
        $productExpenses = (float) $expenses->where('category', 'produit')->sum('amount');

        $payments = (float) AccountingPayment::whereBetween('payment_date', [$from, $to])->sum('amount');

        return [
            'revenue' => $revenue,
            'delivery_fees' => $deliveryFees,
            'margin' => $margin,
            'expenses' => $totalExpenses,
            'ad_expenses' => $adExpenses,
            'product_expenses' => $productExpenses,
            'payments' => $payments,
            'net_profit' => $revenue - $totalExpenses,
            'orders_count' => $deliveredOrders->count(),
        ];
    }
}
