@extends('layouts.app')

@section('title', 'Paiements')
@section('page-title', 'Paiements reçus')

@section('content')
    <div class="card">
        <div class="card-header">
            <div class="card-title">Paiements ({{ $payments->total() }})</div>
            <a href="{{ route('accounting.payments.create') }}" class="btn btn-primary"><x-icon name="plus" /> Ajouter un paiement</a>
        </div>

        <form method="GET" class="form-row mb-4">
            <div class="form-group" style="margin-bottom:0;"><input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}"></div>
            <div class="form-group" style="margin-bottom:0;"><input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}"></div>
            <div class="form-group" style="margin-bottom:0;"><button class="btn btn-outline w-full">Filtrer</button></div>
        </form>

        <div class="table-wrap">
            <table class="table-premium">
                <thead><tr><th>Commande</th><th>Client</th><th>Méthode</th><th>Montant</th><th>Date</th><th></th></tr></thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td>{{ $payment->order->order_number ?? '—' }}</td>
                            <td>{{ $payment->order->customer_name ?? '—' }}</td>
                            <td><span class="badge badge-gray">{{ $payment->method }}</span></td>
                            <td>{{ number_format($payment->amount, 2) }} {{ $settings->currency ?? 'MAD' }}</td>
                            <td class="text-sm text-muted">{{ $payment->payment_date->format('d/m/Y') }}</td>
                            <td>
                                <div class="flex gap-2">
                                    <a href="{{ route('accounting.payments.edit', $payment) }}" class="btn btn-outline btn-sm"><x-icon name="edit" /></a>
                                    <form method="POST" action="{{ route('accounting.payments.destroy', $payment) }}" data-confirm="Supprimer ce paiement ?">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm"><x-icon name="trash" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty">Aucun paiement enregistré.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $payments->links() }}</div>
    </div>
@endsection
