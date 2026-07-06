@extends('layouts.app')

@section('title', 'Confirmation des commandes')
@section('page-title', 'Confirmation des commandes')

@section('content')
    <div class="card mb-4">
        <div class="flex gap-3">
            <a href="{{ route('confirmation.index', ['filter' => 'a_appeler']) }}" class="btn {{ $filter === 'a_appeler' ? 'btn-primary' : 'btn-outline' }} btn-sm">À appeler</a>
            <a href="{{ route('confirmation.index', ['filter' => 'rappels']) }}" class="btn {{ $filter === 'rappels' ? 'btn-primary' : 'btn-outline' }} btn-sm">Rappels programmés</a>
            <a href="{{ route('confirmation.index', ['filter' => 'traitees']) }}" class="btn {{ $filter === 'traitees' ? 'btn-primary' : 'btn-outline' }} btn-sm">Mes commandes traitées</a>
            <a href="{{ route('confirmation.stats') }}" class="btn btn-outline btn-sm"><x-icon name="chart" /> Statistiques agents</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Commandes ({{ $orders->total() }})</div>
        </div>
        <div class="flex" style="flex-direction:column;gap:16px;">
            @forelse($orders as $order)
                <div class="card" style="background:var(--bg-elevated);">
                    <div class="flex justify-between items-center mb-3">
                        <div>
                            <div style="font-weight:700;">{{ $order->customer_name }} — {{ $order->order_number }}</div>
                            <div class="text-sm text-muted flex items-center gap-2">
                                <x-icon name="phone" style="width:13px;height:13px;" /> {{ $order->phone }} &nbsp;·&nbsp; {{ $order->city }}
                            </div>
                        </div>
                        <span class="badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span>
                    </div>
                    <div class="text-sm mb-3">
                        Produit: <strong>{{ $order->product->name ?? '—' }}</strong> × {{ $order->quantity }} —
                        Total: <strong>{{ number_format($order->total_price, 2) }} {{ $settings->currency ?? 'MAD' }}</strong>
                    </div>

                    <form method="POST" action="{{ route('confirmation.update', $order) }}" class="flex gap-3" style="flex-wrap:wrap;align-items:flex-end;">
                        @csrf
                        <div class="form-group" style="margin-bottom:0;flex:1;min-width:200px;">
                            <label class="form-label">Note d'appel</label>
                            <input type="text" name="call_note" class="form-control" value="{{ old('call_note', $order->call_note) }}" placeholder="Notes de l'appel...">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label">Date de rappel</label>
                            <input type="datetime-local" name="callback_at" class="form-control">
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" name="action" value="confirmer" class="btn btn-success btn-sm"><x-icon name="check" /> Confirmer</button>
                            <button type="submit" name="action" value="rappeler" class="btn btn-outline btn-sm"><x-icon name="clock" /> Rappeler</button>
                            <button type="submit" name="action" value="refuser" class="btn btn-danger btn-sm"><x-icon name="x" /> Refuser</button>
                            <button type="submit" name="action" value="annuler" class="btn btn-danger btn-sm">Annuler</button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="table-empty">Aucune commande à traiter dans cette liste.</div>
            @endforelse
        </div>
        <div class="pagination-wrap">{{ $orders->links() }}</div>
    </div>
@endsection
