@extends('layouts.app')

@section('title', $product->exists ? 'Modifier le produit' : 'Nouveau produit')
@section('page-title', $product->exists ? 'Modifier le produit' : 'Nouveau produit')

@section('content')
    <div class="card" style="max-width:760px;">
        <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data">
            @csrf
            @if($product->exists) @method('PUT') @endif

            <div class="form-group">
                <label class="form-label">Nom du produit</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $product->name) }}" required>
            </div>

            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control">{{ old('description', $product->description) }}</textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Prix ({{ $settings->currency ?? 'MAD' }})</label>
                    <input type="number" step="0.01" name="price" class="form-control" value="{{ old('price', $product->price) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Prix promotionnel</label>
                    <input type="number" step="0.01" name="promo_price" class="form-control" value="{{ old('promo_price', $product->promo_price) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Coût de revient</label>
                    <input type="number" step="0.01" name="cost_price" class="form-control" value="{{ old('cost_price', $product->cost_price) }}">
                    <div class="form-hint">Utilisé pour calculer la marge par commande.</div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Stock</label>
                    <input type="number" name="stock" class="form-control" value="{{ old('stock', $product->stock) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Statut</label>
                    <select name="status" class="form-control">
                        <option value="active" @selected(old('status', $product->status) === 'active')>Actif</option>
                        <option value="inactive" @selected(old('status', $product->status) === 'inactive')>Inactif</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Image du produit</label>
                @if($product->image)
                    <img src="{{ asset('storage/'.$product->image) }}" style="width:80px;height:80px;object-fit:cover;border-radius:10px;margin-bottom:10px;">
                @endif
                <input type="file" name="image" class="form-control" accept="image/*">
            </div>

            <div class="flex gap-3 mt-3">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    </div>
@endsection
