@extends('layouts.app')

@section('title', 'Exports')
@section('page-title', 'Exports CSV')

@section('content')
    <div class="grid-2">
        <div class="card">
            <div class="card-header"><div class="card-title">Export des commandes</div></div>
            <form method="GET" action="{{ route('exports.orders') }}">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Statut</label>
                        <select name="status" class="form-control">
                            <option value="">Tous</option>
                            @foreach(\App\Models\Order::statusLabels() as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Produit</label>
                        <select name="product_id" class="form-control">
                            <option value="">Tous</option>
                            @foreach($products as $product)
                                <option value="{{ $product->id }}">{{ $product->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Agent</label>
                        <select name="agent_id" class="form-control">
                            <option value="">Tous</option>
                            @foreach($agents as $agent)
                                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Du</label><input type="date" name="date_from" class="form-control"></div>
                    <div class="form-group"><label class="form-label">Au</label><input type="date" name="date_to" class="form-control"></div>
                </div>
                <button type="submit" class="btn btn-primary"><x-icon name="export" /> Exporter les commandes (CSV)</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Export des produits</div></div>
            <form method="GET" action="{{ route('exports.products') }}">
                <div class="form-group">
                    <label class="form-label">Statut</label>
                    <select name="status" class="form-control">
                        <option value="">Tous</option>
                        <option value="active">Actif</option>
                        <option value="inactive">Inactif</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary"><x-icon name="export" /> Exporter les produits (CSV)</button>
            </form>
        </div>

        <div class="card">
            <div class="card-header"><div class="card-title">Export comptabilité</div></div>
            <form method="GET" action="{{ route('exports.accounting') }}">
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Du</label><input type="date" name="date_from" class="form-control"></div>
                    <div class="form-group"><label class="form-label">Au</label><input type="date" name="date_to" class="form-control"></div>
                </div>
                <button type="submit" class="btn btn-primary"><x-icon name="export" /> Exporter la comptabilité (CSV)</button>
            </form>
        </div>
    </div>
@endsection
