<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — {{ $settings->company_name ?? 'ERP COD Maroc' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app-premium.css') }}">
</head>
<body>
<div class="auth-shell">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="mark">EC</div>
            <h1>{{ $settings->company_name ?? 'ERP COD Maroc' }}</h1>
            <p>Connectez-vous à votre espace de gestion</p>
        </div>

        @include('partials.flash')

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="form-group">
                <label class="form-label">Adresse e-mail</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Mot de passe</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="form-group checkbox-row">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember" class="text-sm text-muted">Se souvenir de moi</label>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
        </form>
    </div>
</div>
</body>
</html>
