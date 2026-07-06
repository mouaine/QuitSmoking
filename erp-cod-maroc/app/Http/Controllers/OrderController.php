<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::with('product')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('city'), fn ($q) => $q->where('city', 'like', '%'.$request->city.'%'))
            ->when($request->filled('search'), fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('customer_name', 'like', '%'.$request->search.'%')
                    ->orWhere('phone', 'like', '%'.$request->search.'%')
                    ->orWhere('order_number', 'like', '%'.$request->search.'%');
            }))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $statuses = Order::statusLabels();

        return view('orders.index', compact('orders', 'statuses'));
    }

    public function create(): View
    {
        $products = Product::where('status', 'active')->orderBy('name')->get();

        return view('orders.form', ['order' => new Order, 'products' => $products]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'city' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $product = Product::findOrFail($data['product_id']);
        $unitPrice = $product->effective_price;
        $deliveryFee = (float) ($data['delivery_fee'] ?? Setting::current()->default_delivery_fee);

        $order = Order::create([
            'order_number' => 'CMD-'.strtoupper(Str::random(8)),
            'customer_name' => $data['customer_name'],
            'phone' => $data['phone'],
            'city' => $data['city'],
            'address' => $data['address'] ?? null,
            'product_id' => $product->id,
            'quantity' => $data['quantity'],
            'unit_price' => $unitPrice,
            'delivery_fee' => $deliveryFee,
            'total_price' => $unitPrice * $data['quantity'] + $deliveryFee,
            'source' => 'manuel',
            'status' => Order::STATUS_NOUVELLE,
            'notes' => $data['notes'] ?? null,
        ]);

        OrderStatusLog::create([
            'order_id' => $order->id,
            'user_id' => $request->user()->id,
            'to_status' => Order::STATUS_NOUVELLE,
            'note' => 'Commande créée manuellement.',
        ]);

        return redirect()->route('orders.index')->with('success', 'Commande créée avec succès.');
    }

    public function show(Order $order): View
    {
        $order->load('product', 'landingPage', 'confirmationAgent', 'deliveryAgent', 'statusLogs.user', 'payments');

        return view('orders.show', compact('order'));
    }

    public function edit(Order $order): View
    {
        $products = Product::where('status', 'active')->orderBy('name')->get();

        return view('orders.form', compact('order', 'products'));
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'city' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:'.implode(',', array_keys(Order::statusLabels()))],
            'notes' => ['nullable', 'string'],
        ]);

        $oldStatus = $order->status;
        $deliveryFee = (float) ($data['delivery_fee'] ?? 0);
        $data['delivery_fee'] = $deliveryFee;
        $data['total_price'] = $order->unit_price * $data['quantity'] + $deliveryFee;

        $order->update($data);

        if ($oldStatus !== $data['status']) {
            OrderStatusLog::create([
                'order_id' => $order->id,
                'user_id' => $request->user()->id,
                'from_status' => $oldStatus,
                'to_status' => $data['status'],
                'note' => 'Statut modifié depuis la fiche commande.',
            ]);
        }

        return redirect()->route('orders.index')->with('success', 'Commande mise à jour avec succès.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $order->delete();

        return redirect()->route('orders.index')->with('success', 'Commande supprimée.');
    }
}
