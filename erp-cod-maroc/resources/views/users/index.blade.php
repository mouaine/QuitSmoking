@extends('layouts.app')

@section('title', 'Utilisateurs')
@section('page-title', 'Utilisateurs et permissions')

@section('content')
    <div class="card">
        <div class="card-header">
            <div class="card-title">Utilisateurs ({{ $users->total() }})</div>
            <a href="{{ route('users.create') }}" class="btn btn-primary"><x-icon name="plus" /> Ajouter un utilisateur</a>
        </div>
        <div class="table-wrap">
            <table class="table-premium">
                <thead><tr><th>Nom</th><th>Email</th><th>Téléphone</th><th>Rôle</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?: '—' }}</td>
                            <td><span class="badge badge-gold">{{ $user->role }}</span></td>
                            <td>
                                <span class="badge {{ $user->is_active ? 'badge-success' : 'badge-gray' }}">
                                    {{ $user->is_active ? 'Actif' : 'Désactivé' }}
                                </span>
                            </td>
                            <td>
                                <div class="flex gap-2">
                                    <a href="{{ route('users.edit', $user) }}" class="btn btn-outline btn-sm"><x-icon name="edit" /></a>
                                    <form method="POST" action="{{ route('users.toggle', $user) }}">
                                        @csrf
                                        <button class="btn btn-outline btn-sm">{{ $user->is_active ? 'Désactiver' : 'Activer' }}</button>
                                    </form>
                                    @if($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('users.destroy', $user) }}" data-confirm="Supprimer cet utilisateur ?">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm"><x-icon name="trash" /></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="table-empty">Aucun utilisateur.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $users->links() }}</div>
    </div>
@endsection
