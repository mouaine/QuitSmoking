@extends('layouts.app')

@section('title', 'Comptabilité')
@section('page-title', 'Comptabilité')

@section('content')
    <div class="flex gap-3 mb-4">
        <a href="{{ route('accounting.daily') }}" class="btn btn-outline btn-sm">Rapport journalier</a>
        <a href="{{ route('accounting.monthly') }}" class="btn btn-outline btn-sm">Rapport mensuel</a>
        <a href="{{ route('accounting.expenses.index') }}" class="btn btn-outline btn-sm">Dépenses</a>
        <a href="{{ route('accounting.payments.index') }}" class="btn btn-outline btn-sm">Paiements</a>
        <a href="{{ route('exports.accounting') }}" class="btn btn-outline btn-sm"><x-icon name="export" /> Export CSV</a>
    </div>

    <div class="card-subtitle mb-3">Résumé du mois en cours</div>
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon"><x-icon name="money" /></div>
            <div class="stat-label">Chiffre d'affaires</div>
            <div class="stat-value">{{ number_format($summary['revenue'], 2) }} {{ $settings->currency ?? 'MAD' }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon" style="background:var(--danger-soft);color:#fca5a5;"><x-icon name="accounting" /></div>
            <div class="stat-label">Dépenses</div>
            <div class="stat-value">{{ number_format($summary['expenses'], 2) }} {{ $settings->currency ?? 'MAD' }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><x-icon name="check" /></div>
            <div class="stat-label">Paiements reçus</div>
            <div class="stat-value">{{ number_format($summary['payments'], 2) }} {{ $settings->currency ?? 'MAD' }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><x-icon name="chart" /></div>
            <div class="stat-label">Bénéfice net</div>
            <div class="stat-value">{{ number_format($summary['net_profit'], 2) }} {{ $settings->currency ?? 'MAD' }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><x-icon name="delivery" /></div>
            <div class="stat-label">Frais de livraison</div>
            <div class="stat-value">{{ number_format($summary['delivery_fees'], 2) }} {{ $settings->currency ?? 'MAD' }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><x-icon name="products" /></div>
            <div class="stat-label">Marge (commandes livrées)</div>
            <div class="stat-value">{{ number_format($summary['margin'], 2) }} {{ $settings->currency ?? 'MAD' }}</div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-header">
                <div class="card-title">Dernières dépenses</div>
                <a href="{{ route('accounting.expenses.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> Ajouter</a>
            </div>
            <div class="table-wrap">
                <table class="table-premium">
                    <thead><tr><th>Libellé</th><th>Catégorie</th><th>Montant</th><th>Date</th></tr></thead>
                    <tbody>
                        @forelse($recentExpenses as $expense)
                            <tr>
                                <td>{{ $expense->label }}</td>
                                <td><span class="badge badge-gray">{{ $expense->category }}</span></td>
                                <td>{{ number_format($expense->amount, 2) }} {{ $settings->currency ?? 'MAD' }}</td>
                                <td class="text-sm text-muted">{{ $expense->expense_date->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-empty">Aucune dépense.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-header">
                <div class="card-title">Derniers paiements</div>
                <a href="{{ route('accounting.payments.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" /> Ajouter</a>
            </div>
            <div class="table-wrap">
                <table class="table-premium">
                    <thead><tr><th>Commande</th><th>Méthode</th><th>Montant</th><th>Date</th></tr></thead>
                    <tbody>
                        @forelse($recentPayments as $payment)
                            <tr>
                                <td>{{ $payment->order->order_number ?? '—' }}</td>
                                <td><span class="badge badge-gray">{{ $payment->method }}</span></td>
                                <td>{{ number_format($payment->amount, 2) }} {{ $settings->currency ?? 'MAD' }}</td>
                                <td class="text-sm text-muted">{{ $payment->payment_date->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="table-empty">Aucun paiement.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
