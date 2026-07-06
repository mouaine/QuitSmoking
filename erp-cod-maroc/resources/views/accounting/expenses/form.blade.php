@extends('layouts.app')

@section('title', $expense->exists ? 'Modifier la dépense' : 'Nouvelle dépense')
@section('page-title', $expense->exists ? 'Modifier la dépense' : 'Nouvelle dépense')

@section('content')
    <div class="card" style="max-width:600px;">
        <form method="POST" action="{{ $expense->exists ? route('accounting.expenses.update', $expense) : route('accounting.expenses.store') }}">
            @csrf
            @if($expense->exists) @method('PUT') @endif

            <div class="form-group">
                <label class="form-label">Libellé</label>
                <input type="text" name="label" class="form-control" value="{{ old('label', $expense->label) }}" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Catégorie</label>
                    <select name="category" class="form-control">
                        @foreach(['produit'=>'Produit','publicite'=>'Publicité','livraison'=>'Livraison','salaire'=>'Salaire','autre'=>'Autre'] as $key => $label)
                            <option value="{{ $key }}" @selected(old('category', $expense->category ?? 'autre') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Montant ({{ $settings->currency ?? 'MAD' }})</label>
                    <input type="number" step="0.01" name="amount" class="form-control" value="{{ old('amount', $expense->amount) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Date</label>
                    <input type="date" name="expense_date" class="form-control" value="{{ old('expense_date', optional($expense->expense_date)->toDateString() ?? now()->toDateString()) }}" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Note</label>
                <textarea name="note" class="form-control">{{ old('note', $expense->note) }}</textarea>
            </div>
            <div class="flex gap-3 mt-3">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="{{ route('accounting.expenses.index') }}" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    </div>
@endsection
