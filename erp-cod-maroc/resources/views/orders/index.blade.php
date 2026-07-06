@extends('layouts.app')

@section('title', 'Commandes')
@section('page-title', 'Commandes COD')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Liste des commandes</div>
                <div class="card-subtitle">{{ $orders->total() }} commande(s)</div>
            </div>
            <a href="{{ route('orders.create') }}" class="btn btn-primary"><x-icon name="plus" /> Nouvelle commande</a>
        </div>

        <form method="GET" class="form-row mb-4">
            <div class="form-group" style="margin-bottom:0;">
                <input type="text" name="search" class="form-control" placeholder="Client, tél, n° commande..." value="{{ request('search') }}">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <input type="text" name="city" class="form-control" placeholder="Ville" value="{{ request('city') }}">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <select name="status" class="form-control">
                    <option value="">Tous les statuts</option>
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <button class="btn btn-outline w-full">Filtrer</button>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table-premium">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Client</th>
                        <th>Téléphone</th>
                        <th>Ville</th>
                        <th>Produit</th>
                        <th>Qté</th>
                        <th>Total</th>
                        <th>Source</th>
                        <th>Statut</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>{{ $order->order_number }}</td>
                            <td>{{ $order->customer_name }}</td>
                            <td>{{ $order->phone }}</td>
                            <td>{{ $order->city }}</td>
                            <td>{{ $order->product->name ?? '—' }}</td>
                            <td>{{ $order->quantity }}</td>
                            <td>{{ number_format($order->total_price, 2) }} {{ $settings->currency ?? 'MAD' }}</td>
                            <td><span class="badge badge-gray">{{ $order->source }}</span></td>
                            <td><span class="badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                            <td>
                                <div class="flex gap-2">
                                    <a href="{{ route('orders.show', $order) }}" class="btn btn-outline btn-sm"><x-icon name="eye" /></a>
                                    <a href="{{ route('orders.edit', $order) }}" class="btn btn-outline btn-sm"><x-icon name="edit" /></a>
                                    <form method="POST" action="{{ route('orders.destroy', $order) }}" data-confirm="Supprimer cette commande ?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm"><x-icon name="trash" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="table-empty">Aucune commande trouvée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $orders->links() }}</div>
    </div>
@endsection
