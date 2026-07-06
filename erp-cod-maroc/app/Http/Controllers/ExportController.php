<?php

namespace App\Http\Controllers;

use App\Models\AccountingExpense;
use App\Models\AccountingPayment;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function index(): View
    {
        $agents = User::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        return view('exports.index', compact('agents', 'products'));
    }

    public function orders(Request $request): StreamedResponse
    {
        $orders = Order::with('product', 'confirmationAgent', 'deliveryAgent')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->product_id))
            ->when($request->filled('agent_id'), fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('confirmation_agent_id', $request->agent_id)->orWhere('delivery_agent_id', $request->agent_id);
            }))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date_to))
            ->get();

        return $this->csvResponse('commandes.csv', [
            'N° commande', 'Client', 'Téléphone', 'Ville', 'Produit', 'Quantité', 'Prix unitaire',
            'Frais livraison', 'Total', 'Statut', 'Source', 'Agent confirmation', 'Agent livraison', 'Date',
        ], $orders->map(fn ($o) => [
            $o->order_number, $o->customer_name, $o->phone, $o->city, $o->product->name ?? '', $o->quantity,
            $o->unit_price, $o->delivery_fee, $o->total_price, $o->statusLabel(), $o->source,
            $o->confirmationAgent->name ?? '', $o->deliveryAgent->name ?? '', $o->created_at->format('d/m/Y H:i'),
        ]));
    }

    public function products(Request $request): StreamedResponse
    {
        $products = Product::when($request->filled('status'), fn ($q) => $q->where('status', $request->status))->get();

        return $this->csvResponse('produits.csv', [
            'Nom', 'Prix', 'Prix promo', 'Coût', 'Stock', 'Statut',
        ], $products->map(fn ($p) => [
            $p->name, $p->price, $p->promo_price, $p->cost_price, $p->stock, $p->status,
        ]));
    }

    public function accounting(Request $request): StreamedResponse
    {
        $expenses = AccountingExpense::when($request->filled('date_from'), fn ($q) => $q->whereDate('expense_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('expense_date', '<=', $request->date_to))
            ->get()
            ->map(fn ($e) => ['Dépense', $e->label, $e->category, $e->amount, $e->expense_date->format('d/m/Y')]);

        $payments = AccountingPayment::with('order')
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('payment_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('payment_date', '<=', $request->date_to))
            ->get()
            ->map(fn ($p) => ['Paiement', $p->order->order_number ?? '', $p->method, $p->amount, $p->payment_date->format('d/m/Y')]);

        return $this->csvResponse('comptabilite.csv', [
            'Type', 'Libellé / Commande', 'Catégorie / Méthode', 'Montant', 'Date',
        ], $expenses->concat($payments));
    }

    private function csvResponse(string $filename, array $headers, $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');
            fputs($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
