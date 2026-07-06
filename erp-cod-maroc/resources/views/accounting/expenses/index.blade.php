@extends('layouts.app')

@section('title', 'Dépenses')
@section('page-title', 'Dépenses')

@section('content')
    <div class="card">
        <div class="card-header">
            <div class="card-title">Dépenses ({{ $expenses->total() }})</div>
            <a href="{{ route('accounting.expenses.create') }}" class="btn btn-primary"><x-icon name="plus" /> Ajouter une dépense</a>
        </div>

        <form method="GET" class="form-row mb-4">
            <div class="form-group" style="margin-bottom:0;">
                <select name="category" class="form-control">
                    <option value="">Toutes les catégories</option>
                    @foreach(['produit','publicite','livraison','salaire','autre'] as $cat)
                        <option value="{{ $cat }}" @selected(request('category')===$cat)>{{ ucfirst($cat) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;"><input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}"></div>
            <div class="form-group" style="margin-bottom:0;"><input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}"></div>
            <div class="form-group" style="margin-bottom:0;"><button class="btn btn-outline w-full">Filtrer</button></div>
        </form>

        <div class="table-wrap">
            <table class="table-premium">
                <thead><tr><th>Libellé</th><th>Catégorie</th><th>Montant</th><th>Date</th><th>Créé par</th><th></th></tr></thead>
                <tbody>
                    @forelse($expenses as $expense)
                        <tr>
                            <td>{{ $expense->label }}</td>
                            <td><span class="badge badge-gray">{{ $expense->category }}</span></td>
                            <td>{{ number_format($expense->amount, 2) }} {{ $settings->currency ?? 'MAD' }}</td>
                            <td class="text-sm text-muted">{{ $expense->expense_date->format('d/m/Y') }}</td>
                            <td class="text-sm text-muted">{{ $expense->creator->name ?? '—' }}</td>
                            <td>
                                <div class="flex gap-2">
                                    <a href="{{ route('accounting.expenses.edit', $expense) }}" class="btn btn-outline btn-sm"><x-icon name="edit" /></a>
                                    <form method="POST" action="{{ route('accounting.expenses.destroy', $expense) }}" data-confirm="Supprimer cette dépense ?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm"><x-icon name="trash" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty">Aucune dépense enregistrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $expenses->links() }}</div>
    </div>
@endsection
