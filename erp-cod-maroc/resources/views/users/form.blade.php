@extends('layouts.app')

@section('title', $user->exists ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur')
@section('page-title', $user->exists ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur')

@section('content')
    <div class="card" style="max-width:600px;">
        <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
            @csrf
            @if($user->exists) @method('PUT') @endif

            <div class="form-group">
                <label class="form-label">Nom complet</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Téléphone</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Rôle</label>
                    <select name="role" class="form-control">
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrateur</option>
                        <option value="confirmation" @selected(old('role', $user->role) === 'confirmation')>Agent confirmation</option>
                        <option value="delivery" @selected(old('role', $user->role) === 'delivery')>Agent livraison</option>
                        <option value="accountant" @selected(old('role', $user->role) === 'accountant')>Comptable</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Mot de passe {{ $user->exists ? '(laisser vide pour ne pas changer)' : '' }}</label>
                    <input type="password" name="password" class="form-control" {{ $user->exists ? '' : 'required' }}>
                </div>
            </div>
            <div class="checkbox-row form-group">
                <input type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))>
                <label for="is_active" class="text-sm">Compte actif</label>
            </div>

            <div class="flex gap-3 mt-3">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="{{ route('users.index') }}" class="btn btn-outline">Annuler</a>
            </div>
        </form>
    </div>
@endsection
