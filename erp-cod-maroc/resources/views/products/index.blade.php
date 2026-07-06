@extends('layouts.app')

@section('title', 'Produits')
@section('page-title', 'Produits')

@section('content')
    <div class="card">
        <div class="card-header">
            <div>
                <div class="card-title">Catalogue produits</div>
                <div class="card-subtitle">{{ $products->total() }} produit(s)</div>
            </div>
            <a href="{{ route('products.create') }}" class="btn btn-primary"><x-icon name="plus" /> Ajouter un produit</a>
        </div>

        <form method="GET" class="form-row mb-4">
            <div class="form-group" style="margin-bottom:0;">
                <input type="text" name="search" class="form-control" placeholder="Rechercher un produit..." value="{{ request('search') }}">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <select name="status" class="form-control">
                    <option value="">Tous les statuts</option>
                    <option value="active" @selected(request('status')==='active')>Actif</option>
                    <option value="inactive" @selected(request('status')==='inactive')>Inactif</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <button class="btn btn-outline w-full">Filtrer</button>
            </div>
        </form>

        <div class="table-wrap">
            <table class="table-premium">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Nom</th>
                        <th>Prix</th>
                        <th>Prix promo</th>
                        <th>Stock</th>
                        <th>Statut</th>
                        <th>Landing pages</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td>
                                @if($product->image)
                                    <img src="{{ asset('storage/'.$product->image) }}" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:8px;">
                                @else
                                    <div style="width:44px;height:44px;border-radius:8px;background:var(--bg-elevated);"></div>
                                @endif
                            </td>
                            <td>{{ $product->name }}</td>
                            <td>{{ number_format($product->price, 2) }} {{ $settings->currency ?? 'MAD' }}</td>
                            <td>{{ $product->promo_price ? number_format($product->promo_price, 2).' '.($settings->currency ?? 'MAD') : '—' }}</td>
                            <td>{{ $product->stock }}</td>
                            <td>
                                <span class="badge {{ $product->status === 'active' ? 'badge-success' : 'badge-gray' }}">
                                    {{ $product->status === 'active' ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                            <td>{{ $product->landingPages()->count() }}</td>
                            <td>
                                <div class="flex gap-2">
                                    <a href="{{ route('products.edit', $product) }}" class="btn btn-outline btn-sm"><x-icon name="edit" /></a>
                                    <form method="POST" action="{{ route('products.destroy', $product) }}" data-confirm="Supprimer ce produit ?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm"><x-icon name="trash" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="table-empty">Aucun produit. Commencez par en ajouter un.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $products->links() }}</div>
    </div>
@endsection
