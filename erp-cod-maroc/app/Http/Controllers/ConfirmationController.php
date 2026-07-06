<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfirmationController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->get('filter', 'a_appeler');

        $query = Order::with('product', 'confirmationAgent');

        if ($filter === 'rappels') {
            $query->where('status', Order::STATUS_A_CONFIRMER)->whereNotNull('callback_at');
        } elseif ($filter === 'traitees') {
            $query->whereIn('status', [Order::STATUS_CONFIRMEE, Order::STATUS_ANNULEE, Order::STATUS_REFUSEE])
                ->where('confirmation_agent_id', $request->user()->id);
        } else {
            $query->whereIn('status', [Order::STATUS_NOUVELLE, Order::STATUS_A_CONFIRMER]);
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('confirmation.index', compact('orders', 'filter'));
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:confirmer,annuler,refuser,rappeler'],
            'call_note' => ['nullable', 'string'],
            'callback_at' => ['nullable', 'date'],
        ]);

        $oldStatus = $order->status;
        $update = [
            'confirmation_agent_id' => $request->user()->id,
            'call_note' => $data['call_note'] ?? $order->call_note,
        ];

        match ($data['action']) {
            'confirmer' => $update['status'] = Order::STATUS_CONFIRMEE,
            'annuler' => $update['status'] = Order::STATUS_ANNULEE,
            'refuser' => $update['status'] = Order::STATUS_REFUSEE,
            'rappeler' => $update['status'] = Order::STATUS_A_CONFIRMER,
        };

        if ($data['action'] === 'confirmer') {
            $update['confirmed_at'] = now();
        } elseif ($data['action'] === 'annuler') {
            $update['cancelled_at'] = now();
        } elseif ($data['action'] === 'rappeler') {
            $update['callback_at'] = $data['callback_at'] ?? now()->addHours(2);
        }

        $order->update($update);

        OrderStatusLog::create([
            'order_id' => $order->id,
            'user_id' => $request->user()->id,
            'from_status' => $oldStatus,
            'to_status' => $update['status'],
            'note' => $data['call_note'] ?? null,
        ]);

        return redirect()->route('confirmation.index')->with('success', 'Commande '.$order->order_number.' mise à jour.');
    }

    public function stats(): View
    {
        $agents = User::whereIn('role', ['confirmation', 'admin'])
            ->withCount([
                'confirmedOrders as confirmed_count' => fn ($q) => $q->where('status', Order::STATUS_CONFIRMEE),
                'confirmedOrders as cancelled_count' => fn ($q) => $q->where('status', Order::STATUS_ANNULEE),
                'confirmedOrders as refused_count' => fn ($q) => $q->where('status', Order::STATUS_REFUSEE),
                'confirmedOrders as total_count',
            ])
            ->get();

        return view('confirmation.stats', compact('agents'));
    }
}
