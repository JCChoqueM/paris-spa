@extends('layouts.app')
@section('titulo', 'Productos & Stock')

@push('styles')
<style>
    .inv-kpi-link {
        display: block;
        text-decoration: none;
        color: inherit;
        border-radius: var(--spa-radius);
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .inv-kpi-link:hover { transform: translateY(-2px); color: inherit; }
    .inv-kpi-link.is-active .spa-stat {
        box-shadow: 0 0 0 2.5px var(--spa-primary-dark), 0 8px 20px rgba(46, 28, 51, .12);
    }

    /* Resumen por sucursal */
    .inv-branch-strip {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
        margin-bottom: .9rem;
    }
    .inv-branch-chip {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        padding: .42rem .78rem;
        border-radius: 12px;
        border: 1px solid var(--spa-border-soft);
        background: #fff;
        color: var(--spa-secondary);
        font-size: .8rem;
        text-decoration: none;
        box-shadow: 0 2px 6px rgba(46, 28, 51, .04);
        transition: all .14s ease;
    }
    .inv-branch-chip:hover {
        border-color: var(--spa-primary);
        color: var(--spa-secondary-dark);
        transform: translateY(-1px);
    }
    .inv-branch-chip.is-active {
        border-color: var(--spa-primary-dark);
        background: linear-gradient(135deg, #fff 0%, #f7edf3 100%);
        box-shadow: 0 0 0 2px rgba(122, 61, 94, .18);
    }
    .inv-branch-chip .b-dot {
        width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0;
        box-shadow: 0 0 0 2px rgba(0, 0, 0, .08);
    }
    .inv-branch-chip .b-name { font-weight: 700; }
    .inv-branch-chip .b-qty {
        font-variant-numeric: tabular-nums;
        color: var(--spa-muted);
        font-size: .76rem;
    }
    .inv-branch-chip .b-qty strong { color: var(--spa-secondary-dark); }
    .inv-branch-chip .b-alert {
        font-size: .68rem;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 999px;
        background: rgba(214, 54, 56, .12);
        color: #841c1d;
    }
    .inv-branch-chip .b-ok {
        font-size: .68rem;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 999px;
        background: rgba(38, 153, 77, .12);
        color: #155d2c;
    }

    /* Barra de filtros */
    .inv-filter-box {
        background: var(--spa-surface-tint);
        border: 1px solid var(--spa-border-soft);
        border-radius: 12px;
        padding: .75rem .85rem;
        margin-bottom: .95rem;
    }
    .inv-search-wrap {
        position: relative;
    }
    .inv-search-wrap .s-ico {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--spa-muted);
        font-size: .88rem;
        pointer-events: none;
    }
    .inv-search-wrap input {
        padding-left: 32px;
        padding-right: 30px;
    }
    .inv-search-wrap .s-clear {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        border: 0;
        background: transparent;
        color: var(--spa-muted);
        width: 22px;
        height: 22px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        text-decoration: none;
    }
    .inv-search-wrap .s-clear:hover {
        background: rgba(0, 0, 0, .06);
        color: var(--spa-secondary);
    }
    .inv-chip-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .38rem;
        margin-top: .6rem;
        padding-top: .55rem;
        border-top: 1px dashed rgba(164, 133, 152, .35);
    }
    .inv-filter-chip {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: .26rem .68rem;
        border-radius: 999px;
        border: 1px solid #d7c3cf;
        background: #fff;
        color: var(--spa-secondary);
        font-size: .76rem;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all .13s ease;
        line-height: 1.25;
    }
    .inv-filter-chip:hover {
        border-color: var(--spa-primary-dark);
        color: var(--spa-primary-darker);
    }
    .inv-filter-chip.active {
        background: var(--spa-secondary);
        border-color: var(--spa-secondary);
        color: #fff;
    }
    .inv-filter-chip.is-danger.active {
        background: var(--spa-danger);
        border-color: var(--spa-danger);
        color: #fff;
    }
    .inv-chip-sep {
        width: 1px;
        height: 18px;
        background: #d7c3cf;
        margin: 0 .15rem;
    }

    /* Tabla y celdas */
    .inv-prod-title {
        display: flex;
        align-items: center;
        gap: .45rem;
        flex-wrap: wrap;
        line-height: 1.25;
    }
    .inv-code {
        font-size: .69rem;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 6px;
        background: #f3ebf0;
        color: var(--spa-secondary);
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    }
    .inv-prod-meta {
        font-size: .75rem;
        color: var(--spa-muted);
        margin-top: 2px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .35rem;
    }
    .prod-uso-badges { display: flex; flex-wrap: wrap; gap: 3px; margin-top: 4px; }
    .inv-price-main {
        font-size: .95rem;
        font-weight: 800;
        color: var(--spa-secondary-dark);
        font-variant-numeric: tabular-nums;
        line-height: 1.2;
    }
    .inv-price-sub {
        font-size: .72rem;
        color: var(--spa-muted);
        font-variant-numeric: tabular-nums;
        margin-top: 2px;
    }
    .inv-margin-pill {
        display: inline-block;
        font-size: .66rem;
        font-weight: 700;
        padding: 0 5px;
        border-radius: 999px;
        background: rgba(38, 153, 77, .12);
        color: #155d2c;
        margin-left: 3px;
    }

    .inv-stock-top {
        display: flex;
        align-items: baseline;
        gap: .35rem;
        flex-wrap: wrap;
    }
    .inv-stock-num {
        font-size: 1.05rem;
        font-weight: 800;
        color: var(--spa-secondary-dark);
        font-variant-numeric: tabular-nums;
        line-height: 1.1;
    }
    .inv-stock-num.is-zero { color: var(--spa-danger); }
    .inv-stock-num.is-low  { color: #b45d00; }
    .inv-stock-bar {
        width: 110px;
        max-width: 100%;
        height: 5px;
        border-radius: 999px;
        background: #ede4ea;
        overflow: hidden;
        margin: 4px 0 5px;
    }
    .inv-stock-bar > span {
        display: block;
        height: 100%;
        border-radius: 999px;
    }
    .prod-suc-list { display: flex; flex-wrap: wrap; gap: 4px; }
    .prod-suc-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: .71rem;
        font-weight: 600;
        padding: 2px 7px;
        border-radius: 999px;
        border: 1px solid var(--spa-border-soft);
        background: #faf7f9;
        color: var(--spa-secondary);
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .prod-suc-pill .dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
    .prod-suc-pill.is-low {
        background: rgba(224, 138, 30, .12);
        border-color: rgba(224, 138, 30, .42);
        color: #8a4b00;
    }
    .prod-suc-pill.is-zero {
        background: rgba(214, 54, 56, .10);
        border-color: rgba(214, 54, 56, .36);
        color: #841c1d;
    }
    .prod-suc-pill.is-focus {
        box-shadow: 0 0 0 2px var(--spa-primary-dark);
    }

    .inv-actions {
        display: inline-flex;
        align-items: center;
        gap: .28rem;
        flex-wrap: nowrap;
    }
    .inv-action-btn {
        width: 31px;
        height: 31px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        border: 1px solid transparent;
        font-size: .86rem;
        transition: transform .12s ease, opacity .12s ease;
    }
    .inv-action-btn:hover { transform: translateY(-1px); opacity: .92; }

    /* Modales */
    .inv-seg {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: .4rem;
    }
    .inv-seg-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 2px;
        padding: .55rem .4rem;
        border-radius: 10px;
        border: 1.5px solid #dfd0d8;
        background: #faf6f8;
        color: var(--spa-secondary);
        font-size: .78rem;
        font-weight: 700;
        cursor: pointer;
        transition: all .13s ease;
    }
    .inv-seg-btn i { font-size: 1rem; }
    .inv-seg-btn.active.entrada { background: rgba(38, 153, 77, .12); border-color: #26994d; color: #155d2c; }
    .inv-seg-btn.active.salida  { background: rgba(214, 54, 56, .12); border-color: #d63638; color: #841c1d; }
    .inv-seg-btn.active.ajuste  { background: rgba(224, 138, 30, .14); border-color: #e08a1e; color: #8a4b00; }

    .inv-preview-box {
        background: var(--spa-surface-tint);
        border: 1px dashed var(--spa-border);
        border-radius: 10px;
        padding: .62rem .8rem;
        font-size: .84rem;
        font-variant-numeric: tabular-nums;
    }
    .inv-preview-box.is-error {
        background: rgba(214, 54, 56, .08);
        border-color: rgba(214, 54, 56, .45);
        color: #841c1d;
    }
    .inv-transfer-grid {
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        gap: .55rem;
        align-items: end;
    }
    .inv-transfer-arrow {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: rgba(122, 61, 94, .12);
        color: var(--spa-primary-dark);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 2px;
    }
    @media (max-width: 576px) {
        .inv-transfer-grid { grid-template-columns: 1fr; }
        .inv-transfer-arrow { margin: 0 auto; transform: rotate(90deg); }
        .inv-actions { flex-wrap: wrap; }
        .inv-chip-sep { display: none; }
    }
</style>
@endpush

@section('contenido')
@php
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $esAdmin = auth()->user()?->esAdmin() ?? false;
    $hayTraspaso = $sucursales->count() >= 2;
    $filtrosActivos = (bool) ($q || $categoria || $uso || $sucursalId || $stockBajo);
    $queryActual = array_filter([
        'q'            => $q,
        'categoria_id' => $categoria,
        'uso'          => $uso,
        'sucursal_id'  => $sucursalId,
        'stock_bajo'   => $stockBajo ? 1 : null,
    ], fn ($v) => $v !== null && $v !== '');
    $urlConFiltro = function (array $override) use ($queryActual) {
        $merged = array_filter(array_merge($queryActual, $override), fn ($v) => $v !== null && $v !== '');
        return route('productos.index', $merged);
    };
@endphp

{{-- KPIs clicables de inventario --}}
<div id="prod-kpis" class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-xl-3">
        <a href="{{ route('productos.index') }}" class="inv-kpi-link {{ !$filtrosActivos ? 'is-active' : '' }}">
            <div class="spa-stat h-100">
                <div class="icon"><i class="bi bi-box-seam"></i></div>
                <div class="label">Productos</div>
                <div class="value tabular-nums">{{ $kpis['activos'] }}</div>
                <div class="meta">{{ $kpis['total'] }} registrados en total</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('productos.index', ['stock_bajo' => 1]) }}" class="inv-kpi-link {{ $stockBajo && !$sucursalId ? 'is-active' : '' }}">
            <div class="spa-stat {{ $kpis['stock_bajo'] > 0 ? 'danger' : 'success' }} h-100">
                <div class="icon"><i class="bi bi-exclamation-triangle"></i></div>
                <div class="label">Stock bajo</div>
                <div class="value tabular-nums">{{ $kpis['stock_bajo'] }}</div>
                <div class="meta">
                    @if($kpis['sin_stock'] > 0)
                        {{ $kpis['sin_stock'] }} sin stock · Clic para filtrar
                    @elseif($kpis['stock_bajo'] > 0)
                        Por reponer · Clic para filtrar
                    @else
                        Inventario al día
                    @endif
                </div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('productos.index', ['uso' => 'venta']) }}" class="inv-kpi-link {{ $uso === 'venta' ? 'is-active' : '' }}">
            <div class="spa-stat info h-100">
                <div class="icon"><i class="bi bi-bag-check"></i></div>
                <div class="label">Para venta</div>
                <div class="value tabular-nums">{{ $kpis['para_venta'] }}</div>
                <div class="meta">Disponibles en TPV</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('productos.index', ['uso' => 'interno']) }}" class="inv-kpi-link {{ $uso === 'interno' ? 'is-active' : '' }}">
            <div class="spa-stat warning h-100">
                <div class="icon"><i class="bi bi-droplet-half"></i></div>
                <div class="label">Uso interno</div>
                <div class="value tabular-nums">{{ $kpis['uso_interno'] }}</div>
                <div class="meta">Insumos para citas</div>
            </div>
        </a>
    </div>
