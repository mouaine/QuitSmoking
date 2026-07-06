<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->get('filter', 'a_expedier');

        $query = Order::with('product', 'deliveryAgent');

        if ($filter === 'expediees') {
            $query->where('status', Order::STATUS_EXPEDIEE);
        } elseif ($filter === 'livrees') {
            $query->where('status', Order::STATUS_LIVREE);
        } elseif ($filter === 'retours') {
            $query->where('status', Order::STATUS_RETOUR);
        } else {
            $query->where('status', Order::STATUS_CONFIRMEE);
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('delivery.index', compact('orders', 'filter'));
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:expedier,livrer,retour'],
            'carrier' => ['nullable', 'string', 'max:255'],
            'tracking_number' => ['nullable', 'string', 'max:255'],
        ]);

        $oldStatus = $order->status;
        $update = [
            'delivery_agent_id' => $request->user()->id,
            'carrier' => $data['carrier'] ?? $order->carrier,
            'tracking_number' => $data['tracking_number'] ?? $order->tracking_number,
        ];

        match ($data['action']) {
            'expedier' => $update += ['status' => Order::STATUS_EXPEDIEE, 'shipped_at' => now()],
            'livrer' => $update += ['status' => Order::STATUS_LIVREE, 'delivered_at' => now()],
            'retour' => $update += ['status' => Order::STATUS_RETOUR],
        };

        $order->update($update);

        OrderStatusLog::create([
            'order_id' => $order->id,
            'user_id' => $request->user()->id,
            'from_status' => $oldStatus,
            'to_status' => $update['status'],
            'note' => 'Mise à jour livraison.',
        ]);

        return redirect()->route('delivery.index')->with('success', 'Commande '.$order->order_number.' mise à jour.');
    }
}
