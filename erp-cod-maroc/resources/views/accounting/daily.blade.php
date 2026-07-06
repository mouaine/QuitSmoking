@extends('layouts.app')

@section('title', 'Rapport journalier')
@section('page-title', 'Rapport journalier')

@section('content')
    <div class="card mb-4">
        <form method="GET" class="flex gap-3 items-center">
            <input type="date" name="date" class="form-control" value="{{ $date->toDateString() }}" style="max-width:220px;">
            <button class="btn btn-outline">Afficher</button>
        </form>
    </div>

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-label">Chiffre d'affaires</div>
            <div class="stat-value">{{ number_format($summary['revenue'], 2) }} {{ $settings->currency ?? 'MAD' }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Dépenses</div>
            <div class="stat-value">{{ number_format($summary['expenses'], 2) }} {{ $settings->currency ?? 'MAD' }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Bénéfice net</div>
            <div class="stat-value">{{ number_format($summary['net_profit'], 2) }} {{ $settings->currency ?? 'MAD' }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Commandes livrées</div>
            <div class="stat-value">{{ $summary['orders_count'] }}</div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div class="card-title">Commandes livrées le {{ $date->format('d/m/Y') }}</div></div>
        <div class="table-wrap">
            <table class="table-premium">
                <thead><tr><th>N°</th><th>Client</th><th>Produit</th><th>Total</th><th>Marge</th></tr></thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>{{ $order->order_number }}</td>
                            <td>{{ $order->customer_name }}</td>
                            <td>{{ $order->product->name ?? '—' }}</td>
                            <td>{{ number_format($order->total_price, 2) }} {{ $settings->currency ?? 'MAD' }}</td>
                            <td>{{ number_format($order->margin(), 2) }} {{ $settings->currency ?? 'MAD' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="table-empty">Aucune commande livrée ce jour.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
