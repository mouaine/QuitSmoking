@php $user = auth()->user(); @endphp
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="mark">EC</div>
        <div>
            <div class="name">{{ $settings->company_name ?? 'ERP COD Maroc' }}</div>
            <div class="sub">COD Management</div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <x-icon name="dashboard" /> Tableau de bord
        </a>

        @if($user->hasRole('admin'))
            <div class="sidebar-section">Catalogue</div>
            <a href="{{ route('products.index') }}" class="sidebar-link {{ request()->routeIs('products.*') ? 'active' : '' }}">
                <x-icon name="products" /> Produits
            </a>
            <a href="{{ route('landing-pages.index') }}" class="sidebar-link {{ request()->routeIs('landing-pages.*') ? 'active' : '' }}">
                <x-icon name="landing" /> Landing pages
            </a>
        @endif

        <div class="sidebar-section">Commandes</div>
        @if($user->hasRole('admin'))
            <a href="{{ route('orders.index') }}" class="sidebar-link {{ request()->routeIs('orders.*') ? 'active' : '' }}">
                <x-icon name="orders" /> Commandes
            </a>
        @endif
        @if($user->hasRole('admin', 'confirmation'))
            <a href="{{ route('confirmation.index') }}" class="sidebar-link {{ request()->routeIs('confirmation.*') ? 'active' : '' }}">
                <x-icon name="confirmation" /> Confirmation
            </a>
        @endif
        @if($user->hasRole('admin', 'delivery'))
            <a href="{{ route('delivery.index') }}" class="sidebar-link {{ request()->routeIs('delivery.*') ? 'active' : '' }}">
                <x-icon name="delivery" /> Livraison
            </a>
        @endif

        @if($user->hasRole('admin', 'accountant'))
            <div class="sidebar-section">Comptabilité</div>
            <a href="{{ route('accounting.index') }}" class="sidebar-link {{ request()->routeIs('accounting.*') ? 'active' : '' }}">
                <x-icon name="accounting" /> Comptabilité
            </a>
        @endif

        @if($user->hasRole('admin'))
            <div class="sidebar-section">Administration</div>
            <a href="{{ route('users.index') }}" class="sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <x-icon name="users" /> Utilisateurs
            </a>
            <a href="{{ route('exports.index') }}" class="sidebar-link {{ request()->routeIs('exports.*') ? 'active' : '' }}">
                <x-icon name="export" /> Exports
            </a>
            <a href="{{ route('settings.edit') }}" class="sidebar-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                <x-icon name="settings" /> Paramètres
            </a>
        @endif
    </nav>

    <div class="sidebar-footer">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline btn-block">
                <x-icon name="logout" /> Déconnexion
            </button>
        </form>
    </div>
</aside>
