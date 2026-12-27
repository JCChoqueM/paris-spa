<header class="spa-topbar">
    <div class="topbar-left">
        <button type="button" class="toggle-sidebar" aria-label="Menú">
            <i class="bi bi-list" style="font-size:1.25rem"></i>
        </button>
        <h1 class="page-title" title="@yield('titulo', 'Dashboard')">@yield('titulo', 'Dashboard')</h1>
    </div>

    <div class="topbar-right">
        @auth
            <div class="user-chip" title="{{ auth()->user()->name }} · {{ auth()->user()->rol_nombre }}">
                <div class="avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="user-info">
                    <div class="user-name" style="font-weight:500">{{ auth()->user()->name }}</div>
                    <small>{{ auth()->user()->rol_nombre }}</small>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-spa-secondary btn-logout" title="Cerrar sesión" aria-label="Cerrar sesión">
                    <i class="bi bi-box-arrow-right"></i>
                </button>
            </form>
        @endauth
    </div>
</header>