</div>

<div class="spa-card">
    <div class="spa-card-header flex-wrap gap-2">
        <div>
            <h3><i class="bi bi-box-seam text-spa-primary"></i> Productos &amp; Stock</h3>
            <small class="text-spa-muted">
                Mostrando <strong>{{ $productos->total() }}</strong> {{ $productos->total() === 1 ? 'producto' : 'productos' }}
                @if($filtrosActivos)
                    <span class="spa-badge info ms-1" style="font-size:.68rem">Filtros activos</span>
                @endif
            </small>
        </div>
        @if($esAdmin)
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('categorias-productos.index') }}" class="btn btn-spa-secondary btn-sm">
                <i class="bi bi-tags"></i> Categorías
            </a>
            <a href="{{ route('productos.create') }}" class="btn btn-spa-primary btn-sm">
                <i class="bi bi-plus-lg"></i> Nuevo producto
            </a>
        </div>
        @endif
    </div>

    {{-- Resumen interactivo por sucursal --}}
    @if($resumenSucursales->isNotEmpty())
        <div class="inv-branch-strip" aria-label="Resumen por sucursal">
            @foreach($resumenSucursales as $rs)
                @php $isSucActiva = (int) $sucursalId === (int) $rs['id']; @endphp
                <a href="{{ $urlConFiltro(['sucursal_id' => $isSucActiva ? null : $rs['id']]) }}"
                   class="inv-branch-chip {{ $isSucActiva ? 'is-active' : '' }}"
                   title="{{ $isSucActiva ? 'Quitar filtro de sucursal' : 'Enfocar sucursal ' . $rs['nombre'] }}">
                    <span class="b-dot" style="background:{{ $rs['color'] }}"></span>
                    <span class="b-name">{{ $rs['nombre'] }}</span>
                    <span class="b-qty"><strong>{{ number_format($rs['unidades']) }}</strong> uds</span>
                    @if($rs['bajos'] > 0)
                        <span class="b-alert">{{ $rs['bajos'] }} bajo{{ $rs['bajos'] === 1 ? '' : 's' }}</span>
                    @else
                        <span class="b-ok">OK</span>
                    @endif
                </a>
            @endforeach
        </div>
    @endif

    {{-- Filtros desplegables (paridad con /citas/create) --}}
    @php
        $cantFiltrosProd = ($categoria ? 1 : 0) + ($sucursalId ? 1 : 0) + ($uso !== '' ? 1 : 0) + ($stockBajo ? 1 : 0);
    @endphp
    <form method="GET" class="mb-3" id="formFiltrosProd">
        <input type="hidden" name="uso" value="{{ $uso }}">
        <input type="hidden" name="sucursal_id" value="{{ $sucursalId }}">
        @if($stockBajo)
            <input type="hidden" name="stock_bajo" value="1">
        @endif

        <div id="prod-filtros" class="spa-filter-toolbar">
            <div class="spa-search-box">
                <i class="bi bi-search spa-search-ico"></i>
                <input type="text" name="q" value="{{ $q }}" class="form-control"
                       placeholder="Buscar por nombre o código...">
                @if($q)
                    <a href="{{ $urlConFiltro(['q' => null]) }}" class="spa-search-clear text-decoration-none" title="Limpiar búsqueda" aria-label="Limpiar búsqueda">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
            <button type="button" class="spa-filter-btn {{ $cantFiltrosProd > 0 ? 'is-active' : '' }}" data-spa-filter-toggle="#prod-filter-panel" aria-expanded="false">
                <i class="bi bi-funnel"></i> Filtros
                @if($cantFiltrosProd > 0)
                    <span class="filtros-badge">{{ $cantFiltrosProd }}</span>
                @endif
                <i class="bi bi-chevron-down spa-filter-chev"></i>
            </button>
            @if($filtrosActivos)
                <a href="{{ route('productos.index') }}" class="spa-filter-clear text-decoration-none" title="Limpiar todos los filtros">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
            <button type="submit" class="btn btn-spa-secondary"><i class="bi bi-search"></i></button>
        </div>

        <div id="prod-filter-panel" class="spa-filter-panel" hidden>
            <div class="row g-2 align-items-center mb-2">
                <div class="col-12 col-md-5">
                    <label class="form-label mb-1" style="font-size:.73rem;font-weight:700;text-transform:uppercase;color:var(--spa-muted)">Categoría</label>
                    <select name="categoria_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Todas las categorías</option>
                        @foreach($categorias as $c)
                            <option value="{{ $c->id }}" {{ (string) $categoria === (string) $c->id ? 'selected' : '' }}>{{ $c->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                @if($sucursales->isNotEmpty())
                <div class="col-12 col-md-7">
                    <label class="form-label mb-1 d-block" style="font-size:.73rem;font-weight:700;text-transform:uppercase;color:var(--spa-muted)">Sucursal</label>
                    <div class="spa-pill-group">
                        <a href="{{ $urlConFiltro(['sucursal_id' => null]) }}" class="spa-radio-pill text-decoration-none" style="--pill-color: var(--spa-secondary)">
                            <span style="{{ !$sucursalId ? 'border-color:var(--spa-secondary);background:var(--spa-surface-soft);font-weight:700' : '' }}">Todas</span>
                        </a>
                        @foreach($sucursales as $s)
                            @php $actS = (int) $sucursalId === (int) $s->id; $sc = $s->color ?: '#7a3d5e'; @endphp
                            <a href="{{ $urlConFiltro(['sucursal_id' => $s->id]) }}" class="spa-radio-pill text-decoration-none" style="--pill-color: {{ $sc }}">
                                <span style="{{ $actS ? 'border-color:' . $sc . ';background:color-mix(in srgb,' . $sc . ' 16%,#fff);font-weight:700' : '' }}">
                                    <span class="spa-branch-dot" style="--branch-color: {{ $sc }}"></span>{{ $s->nombre }}@if($actS) <i class="bi bi-check2"></i>@endif
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
            <div class="inv-chip-row mt-0 pt-2">
                <span class="text-spa-muted me-1" style="font-size:.73rem;font-weight:700;text-transform:uppercase;letter-spacing:.35px">Mostrar:</span>
                <a href="{{ $urlConFiltro(['uso' => null]) }}" class="inv-filter-chip {{ $uso === '' ? 'active' : '' }}">Todos</a>
                <a href="{{ $urlConFiltro(['uso' => 'venta']) }}" class="inv-filter-chip {{ $uso === 'venta' ? 'active' : '' }}">
                    <i class="bi bi-bag"></i> Venta
                </a>
                <a href="{{ $urlConFiltro(['uso' => 'interno']) }}" class="inv-filter-chip {{ $uso === 'interno' ? 'active' : '' }}">
                    <i class="bi bi-droplet-half"></i> Uso interno
                </a>
                <a href="{{ $urlConFiltro(['uso' => 'ambos']) }}" class="inv-filter-chip {{ $uso === 'ambos' ? 'active' : '' }}">
                    <i class="bi bi-layers"></i> Ambos
                </a>

                <span class="inv-chip-sep"></span>

                <a href="{{ $urlConFiltro(['stock_bajo' => $stockBajo ? null : 1]) }}"
                   class="inv-filter-chip is-danger {{ $stockBajo ? 'active' : '' }}">
                    <i class="bi bi-exclamation-triangle"></i>
                    Sólo stock bajo{{ $sucursalId ? ' (sucursal)' : '' }}
                </a>
            </div>
        </div>
    </form>

    <div id="prod-lista">

    @if($productos->isEmpty())
        <div class="text-center py-5 text-spa-muted">
            <i class="bi bi-box" style="font-size:2.8rem;opacity:.35"></i>
            <p class="mt-2 mb-1 fw-semibold">No se encontraron productos</p>
            <small>Prueba cambiando la búsqueda o quitando algunos filtros.</small>
            @if($filtrosActivos)
                <div class="mt-3">
                    <a href="{{ route('productos.index') }}" class="btn btn-sm btn-spa-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i> Ver todos los productos
                    </a>
                </div>
            @endif
        </div>
    @else
        <div class="table-responsive table-cards-wrap">
            <table class="spa-table table-cards-mobile">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th class="text-end">Precio</th>
                        <th>Stock y sucursales</th>
                        <th>Estado</th>
                        @if($esAdmin)<th class="text-end">Acciones</th>@endif
                    </tr>
                </thead>
                <tbody>
                @foreach($productos as $p)
                    @php
                        $stocksMap = [];
                        foreach ($sucursales as $s) {
                            $row = $p->stocks->firstWhere('cabina_id', $s->id);
                            $qty = (int) ($row?->stock_actual ?? 0);
                            $min = ($row && $row->stock_minimo !== null) ? (int) $row->stock_minimo : (int) $p->stock_minimo;
                            $stocksMap[] = [
                                'id'     => $s->id,
                                'nombre' => $s->nombre,
                                'color'  => $s->color ?: '#7a3d5e',
                                'qty'    => $qty,
                                'min'    => $min,
                                'estado' => $qty <= 0 ? 'zero' : ($qty <= $min ? 'low' : 'ok'),
                            ];
                        }
                        $payloadProducto = [
                            'id'           => $p->id,
                            'nombre'       => $p->nombre,
                            'unidad'       => $p->unidad,
                            'stock_actual' => (int) $p->stock_actual,
                            'stock_minimo' => (int) $p->stock_minimo,
                            'stocks'       => $stocksMap,
                        ];

                        $pCompra = (float) $p->precio_compra;
                        $pVenta = (float) $p->precio_venta;
                        $margenPct = ($pVenta > 0 && $pCompra > 0) ? (int) round((($pVenta - $pCompra) / $pVenta) * 100) : null;

                        $minRef = max(1, (int) $p->stock_minimo);
                        $barPct = $p->stock_actual <= 0 ? 0 : min(100, (int) round(($p->stock_actual / ($minRef * 3)) * 100));
                        $barColor = $p->stock_actual <= 0 ? '#d63638' : ($p->stock_actual <= $p->stock_minimo ? '#e08a1e' : '#26994d');
                        $numClass = $p->stock_actual <= 0 ? 'is-zero' : ($p->stock_actual <= $p->stock_minimo ? 'is-low' : '');
                    @endphp
                    <tr>
                        <td class="tc-head">
                            <div class="inv-prod-title">
                                <strong>{{ $p->nombre }}</strong>
                                @if($p->codigo)
                                    <span class="inv-code">{{ $p->codigo }}</span>
                                @endif
                            </div>
                            <div class="inv-prod-meta">
                                @if($p->categoria)
                                    <span><i class="bi bi-tag"></i> {{ $p->categoria->nombre }}</span>
                                @endif
                                @if($p->proveedor)
                                    <span>· <i class="bi bi-truck"></i> {{ $p->proveedor->nombre }}</span>
                                @endif
                            </div>
                            <div class="prod-uso-badges">
                                @if($p->para_venta)
                                    <span class="spa-badge info" style="font-size:.66rem;padding:1px 7px"><i class="bi bi-bag"></i> Venta</span>
                                @endif
                                @if($p->para_uso_interno)
                                    <span class="spa-badge" style="font-size:.66rem;padding:1px 7px;background:rgba(163,88,128,.14);color:var(--spa-primary-darker)"><i class="bi bi-droplet-half"></i> Uso interno</span>
                                @endif
                                @if(!$p->para_venta && !$p->para_uso_interno)
                                    <span class="spa-badge" style="font-size:.66rem;padding:1px 7px">Sin asignar</span>
                                @endif
                            </div>
                        </td>
                        <td data-label="Precio" class="text-md-end">
                            <div class="tc-stack">
                                <div class="inv-price-main">{{ $sim }} {{ number_format($pVenta, 2) }}</div>
                                <div class="inv-price-sub">
                                    Costo: {{ $sim }} {{ number_format($pCompra, 2) }}
                                    @if($margenPct !== null)
                                        <span class="inv-margin-pill" title="Margen sobre precio de venta">{{ $margenPct >= 0 ? '+' : '' }}{{ $margenPct }}%</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td data-label="Stock">
                            <div class="tc-stack">
                                <div class="inv-stock-top">
                                    <span class="inv-stock-num {{ $numClass }}">{{ $p->stock_actual }}</span>
                                    <small class="text-spa-muted">{{ $p->unidad }} · mín {{ $p->stock_minimo }}</small>
                                    @if($p->stock_actual <= 0)
                                        <span class="spa-badge danger" style="font-size:.64rem;padding:1px 6px">Sin stock</span>
                                    @elseif($p->stock_actual <= $p->stock_minimo)
                                        <span class="spa-badge warning" style="font-size:.64rem;padding:1px 6px">Bajo</span>
                                    @endif
                                </div>
                                <div class="inv-stock-bar" aria-hidden="true">
                                    <span style="width:{{ $barPct }}%;background:{{ $barColor }}"></span>
                                </div>
                                @if(!empty($stocksMap))
                                    <div class="prod-suc-list">
                                        @foreach($stocksMap as $sm)
                                            <span class="prod-suc-pill {{ $sm['estado'] === 'zero' ? 'is-zero' : ($sm['estado'] === 'low' ? 'is-low' : '') }} {{ (int) $sucursalId === (int) $sm['id'] ? 'is-focus' : '' }}"
                                                  title="{{ $sm['nombre'] }} · Mínimo: {{ $sm['min'] }} {{ $p->unidad }}">
                                                <span class="dot" style="background:{{ $sm['color'] }}"></span>
                                                <span>{{ $sm['nombre'] }}: <strong>{{ $sm['qty'] }}</strong></span>
                                                @if($sm['estado'] === 'zero')
                                                    <span style="font-size:.63rem">Sin</span>
                                                @elseif($sm['estado'] === 'low')
                                                    <span style="font-size:.63rem">Bajo</span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </td>
                        <td data-label="Estado">
                            @include('layouts.partials.estado_toggle', ['recurso' => 'productos', 'id' => $p->id, 'activo' => $p->activo, 'puede' => $esAdmin])
                        </td>
                        @if($esAdmin)
                        <td class="text-end tc-actions" style="white-space:nowrap">
                            <div class="inv-actions">
                                <button type="button" class="inv-action-btn" style="background:var(--spa-success);color:#fff"
                                        data-bs-toggle="modal" data-bs-target="#mStock"
                                        onclick='abrirStock(@json($payloadProducto))'
                                        title="Mover stock" aria-label="Mover stock de {{ $p->nombre }}">
                                    <i class="bi bi-arrow-down-up"></i>
                                </button>
                                @if($hayTraspaso)
                                    <button type="button" class="inv-action-btn" style="background:var(--spa-primary-dark);color:#fff"
                                            data-bs-toggle="modal" data-bs-target="#mTraspasar"
                                            onclick='abrirTraspaso(@json($payloadProducto))'
                                            title="Traspasar entre sucursales" aria-label="Traspasar {{ $p->nombre }}">
                                        <i class="bi bi-arrow-left-right"></i>
                                    </button>
                                @endif
                                <a href="{{ route('productos.movimientos', $p) }}" class="inv-action-btn" style="background:var(--spa-info);color:#fff"
                                   title="Historial de movimientos" aria-label="Movimientos de {{ $p->nombre }}">
                                    <i class="bi bi-clock-history"></i>
                                </a>
                                <a href="{{ route('productos.edit', $p) }}" class="inv-action-btn btn-spa-secondary"
                                   title="Editar producto" aria-label="Editar {{ $p->nombre }}">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('productos.destroy', $p) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este producto?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inv-action-btn" style="background:rgba(214,54,56,.12);color:var(--spa-danger);border-color:rgba(214,54,56,.25)"
                                            title="Eliminar producto" aria-label="Eliminar {{ $p->nombre }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
            <small class="text-spa-muted">
                Mostrando {{ $productos->firstItem() }}–{{ $productos->lastItem() }} de {{ $productos->total() }}
            </small>
            <div>{{ $productos->links() }}</div>
        </div>
    @endif
    </div>
</div>

<nav class="spa-float-nav d-lg-none" id="prod-float-nav" data-spa-float-nav aria-label="Navegación rápida de productos">
    <button type="button" class="spa-float-step is-active" data-spa-jump="#prod-kpis"><span class="num">1</span> Resumen</button>
    <button type="button" class="spa-float-step" data-spa-jump="#prod-filtros"><span class="num">2</span> Filtros</button>
    <button type="button" class="spa-float-step" data-spa-jump="#prod-lista"><span class="num">3</span> Lista</button>
</nav>

@if($esAdmin)
{{-- Modal mover stock --}}
<div class="modal fade" id="mStock" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formStock" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-down-up text-spa-primary"></i> Mover stock</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center gap-2 p-2 px-3 rounded mb-3" style="background:var(--spa-surface-tint);border:1px solid var(--spa-border-soft)">
                    <div>
                        <div class="fw-bold" style="color:var(--spa-secondary-dark)" id="mPNombre"></div>
                        <small class="text-spa-muted">Stock global: <strong id="mPStock">0</strong></small>
                    </div>
                </div>

                @if($sucursales->isNotEmpty())
                <div class="mb-3">
                    <label class="form-label fw-semibold d-block">Sucursal *</label>
                    @if($sucursales->count() <= 6)
                        <div id="mStockCabinaPills" class="spa-pill-group"></div>
                    @else
                        <select name="cabina_id" id="mStockCabina" class="form-select" required onchange="actualizarPreviewStock()"></select>
                    @endif
                </div>
                @endif

                <div class="mb-3">
                    <label class="form-label fw-semibold">Tipo de movimiento *</label>
                    <input type="hidden" name="tipo" id="mStockTipo" value="entrada">
                    <div class="inv-seg" role="group" aria-label="Tipo de movimiento">
                        <button type="button" class="inv-seg-btn entrada active" data-tipo="entrada" onclick="seleccionarTipoMov('entrada')">
                            <i class="bi bi-arrow-down-circle"></i> Entrada
                        </button>
                        <button type="button" class="inv-seg-btn salida" data-tipo="salida" onclick="seleccionarTipoMov('salida')">
                            <i class="bi bi-arrow-up-circle"></i> Salida
                        </button>
                        <button type="button" class="inv-seg-btn ajuste" data-tipo="ajuste" onclick="seleccionarTipoMov('ajuste')">
                            <i class="bi bi-sliders"></i> Ajuste
                        </button>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-semibold mb-0" for="mStockCant">Cantidad *</label>
                        <div class="d-flex gap-1">
                            <button type="button" class="inv-filter-chip py-0" onclick="sumarCantStock(1)">+1</button>
                            <button type="button" class="inv-filter-chip py-0" onclick="sumarCantStock(5)">+5</button>
                            <button type="button" class="inv-filter-chip py-0" onclick="sumarCantStock(10)">+10</button>
                        </div>
                    </div>
                    <input type="number" name="cantidad" id="mStockCant" class="form-control" required min="1" value="1" oninput="actualizarPreviewStock()">
                </div>

                <div id="mStockPreview" class="inv-preview-box mb-3"></div>

                <div class="mb-1">
                    <label class="form-label fw-semibold">Motivo</label>
                    <input type="text" name="motivo" class="form-control" maxlength="100" placeholder="Ej. Compra a proveedor, merma, conteo físico...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-spa-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" id="btnGuardarStock" class="btn btn-spa-primary"><i class="bi bi-check-lg"></i> Registrar movimiento</button>
            </div>
        </form>
    </div>
</div>

@if($hayTraspaso)
{{-- Modal traspasar entre sucursales --}}
<div class="modal fade" id="mTraspasar" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="formTraspasar" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-arrow-left-right text-spa-primary"></i> Traspasar entre sucursales</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="p-2 px-3 rounded mb-3" style="background:var(--spa-surface-tint);border:1px solid var(--spa-border-soft)">
                    <div class="fw-bold" style="color:var(--spa-secondary-dark)" id="tPNombre"></div>
                    <small class="text-spa-muted">Stock total: <strong id="tPStock">0</strong> (no cambia con el traspaso)</small>
                </div>

                <div class="inv-transfer-grid mb-3">
                    <div>
                        <label class="form-label fw-semibold d-block">Origen *</label>
                        @if($sucursales->count() <= 6)
                            <div id="tOrigenPills" class="spa-pill-group"></div>
                        @else
                            <select name="cabina_origen_id" id="tOrigen" class="form-select" required onchange="actualizarPreviewTraspaso('origen')"></select>
                        @endif
                    </div>
                    <div class="inv-transfer-arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></div>
                    <div>
                        <label class="form-label fw-semibold d-block">Destino *</label>
                        @if($sucursales->count() <= 6)
                            <div id="tDestinoPills" class="spa-pill-group"></div>
                        @else
                            <select name="cabina_destino_id" id="tDestino" class="form-select" required onchange="actualizarPreviewTraspaso('destino')"></select>
                        @endif
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-semibold mb-0" for="tCantidad">Cantidad a traspasar *</label>
                        <button type="button" class="inv-filter-chip py-0" onclick="llenarTodoTraspaso()">Todo</button>
                    </div>
                    <input type="number" name="cantidad" id="tCantidad" class="form-control" required min="1" value="1" oninput="actualizarPreviewTraspaso('cant')">
                </div>

                <div id="tPreview" class="inv-preview-box mb-3"></div>

                <div class="mb-1">
                    <label class="form-label fw-semibold">Motivo / nota</label>
                    <input type="text" name="motivo" class="form-control" maxlength="100" placeholder="Ej. Reposición de sucursal...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-spa-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" id="btnConfirmarTraspaso" class="btn btn-spa-primary"><i class="bi bi-arrow-left-right"></i> Confirmar traspaso</button>
            </div>
        </form>
    </div>
</div>
@endif
@endif
@endsection

@push('scripts')
<script>
let productoModalActual = null;

function escTxt(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function renderSucursalPills(container, name, stocks, selectedId, onChange, showQty = true, unidad = '') {
    if (!container) return;
    container.innerHTML = '';
    (stocks || []).forEach((s) => {
        const lbl = document.createElement('label');
        lbl.className = 'spa-radio-pill';
        lbl.style.setProperty('--pill-color', s.color || '#7a3d5e');

        const inp = document.createElement('input');
        inp.type = 'radio';
        inp.name = name;
        inp.value = String(s.id);
        inp.dataset.qty = String(s.qty);
        inp.dataset.nombre = s.nombre || '';
        inp.required = true;
        if (String(s.id) === String(selectedId)) inp.checked = true;
        inp.addEventListener('change', onChange);

        const span = document.createElement('span');
        const dot = document.createElement('span');
        dot.className = 'spa-branch-dot';
        dot.style.setProperty('--branch-color', s.color || '#7a3d5e');
        span.appendChild(dot);
        span.appendChild(document.createTextNode(showQty ? `${s.nombre} (${s.qty}${unidad ? ' ' + unidad : ''})` : s.nombre));

        lbl.appendChild(inp);
        lbl.appendChild(span);
        container.appendChild(lbl);
    });
}

function abrirStock(p) {
    productoModalActual = p;
    document.getElementById('formStock').action = "{{ url('productos') }}/" + p.id + "/stock";
    document.getElementById('mPNombre').textContent = p.nombre;
    document.getElementById('mPStock').textContent = p.stock_actual + ' ' + p.unidad;
    document.getElementById('mStockCant').value = 1;
    seleccionarTipoMov('entrada');

    const stocks = p.stocks || [];
    const pills = document.getElementById('mStockCabinaPills');
    const sel = document.getElementById('mStockCabina');
    if (pills) {
        renderSucursalPills(pills, 'cabina_id', stocks, stocks[0]?.id ?? '', actualizarPreviewStock, true, p.unidad);
    } else if (sel) {
        sel.innerHTML = '';
        stocks.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.nombre + ' (disponible: ' + s.qty + ' ' + p.unidad + ')';
            opt.dataset.qty = s.qty;
            opt.dataset.nombre = s.nombre;
            sel.appendChild(opt);
        });
    }
    actualizarPreviewStock();
}

function seleccionarTipoMov(tipo) {
    document.getElementById('mStockTipo').value = tipo;
    document.querySelectorAll('#mStock .inv-seg-btn').forEach(b => {
        b.classList.toggle('active', b.dataset.tipo === tipo);
    });
    actualizarPreviewStock();
}

function sumarCantStock(delta) {
    const inp = document.getElementById('mStockCant');
    if (!inp) return;
    inp.value = Math.max(1, (parseInt(inp.value || '0', 10) || 0) + delta);
    actualizarPreviewStock();
}

function actualizarPreviewStock() {
    const box = document.getElementById('mStockPreview');
    const btn = document.getElementById('btnGuardarStock');
    const radio = document.querySelector('#mStockCabinaPills input[name="cabina_id"]:checked');
    const sel = document.getElementById('mStockCabina');
    const inp = document.getElementById('mStockCant');
    const tipo = document.getElementById('mStockTipo')?.value || 'entrada';
    if (!box || !btn || !inp || !productoModalActual) return;

    const src = radio || (sel ? sel.options[sel.selectedIndex] : null);
    const actual = src ? (parseInt(src.dataset.qty || '0', 10) || 0) : (productoModalActual.stock_actual || 0);
    const nombreSuc = src ? src.dataset.nombre : 'Inventario';
    const cant = Math.max(0, parseInt(inp.value || '0', 10) || 0);
    const unidad = productoModalActual.unidad || 'u';

    let nuevo = actual;
    let invalido = cant <= 0;
    let msg = '';

    if (tipo === 'entrada') {
        nuevo = actual + cant;
    } else if (tipo === 'salida') {
        if (cant > actual) {
            invalido = true;
            msg = `No puedes sacar ${cant} ${escTxt(unidad)} en <strong>${escTxt(nombreSuc)}</strong> (disponible: ${actual}).`;
        } else {
            nuevo = actual - cant;
        }
    } else {
        nuevo = cant;
    }

    if (invalido && msg) {
        box.classList.add('is-error');
        box.innerHTML = `<i class="bi bi-exclamation-triangle-fill"></i> ${msg}`;
        btn.disabled = true;
    } else {
        box.classList.remove('is-error');
        const diff = nuevo - actual;
        const diffStr = diff > 0 ? `+${diff}` : String(diff);
        box.innerHTML = `<i class="bi bi-eye text-spa-primary"></i> <strong>${escTxt(nombreSuc)}:</strong> ${actual} ${escTxt(unidad)} <i class="bi bi-arrow-right mx-1"></i> <strong>${nuevo} ${escTxt(unidad)}</strong> <span class="text-spa-muted">(${diffStr})</span>`;
        btn.disabled = cant <= 0;
    }
}

function abrirTraspaso(p) {
    productoModalActual = p;
    document.getElementById('formTraspasar').action = "{{ url('productos') }}/" + p.id + "/traspasar";
    document.getElementById('tPNombre').textContent = p.nombre;
    document.getElementById('tPStock').textContent = p.stock_actual + ' ' + p.unidad;
    document.getElementById('tCantidad').value = 1;

    const stocks = p.stocks || [];
    let defaultOrigenIdx = stocks.findIndex(s => s.qty > 0);
    if (defaultOrigenIdx < 0) defaultOrigenIdx = 0;
    const defaultDestinoIdx = stocks.length > 1 ? (defaultOrigenIdx === 0 ? 1 : 0) : 0;

    const pO = document.getElementById('tOrigenPills');
    const pD = document.getElementById('tDestinoPills');
    const selO = document.getElementById('tOrigen');
    const selD = document.getElementById('tDestino');

    if (pO && pD) {
        renderSucursalPills(pO, 'cabina_origen_id', stocks, stocks[defaultOrigenIdx]?.id ?? '', () => actualizarPreviewTraspaso('origen'), true);
        renderSucursalPills(pD, 'cabina_destino_id', stocks, stocks[defaultDestinoIdx]?.id ?? '', () => actualizarPreviewTraspaso('destino'), true);
        actualizarPreviewTraspaso('init');
        return;
    }
    if (!selO || !selD) return;
    selO.innerHTML = '';
    selD.innerHTML = '';

    stocks.forEach((s, i) => {
        const o = document.createElement('option');
        o.value = s.id;
        o.textContent = s.nombre + ' (' + s.qty + ')';
        o.dataset.qty = s.qty;
        o.dataset.nombre = s.nombre;
        if (i === defaultOrigenIdx) o.selected = true;
        selO.appendChild(o);

        const d = document.createElement('option');
        d.value = s.id;
        d.textContent = s.nombre + ' (' + s.qty + ')';
        d.dataset.qty = s.qty;
        d.dataset.nombre = s.nombre;
        if (i !== defaultOrigenIdx && selD.selectedIndex < 0) d.selected = true;
        selD.appendChild(d);
    });

    if (selD.value === selO.value && selD.options.length > 1) {
        selD.selectedIndex = selO.selectedIndex === 0 ? 1 : 0;
    }
    actualizarPreviewTraspaso('init');
}

function getTraspasoEndpoints() {
    const rO = document.querySelector('#tOrigenPills input[name="cabina_origen_id"]:checked');
    const rD = document.querySelector('#tDestinoPills input[name="cabina_destino_id"]:checked');
    if (rO || rD) {
        return {
            isPills: true,
            orig: rO,
            dest: rD,
            allOrig: Array.from(document.querySelectorAll('#tOrigenPills input[name="cabina_origen_id"]')),
            allDest: Array.from(document.querySelectorAll('#tDestinoPills input[name="cabina_destino_id"]')),
        };
    }
    const selO = document.getElementById('tOrigen');
    const selD = document.getElementById('tDestino');
    return {
        isPills: false,
        orig: selO ? selO.options[selO.selectedIndex] : null,
        dest: selD ? selD.options[selD.selectedIndex] : null,
        selO,
        selD,
    };
}

function llenarTodoTraspaso() {
    const ep = getTraspasoEndpoints();
    const inp = document.getElementById('tCantidad');
    if (!ep.orig || !inp) return;
    const disp = parseInt(ep.orig.dataset?.qty || '0', 10);
    if (disp > 0) inp.value = disp;
    actualizarPreviewTraspaso('cant');
}

function actualizarPreviewTraspaso(changed) {
    const ep = getTraspasoEndpoints();
    const box = document.getElementById('tPreview');
    const inp = document.getElementById('tCantidad');
    const btn = document.getElementById('btnConfirmarTraspaso');
    if (!box || !inp || !btn || !productoModalActual) return;

    if (ep.isPills) {
        if (ep.orig && ep.dest && ep.orig.value === ep.dest.value && ep.allOrig.length > 1) {
            const list = changed === 'destino' ? ep.allOrig : ep.allDest;
            const otherVal = changed === 'destino' ? ep.dest.value : ep.orig.value;
            const alt = list.find((r) => r.value !== otherVal);
            if (alt) alt.checked = true;
        }
    } else if (ep.selO && ep.selD && ep.selD.value === ep.selO.value && ep.selD.options.length > 1) {
        const target = changed === 'destino' ? ep.selO : ep.selD;
        const other = changed === 'destino' ? ep.selD : ep.selO;
        for (let i = 0; i < target.options.length; i++) {
            if (target.options[i].value !== other.value) { target.selectedIndex = i; break; }
        }
    }

    const cur = getTraspasoEndpoints();
    const optO = cur.orig;
    const optD = cur.dest;
    if (!optO || !optD) return;
    const origQty = parseInt(optO.dataset?.qty || '0', 10);
    const destQty = parseInt(optD.dataset?.qty || '0', 10);
    const origNom = optO.dataset?.nombre || 'Origen';
    const destNom = optD.dataset?.nombre || 'Destino';
    const cant = parseInt(inp.value || '0', 10) || 0;
    const unidad = productoModalActual.unidad || 'u';

    inp.max = origQty > 0 ? origQty : 1;

    if (origQty <= 0) {
        box.classList.add('is-error');
        box.innerHTML = `<i class="bi bi-exclamation-circle-fill"></i> Sin stock disponible en <strong>${escTxt(origNom)}</strong> para traspasar.`;
        btn.disabled = true;
    } else if (cant <= 0 || cant > origQty) {
        box.classList.add('is-error');
        box.innerHTML = `<i class="bi bi-exclamation-triangle-fill"></i> Ingresa entre 1 y ${origQty} ${escTxt(unidad)} (disponible en <strong>${escTxt(origNom)}</strong>).`;
        btn.disabled = true;
    } else {
        box.classList.remove('is-error');
        box.innerHTML = `
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span><strong>${escTxt(origNom)}:</strong> ${origQty} <i class="bi bi-arrow-right"></i> <strong class="text-danger">${origQty - cant}</strong> ${escTxt(unidad)}</span>
                <span><strong>${escTxt(destNom)}:</strong> ${destQty} <i class="bi bi-arrow-right"></i> <strong class="text-success">${destQty + cant}</strong> ${escTxt(unidad)}</span>
            </div>
        `;
        btn.disabled = false;
    }
}
</script>
@endpush
