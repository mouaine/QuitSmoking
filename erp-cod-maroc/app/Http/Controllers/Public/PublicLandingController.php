<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicLandingController extends Controller
{
    public function show(string $slug): View
    {
        $landingPage = LandingPage::with('product')
            ->where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        $landingPage->increment('views_count');

        $settings = Setting::current();

        return view('public.landing', compact('landingPage', 'settings'));
    }

    public function storeOrder(Request $request, string $slug): RedirectResponse
    {
        $landingPage = LandingPage::with('product')
            ->where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'city' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $settings = Setting::current();
        $product = $landingPage->product;
        $unitPrice = $product->effective_price;
        $deliveryFee = (float) $settings->default_delivery_fee;
        $total = $unitPrice * $data['quantity'] + $deliveryFee;

        $order = Order::create([
            'order_number' => 'CMD-'.strtoupper(Str::random(8)),
            'customer_name' => $data['customer_name'],
            'phone' => $data['phone'],
            'city' => $data['city'],
            'address' => $data['address'] ?? null,
            'product_id' => $product->id,
            'landing_page_id' => $landingPage->id,
            'quantity' => $data['quantity'],
            'unit_price' => $unitPrice,
            'delivery_fee' => $deliveryFee,
            'total_price' => $total,
            'source' => 'landing_page',
            'status' => Order::STATUS_NOUVELLE,
        ]);

        OrderStatusLog::create([
            'order_id' => $order->id,
            'to_status' => Order::STATUS_NOUVELLE,
            'note' => 'Commande créée depuis la landing page publique.',
        ]);

        return redirect()->route('landing.show', $slug)->with('success', 'Votre commande #'.$order->order_number.' a bien été enregistrée. Notre équipe vous contactera très bientôt.');
    }
}
