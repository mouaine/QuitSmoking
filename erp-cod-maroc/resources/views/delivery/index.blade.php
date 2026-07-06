@extends('layouts.app')

@section('title', 'Livraison')
@section('page-title', 'Gestion des livraisons')

@section('content')
    <div class="card mb-4">
        <div class="flex gap-3">
            <a href="{{ route('delivery.index', ['filter' => 'a_expedier']) }}" class="btn {{ $filter === 'a_expedier' ? 'btn-primary' : 'btn-outline' }} btn-sm">À expédier</a>
            <a href="{{ route('delivery.index', ['filter' => 'expediees']) }}" class="btn {{ $filter === 'expediees' ? 'btn-primary' : 'btn-outline' }} btn-sm">Expédiées</a>
            <a href="{{ route('delivery.index', ['filter' => 'livrees']) }}" class="btn {{ $filter === 'livrees' ? 'btn-primary' : 'btn-outline' }} btn-sm">Livrées</a>
            <a href="{{ route('delivery.index', ['filter' => 'retours']) }}" class="btn {{ $filter === 'retours' ? 'btn-primary' : 'btn-outline' }} btn-sm">Retours</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div class="card-title">Commandes ({{ $orders->total() }})</div></div>
        <div class="flex" style="flex-direction:column;gap:16px;">
            @forelse($orders as $order)
                <div class="card" style="background:var(--bg-elevated);">
                    <div class="flex justify-between items-center mb-3">
                        <div>
                            <div style="font-weight:700;">{{ $order->customer_name }} — {{ $order->order_number }}</div>
                            <div class="text-sm text-muted">{{ $order->city }} · {{ $order->address }}</div>
                        </div>
                        <span class="badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span>
                    </div>
                    <div class="text-sm mb-3">
                        Produit: <strong>{{ $order->product->name ?? '—' }}</strong> × {{ $order->quantity }} —
                        Frais livraison: <strong>{{ number_format($order->delivery_fee, 2) }} {{ $settings->currency ?? 'MAD' }}</strong>
                        @if($order->tracking_number) — Tracking: <strong>{{ $order->tracking_number }}</strong> ({{ $order->carrier }}) @endif
                    </div>

                    <form method="POST" action="{{ route('delivery.update', $order) }}" class="flex gap-3" style="flex-wrap:wrap;align-items:flex-end;">
                        @csrf
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Transporteur</label>
                            <input type="text" name="carrier" class="form-control" value="{{ $order->carrier }}" placeholder="Ex: Amana, Speedaf...">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">N° de suivi</label>
                            <input type="text" name="tracking_number" class="form-control" value="{{ $order->tracking_number }}">
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" name="action" value="expedier" class="btn btn-outline btn-sm">Expédier</button>
                            <button type="submit" name="action" value="livrer" class="btn btn-success btn-sm"><x-icon name="check" /> Livrée</button>
                            <button type="submit" name="action" value="retour" class="btn btn-danger btn-sm">Retour</button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="table-empty">Aucune commande dans cette liste.</div>
            @endforelse
        </div>
        <div class="pagination-wrap">{{ $orders->links() }}</div>
    </div>
@endsection
