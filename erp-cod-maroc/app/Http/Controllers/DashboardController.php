<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = Carbon::today();

        $ordersToday = Order::whereDate('created_at', $today)->count();
        $confirmed = Order::where('status', Order::STATUS_CONFIRMEE)->count();
        $delivered = Order::where('status', Order::STATUS_LIVREE)->count();
        $cancelled = Order::whereIn('status', [Order::STATUS_ANNULEE, Order::STATUS_REFUSEE])->count();
        $total = Order::count();

        $revenue = (float) Order::where('status', Order::STATUS_LIVREE)->sum('total_price');

        $treated = Order::whereNotIn('status', [Order::STATUS_NOUVELLE, Order::STATUS_A_CONFIRMER])->count();
        $confirmationRate = $treated > 0 ? round(($treated - Order::whereIn('status', [Order::STATUS_ANNULEE, Order::STATUS_REFUSEE])->count()) / $treated * 100, 1) : 0;

        $shipped = Order::whereIn('status', [Order::STATUS_EXPEDIEE, Order::STATUS_LIVREE, Order::STATUS_RETOUR])->count();
        $deliveryRate = $shipped > 0 ? round($delivered / $shipped * 100, 1) : 0;

        $salesByDay = Order::select(
            DB::raw('DATE(created_at) as day'),
            DB::raw('COUNT(*) as orders_count'),
            DB::raw('SUM(total_price) as revenue')
        )
            ->where('created_at', '>=', $today->copy()->subDays(13))
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $chartLabels = [];
        $chartOrders = [];
        $chartRevenue = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = $today->copy()->subDays($i);
            $key = $day->toDateString();
            $chartLabels[] = $day->format('d/m');
            $chartOrders[] = (int) ($salesByDay[$key]->orders_count ?? 0);
            $chartRevenue[] = (float) ($salesByDay[$key]->revenue ?? 0);
        }

        $latestOrders = Order::with('product')->latest()->take(8)->get();

        $lowStockProducts = Product::where('status', 'active')->where('stock', '<=', 5)->get();
        $pendingCallbacks = Order::where('status', Order::STATUS_A_CONFIRMER)
            ->whereNotNull('callback_at')
            ->whereDate('callback_at', '<=', $today)
            ->count();

        return view('dashboard.index', compact(
            'ordersToday', 'confirmed', 'delivered', 'cancelled', 'total', 'revenue',
            'confirmationRate', 'deliveryRate', 'chartLabels', 'chartOrders', 'chartRevenue',
            'latestOrders', 'lowStockProducts', 'pendingCallbacks'
        ));
    }
}
