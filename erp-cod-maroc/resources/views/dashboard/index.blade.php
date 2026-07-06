@extends('layouts.app')

@section('title', 'Tableau de bord')
@section('page-title', 'Tableau de bord')

@section('content')
    @if($pendingCallbacks > 0 || $lowStockProducts->count() > 0)
        <div class="card mb-6" style="border-color: rgba(245,158,11,0.35);">
            <div class="flex items-center gap-3">
                <div class="stat-icon" style="background:var(--warning-soft);color:#fcd34d;"><x-icon name="alert" /></div>
                <div>
                    <div style="font-weight:700;">Alertes importantes</div>
                    <div class="text-sm text-muted">
                        @if($pendingCallbacks > 0) {{ $pendingCallbacks }} rappel(s) client à effectuer aujourd'hui. @endif
                        @if($lowStockProducts->count() > 0) {{ $lowStockProducts->count() }} produit(s) en stock faible. @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon"><x-icon name="money" /></div>
            <div class="stat-label">Chiffre d'affaires</div>
            <div class="stat-value">{{ number_format($revenue, 2) }} {{ $settings->currency ?? 'MAD' }}</div>
            <div class="stat-trend flat">Commandes livrées</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><x-icon name="orders" /></div>
            <div class="stat-label">Commandes du jour</div>
            <div class="stat-value">{{ $ordersToday }}</div>
            <div class="stat-trend flat">Total: {{ $total }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><x-icon name="check" /></div>
            <div class="stat-label">Confirmées</div>
            <div class="stat-value">{{ $confirmed }}</div>
            <div class="stat-trend up">Taux confirmation {{ $confirmationRate }}%</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><x-icon name="delivery" /></div>
            <div class="stat-label">Livrées</div>
            <div class="stat-value">{{ $delivered }}</div>
            <div class="stat-trend up">Taux livraison {{ $deliveryRate }}%</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:var(--danger-soft);color:#fca5a5;"><x-icon name="x" /></div>
            <div class="stat-label">Annulées</div>
            <div class="stat-value">{{ $cancelled }}</div>
            <div class="stat-trend down">À surveiller</div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <div class="card-title">Ventes des 14 derniers jours</div>
                    <div class="card-subtitle">Nombre de commandes et chiffre d'affaires</div>
                </div>
            </div>
            @php
                $max = max(array_merge($chartOrders, [1]));
            @endphp
            <div class="flex items-center gap-2" style="height:180px;align-items:flex-end;">
                @foreach($chartLabels as $i => $label)
                    <div class="flex" style="flex-direction:column;align-items:center;flex:1;gap:6px;">
                        <div style="width:100%;max-width:22px;background:linear-gradient(180deg,var(--gold-light),var(--gold-dark));border-radius:6px 6px 0 0;height:{{ $max > 0 ? max(4, $chartOrders[$i] / $max * 140) : 4 }}px;" title="{{ $chartOrders[$i] }} commandes"></div>
                        <div style="font-size:10px;color:var(--text-faint);">{{ $label }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="card-title">Répartition des commandes</div>
            </div>
            <ul class="flex" style="flex-direction:column;gap:12px;">
                <li class="flex justify-between"><span class="text-muted text-sm">Confirmées</span><span class="badge badge-gold">{{ $confirmed }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Livrées</span><span class="badge badge-success">{{ $delivered }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Annulées / Refusées</span><span class="badge badge-danger">{{ $cancelled }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Total</span><span class="badge badge-gray">{{ $total }}</span></li>
            </ul>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <div class="card-title">Dernières commandes</div>
            <a href="{{ route('orders.index') }}" class="btn btn-outline btn-sm">Voir tout</a>
        </div>
        <div class="table-wrap">
            <table class="table-premium">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Client</th>
                        <th>Produit</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($latestOrders as $order)
                        <tr>
                            <td>{{ $order->order_number }}</td>
                            <td>{{ $order->customer_name }}</td>
                            <td>{{ $order->product->name ?? '—' }}</td>
                            <td>{{ number_format($order->total_price, 2) }} {{ $settings->currency ?? 'MAD' }}</td>
                            <td><span class="badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                            <td class="text-muted text-sm">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty">Aucune commande pour le moment.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
