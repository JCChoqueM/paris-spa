@php
    $rutaActual = request()->route()?->getName() ?? '';
    $logo = $configEmpresa?->logoUrl();
    $nombre = $configEmpresa?->nombre_empresa ?? config('app.name');
    $user = auth()->user();
    $esAdmin = $user?->esAdmin() ?? false;
    $puedeVender = $user?->tieneRol(['admin', 'recepcionista', 'cajero']) ?? false;
@endphp
<aside class="spa-sidebar">
    <div class="brand">
        @if($logo)
            <img src="{{ $logo }}" alt="Logo" style="width:42px;height:42px;border-radius:12px;object-fit:cover;">
        @else
            <div class="brand-icon"><i class="bi bi-flower2"></i></div>
        @endif
        <div class="brand-text">
            <strong>{{ \Illuminate\Support\Str::limit($nombre, 18) }}</strong>
            <small>Estética &amp; SPA</small>
        </div>
    </div>

    <div class="nav-section">Principal</div>
    <a href="{{ route('resumen.index') }}" class="nav-link {{ str_starts_with($rutaActual, 'resumen') ? 'active' : '' }}">
        <i class="bi bi-journal-text"></i> Resumen
    </a>

    <div class="nav-section">Operativa</div>
    <a href="{{ route('citas.index') }}" class="nav-link {{ str_starts_with($rutaActual, 'citas') ? 'active' : '' }}">
        <i class="bi bi-calendar-week"></i> Agenda &amp; Citas
    </a>
    @if($puedeVender)
        <a href="{{ route('ventas.tpv') }}" class="nav-link {{ str_starts_with($rutaActual, 'ventas') ? 'active' : '' }}">
            <i class="bi bi-cash-coin"></i> Punto de Venta
        </a>
    @endif
    @if(auth()->user()->rol === 'profesional')
        <a href="{{ route('ventas.tpv') }}" class="nav-link"><i class="bi bi-cash-coin"></i> Punto de Venta</a>
    @endif
    <a href="{{ route('caja.index') }}" class="nav-link"><i class="bi bi-safe"></i> Cierre de caja</a>
    <a href="{{ route('clientes.index') }}" class="nav-link {{ str_starts_with($rutaActual, 'clientes') ? 'active' : '' }}">
        <i class="bi bi-people"></i> Clientes
    </a>
    <a href="{{ route('tratamientos.index') }}" class="nav-link {{ str_starts_with($rutaActual, 'tratamientos') || str_starts_with($rutaActual, 'categorias-tratamientos') ? 'active' : '' }}">
        <i class="bi bi-heart-pulse"></i> Tratamientos
    </a>
    <a href="{{ route('planes.index') }}" class="nav-link {{ str_starts_with($rutaActual, 'planes') ? 'active' : '' }}">
        <i class="bi bi-layers"></i> Planes de sesiones
    </a>

    <div class="nav-section">Inventario</div>
    <a href="{{ route('productos.index') }}" class="nav-link {{ str_starts_with($rutaActual, 'productos') || str_starts_with($rutaActual, 'categorias-productos') ? 'active' : '' }}">
        <i class="bi bi-box-seam"></i> Productos &amp; Stock
    </a>
    @if($esAdmin)
        <a href="{{ route('proveedores.index') }}" class="nav-link {{ str_starts_with($rutaActual, 'proveedores') ? 'active' : '' }}">
            <i class="bi bi-truck"></i> Proveedores
        </a>

        <div class="nav-section">Equipo</div>
        <a href="{{ route('empleados.index') }}" class="nav-link {{ str_starts_with($rutaActual, 'empleados') ? 'active' : '' }}">
            <i class="bi bi-person-badge"></i> Empleados
        </a>
        <a href="{{ route('sucursales.index') }}" class="nav-link {{ str_starts_with($rutaActual, 'sucursales') || str_starts_with($rutaActual, 'cabinas') ? 'active' : '' }}">
            <i class="bi bi-building"></i> Sucursales
        </a>

        <div class="nav-section">Reportes</div>
        <a href="{{ route('reportes.ventas') }}" class="nav-link {{ str_starts_with($rutaActual, 'reportes.ventas') ? 'active' : '' }}">
            <i class="bi bi-graph-up-arrow"></i> Ventas
        </a>
        <a href="{{ route('reportes.indicadores') }}" class="nav-link {{ str_starts_with($rutaActual, 'reportes.indicadores') ? 'active' : '' }}">
            <i class="bi bi-bar-chart"></i> Indicadores
        </a>

        <div class="nav-section">Sistema</div>
        <a href="{{ route('configuracion.edit') }}" class="nav-link {{ str_starts_with($rutaActual, 'configuracion') ? 'active' : '' }}">
            <i class="bi bi-gear"></i> Configuración
        </a>
        <a href="{{ route('usuarios.index') }}" class="nav-link {{ str_starts_with($rutaActual, 'usuarios') ? 'active' : '' }}">
            <i class="bi bi-shield-lock"></i> Usuarios
        </a>
        <a href="{{ route('sistema.backup') }}" class="nav-link {{ str_starts_with($rutaActual, 'sistema.') ? 'active' : '' }}">
            <i class="bi bi-shield-check"></i> Copia de seguridad
        </a>
    @endif

    <div class="nav-section">Panel</div>
    <a href="{{ route('dashboard') }}" class="nav-link {{ $rutaActual === 'dashboard' ? 'active' : '' }}">
        <i class="bi bi-speedometer2"></i> Dashboard
    </a>
</aside>
