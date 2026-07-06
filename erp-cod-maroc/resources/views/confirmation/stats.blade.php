@extends('layouts.app')

@section('title', 'Statistiques agents confirmation')
@section('page-title', 'Statistiques par agent')

@section('content')
    <div class="card">
        <div class="card-header"><div class="card-title">Performance des agents de confirmation</div></div>
        <div class="table-wrap">
            <table class="table-premium">
                <thead>
                    <tr>
                        <th>Agent</th>
                        <th>Confirmées</th>
                        <th>Annulées</th>
                        <th>Refusées</th>
                        <th>Total traité</th>
                        <th>Taux de confirmation</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($agents as $agent)
                        <tr>
                            <td>{{ $agent->name }}</td>
                            <td><span class="badge badge-success">{{ $agent->confirmed_count }}</span></td>
                            <td><span class="badge badge-danger">{{ $agent->cancelled_count }}</span></td>
                            <td><span class="badge badge-warning">{{ $agent->refused_count }}</span></td>
                            <td>{{ $agent->total_count }}</td>
                            <td>{{ $agent->total_count > 0 ? round($agent->confirmed_count / $agent->total_count * 100, 1) : 0 }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty">Aucun agent de confirmation.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <a href="{{ route('confirmation.index') }}" class="btn btn-outline mt-3">Retour</a>
    </div>
@endsection
