@extends('layouts.app')

@section('title', 'Commande '.$order->order_number)
@section('page-title', 'Commande '.$order->order_number)

@section('content')
    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Détails de la commande</div>
                <span class="badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span>
            </div>
            <ul class="flex" style="flex-direction:column;gap:12px;">
                <li class="flex justify-between"><span class="text-muted text-sm">Client</span><span>{{ $order->customer_name }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Téléphone</span><span>{{ $order->phone }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Ville</span><span>{{ $order->city }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Adresse</span><span>{{ $order->address ?: '—' }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Produit</span><span>{{ $order->product->name ?? '—' }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Quantité</span><span>{{ $order->quantity }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Prix unitaire</span><span>{{ number_format($order->unit_price, 2) }} {{ $settings->currency ?? 'MAD' }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Frais de livraison</span><span>{{ number_format($order->delivery_fee, 2) }} {{ $settings->currency ?? 'MAD' }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Total</span><span style="font-weight:700;">{{ number_format($order->total_price, 2) }} {{ $settings->currency ?? 'MAD' }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Source</span><span>{{ $order->source }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Agent confirmation</span><span>{{ $order->confirmationAgent->name ?? '—' }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Agent livraison</span><span>{{ $order->deliveryAgent->name ?? '—' }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Transporteur</span><span>{{ $order->carrier ?: '—' }}</span></li>
                <li class="flex justify-between"><span class="text-muted text-sm">Tracking</span><span>{{ $order->tracking_number ?: '—' }}</span></li>
            </ul>
            @if($order->notes)
                <div class="divider" style="margin:16px 0;"></div>
                <div class="text-sm text-muted">Notes</div>
                <p class="mt-3">{{ $order->notes }}</p>
            @endif
            <div class="flex gap-3 mt-3">
                <a href="{{ route('orders.edit', $order) }}" class="btn btn-primary">Modifier</a>
                <a href="{{ route('orders.index') }}" class="btn btn-outline">Retour</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Historique</div></div>
            <ul class="flex" style="flex-direction:column;gap:14px;">
                @forelse($order->statusLogs as $log)
                    <li>
                        <div class="flex items-center gap-2">
                            <span class="badge status-{{ $log->to_status }}">{{ \App\Models\Order::statusLabels()[$log->to_status] ?? $log->to_status }}</span>
                            <span class="text-sm text-muted">{{ $log->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                        @if($log->note)
                            <p class="text-sm mt-3" style="color:var(--text-muted);">{{ $log->note }}</p>
                        @endif
                        @if($log->user)
                            <p class="text-sm" style="color:var(--text-faint);">par {{ $log->user->name }}</p>
                        @endif
                    </li>
                @empty
                    <li class="text-muted text-sm">Aucun historique.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
