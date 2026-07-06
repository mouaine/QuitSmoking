@extends('layouts.app')

@section('title', $order->exists ? 'Modifier la commande' : 'Nouvelle commande')
@section('page-title', $order->exists ? 'Modifier la commande' : 'Nouvelle commande')

@section('content')
    <div class="card" style="max-width:720px;">
        <form method="POST" action="{{ $order->exists ? route('orders.update', $order) : route('orders.store') }}">
            @csrf
            @if($order->exists) @method('PUT') @endif

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nom du client</label>
                    <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name', $order->customer_name) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Téléphone</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $order->phone) }}" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Ville</label>
                    <input type="text" name="city" class="form-control" value="{{ old('city', $order->city) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Adresse</label>
                    <input type="text" name="address" class="form-control" value="{{ old('address', $order->address) }}">
                </div>
            </div>

            @if(!$order->exists)
                <div class="form-group">
                    <label class="form-label">Produit</label>
                    <select name="product_id" class="form-control" required>
                        <option value="">Sélectionner...</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }} — {{ number_format($product->effective_price, 2) }} {{ $settings->currency ?? 'MAD' }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="form-group">
                    <label class="form-label">Produit</label>
                    <input type="text" class="form-control" value="{{ $order->product->name }}" disabled>
                </div>
            @endif

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Quantité</label>
                    <input type="number" name="quantity" class="form-control" value="{{ old('quantity', $order->quantity ?: 1) }}" min="1" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Frais de livraison</label>
                    <input type="number" step="0.01" name="delivery_fee" class="form-control" value="{{ old('delivery_fee', $order->delivery_fee ?? ($settings->default_delivery_fee ?? 0)) }}">
                </div>
                @if($order->exists)
                    <div class="form-group">
                        <label class="form-label">Statut</label>
                        <select name="status" class="form-control">
                            @foreach(\App\Models\Order::statusLabels() as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', $order->status) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <div class="form-group">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control">{{ old('notes', $order->notes) }}</textarea>
            </div>

            <div class="flex gap-3 mt-3">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="{{ route('orders.index') }}" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    </div>
@endsection
