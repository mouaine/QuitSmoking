@php $user = auth()->user(); @endphp
<header class="topbar">
    <div class="flex items-center gap-3">
        <button class="menu-toggle" data-menu-toggle aria-label="Menu">
            <x-icon name="dashboard" style="width:18px;height:18px" />
        </button>
        <div>
            <div class="topbar-title">@yield('page-title', 'Tableau de bord')</div>
            <div class="topbar-date">{{ now()->translatedFormat('l d F Y') }}</div>
        </div>
    </div>

    <div class="topbar-right">
        <div class="dropdown">
            <button class="user-chip" data-dropdown-toggle="#user-menu">
                <div class="avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                <div>
                    <div class="uname">{{ $user->name }}</div>
                    <div class="urole">{{ $user->role }}</div>
                </div>
            </button>
            <div class="dropdown-menu" id="user-menu">
                <div style="padding:8px 12px;">
                    <div style="font-weight:600;font-size:13px;">{{ $user->name }}</div>
                    <div style="font-size:11.5px;color:var(--text-muted);">{{ $user->email }}</div>
                </div>
                <div class="divider"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"><x-icon name="logout" style="width:15px;height:15px" /> Déconnexion</button>
                </form>
            </div>
        </div>
    </div>
</header>
