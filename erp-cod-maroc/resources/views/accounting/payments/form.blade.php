@extends('layouts.app')

@section('title', $payment->exists ? 'Modifier le paiement' : 'Nouveau paiement')
@section('page-title', $payment->exists ? 'Modifier le paiement' : 'Nouveau paiement')

@section('content')
    <div class="card" style="max-width:600px;">
        <form method="POST" action="{{ $payment->exists ? route('accounting.payments.update', $payment) : route('accounting.payments.store') }}">
            @csrf
            @if($payment->exists) @method('PUT') @endif

            <div class="form-group">
                <label class="form-label">Commande liée (optionnel)</label>
                <select name="order_id" class="form-control">
                    <option value="">Aucune</option>
                    @foreach($orders as $order)
                        <option value="{{ $order->id }}" @selected(old('order_id', $payment->order_id) == $order->id)>{{ $order->order_number }} — {{ $order->customer_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Montant ({{ $settings->currency ?? 'MAD' }})</label>
                    <input type="number" step="0.01" name="amount" class="form-control" value="{{ old('amount', $payment->amount) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Méthode</label>
                    <select name="method" class="form-control">
                        <option value="cash" @selected(old('method', $payment->method ?? 'cash') === 'cash')>Espèces</option>
                        <option value="virement" @selected(old('method', $payment->method) === 'virement')>Virement</option>
                        <option value="autre" @selected(old('method', $payment->method) === 'autre')>Autre</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Date</label>
                    <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', optional($payment->payment_date)->toDateString() ?? now()->toDateString()) }}" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Note</label>
                <textarea name="note" class="form-control">{{ old('note', $payment->note) }}</textarea>
            </div>
            <div class="flex gap-3 mt-3">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="{{ route('accounting.payments.index') }}" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    </div>
@endsection
