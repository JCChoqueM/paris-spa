@extends('layouts.app')
@section('titulo', 'Resumen')

@push('styles')
<style>
    .res-shell { display: flex; flex-direction: column; gap: 1rem; }

    /* Cabecera superior con switch segmentado */
    .res-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem 1rem;
        flex-wrap: wrap;
        padding: .9rem 1.15rem;
        background: linear-gradient(135deg, #fff 0%, var(--spa-surface-tint) 100%);
        border: 1px solid var(--spa-border);
        border-radius: var(--spa-radius);
        box-shadow: var(--spa-shadow);
    }
    .res-title-wrap { display: flex; align-items: center; gap: .75rem; min-width: 0; }
    .res-title-icon {
        width: 42px; height: 42px;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--spa-primary), var(--spa-secondary));
        color: #fff;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 1.2rem; flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(122, 61, 94, .22);
    }
    .res-title { margin: 0; font-size: 1.18rem; font-weight: 800; color: var(--spa-secondary-dark); line-height: 1.15; }
    .res-subtitle { margin: .15rem 0 0; font-size: .8rem; color: var(--spa-muted); }

    .res-range-switch {
        display: inline-flex;
        padding: 3px;
        background: #fff;
        border: 1px solid var(--spa-border);
        border-radius: 999px;
        gap: 2px;
        box-shadow: 0 1px 2px rgba(0,0,0,.04);
    }
    .res-range-btn {
        padding: .34rem .85rem;
        border-radius: 999px;
        font-size: .78rem;
        font-weight: 700;
        color: var(--spa-secondary);
        text-decoration: none;
        white-space: nowrap;
        transition: all .15s ease;
    }
    .res-range-btn:hover { background: var(--spa-surface-tint); color: var(--spa-secondary-dark); }
    .res-range-btn.is-active {
        background: var(--spa-secondary);
        color: #fff;
        box-shadow: 0 2px 6px rgba(45, 24, 50, .2);
    }

    /* KPIs equilibrados */
    .res-kpis .spa-stat { height: 100%; display: flex; flex-direction: column; justify-content: center; }
    .res-kpis .spa-stat .value { font-size: 1.38rem; }
    .res-kpis .spa-stat .meta { display: flex; align-items: center; gap: .35rem; flex-wrap: wrap; }

    /* Panel de filtros ordenado en 2 filas alineadas */
    .res-filters-card {
        background: var(--spa-surface);
        border: 1px solid var(--spa-border);
        border-radius: var(--spa-radius);
        box-shadow: var(--spa-shadow);
        padding: .9rem 1.05rem;
    }
    .res-filters-grid {
        display: grid;
        grid-template-columns: 155px 155px minmax(200px, 1fr) auto;
        gap: .65rem;
        align-items: end;
    }
    .res-field label {
        display: block;
        font-size: .7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .45px;
        color: var(--spa-muted);
        margin-bottom: .28rem;
    }
    .res-filters-grid .form-control,
    .res-filters-grid .input-group-text,
    .res-search-input {
        height: 36px;
        font-size: .82rem;
    }
    .res-filters-grid .spa-datepicker .form-control {
        border-top-left-radius: 9px;
        border-bottom-left-radius: 9px;
        background: #fff;
    }
    .res-filters-grid .spa-datepicker .input-group-text {
        border-top-right-radius: 9px;
        border-bottom-right-radius: 9px;
        background: var(--spa-surface-tint);
        color: var(--spa-primary-dark);
    }
    .res-search-wrap { position: relative; }
    .res-search-wrap > i {
        position: absolute; left: .7rem; top: 50%; transform: translateY(-50%);
        color: var(--spa-muted); font-size: .82rem; pointer-events: none;
    }
    .res-search-input {
        padding-left: 2.05rem;
        padding-right: 2rem;
        border-radius: 9px;
        background: #fff;
    }
    .res-search-wrap .spa-search-clear { right: .45rem; }
    .res-filter-actions { display: flex; gap: .4rem; }
    .res-filter-actions .btn {
        height: 36px;
        display: inline-flex; align-items: center; justify-content: center; gap: .35rem;
        border-radius: 9px;
        font-size: .82rem;
        padding: 0 .95rem;
        white-space: nowrap;
    }

    .res-pills-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .65rem 1.25rem;
        flex-wrap: wrap;
        margin-top: .8rem;
        padding-top: .75rem;
        border-top: 1px dashed var(--spa-border);
    }
    .res-pill-group {
        display: flex;
        align-items: center;
        gap: .35rem;
        flex-wrap: wrap;
    }
    .res-pill-label {
        font-size: .68rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: .5px;
        color: var(--spa-muted);
        margin-right: .15rem;
        display: inline-flex; align-items: center; gap: .25rem;
    }
    .res-pill {
        display: inline-flex;
        align-items: center;
        gap: .32rem;
        padding: .24rem .62rem;
        border-radius: 999px;
        border: 1px solid var(--spa-border);
        background: #fff;
        color: var(--spa-secondary);
        font-size: .74rem;
        font-weight: 600;
        text-decoration: none;
        line-height: 1.25;
        transition: all .14s ease;
    }
    .res-pill:hover {
        border-color: var(--pill-c, var(--spa-primary));
        background: var(--spa-surface-tint);
        color: var(--spa-secondary-dark);
    }
    .res-pill.is-active {
        background: var(--pill-c, var(--spa-secondary));
        border-color: var(--pill-c, var(--spa-secondary));
        color: #fff;
        box-shadow: 0 2px 6px rgba(0,0,0,.12);
    }
    .res-pill-dot {
        width: 7px; height: 7px; border-radius: 50%;
        background: var(--pill-c, var(--spa-secondary));
        flex-shrink: 0;
    }
    .res-pill.is-active .res-pill-dot { background: #fff; }
    .res-pill-cnt {
        font-size: .66rem;
        padding: 0 .35rem;
        border-radius: 999px;
        background: rgba(45, 24, 50, .08);
        color: inherit;
        font-weight: 700;
    }
    .res-pill.is-active .res-pill-cnt { background: rgba(255,255,255,.24); }

    /* Contenedor de resultados */
    .res-table-card {
        background: var(--spa-surface);
        border: 1px solid var(--spa-border);
        border-radius: var(--spa-radius);
        box-shadow: var(--spa-shadow);
        overflow: hidden;
    }
    .res-table-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem 1rem;
        flex-wrap: wrap;
        padding: .75rem 1.05rem;
        background: var(--spa-surface-tint);
        border-bottom: 1px solid var(--spa-border-soft);
    }
    .res-table-title {
        font-size: .88rem;
        font-weight: 800;
        color: var(--spa-secondary-dark);
        display: inline-flex; align-items: center; gap: .45rem;
    }
    .res-legend {
        display: flex; align-items: center; gap: .75rem; flex-wrap: wrap;
        font-size: .72rem; color: var(--spa-muted); font-weight: 600;
    }
    .res-legend-item { display: inline-flex; align-items: center; gap: .3rem; }
    .res-legend-dot { width: 8px; height: 8px; border-radius: 3px; }

    /* Tabla de escritorio ordenada y compacta */
    .res-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: .81rem;
        margin: 0;
    }
    .res-table thead th {
        background: var(--spa-secondary);
        color: #fff;
        font-size: .68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .4px;
        padding: .62rem .58rem;
        border-bottom: none;
        vertical-align: middle;
        line-height: 1.2;
        white-space: normal;
    }
    .res-table tbody td {
        padding: .68rem .58rem;
        border-bottom: 1px solid var(--spa-border-soft);
        vertical-align: top;
        background: #fff;
        line-height: 1.32;
    }
    .res-table tbody tr:last-child td { border-bottom: none; }
    .res-table tbody tr:hover td { background: #fbf6f9; }
    .res-table tbody tr td:first-child { border-left: 4px solid var(--row-c, transparent); }

    .res-row-venta { --row-c: #26994d; }
    .res-row-abono { --row-c: #2577c4; }
    .res-row-plan  { --row-c: #7c3aed; }
    .res-row-cita  { --row-c: #e08a1e; }

    .res-date { font-weight: 700; color: var(--spa-secondary-dark); white-space: nowrap; }
    .res-time { color: var(--spa-muted); font-weight: 500; font-size: .74rem; }
    .res-meta-line { display: flex; align-items: center; gap: .32rem; margin-top: .22rem; flex-wrap: wrap; }
    .res-chip {
        display: inline-flex; align-items: center;
        padding: .12rem .45rem;
        border-radius: 999px;
        font-size: .64rem;
        font-weight: 700;
        letter-spacing: .15px;
        white-space: nowrap;
    }
    .res-chip.venta { background: #daf5e3; color: #155d2c; }
    .res-chip.abono { background: #dcebfa; color: #13497d; }
    .res-chip.plan  { background: #ede9fe; color: #4c1d95; }
    .res-chip.cita  { background: #fef0d9; color: #8a4b00; }

    .res-ref { font-size: .7rem; color: var(--spa-muted); text-decoration: none; }
    .res-ref:hover { color: var(--spa-primary-dark); text-decoration: underline; }

    .res-patient { font-weight: 700; color: var(--spa-secondary-dark); text-decoration: none; display: inline-block; }
    .res-patient:hover { color: var(--spa-primary-dark); text-decoration: underline; }
    .res-branch {
        display: inline-flex; align-items: center; gap: .28rem;
        margin-top: .22rem;
        font-size: .68rem; font-weight: 600; color: var(--spa-muted);
    }
    .res-branch i { font-size: .5rem; color: var(--bc, var(--spa-primary)); }

    .res-staff { color: var(--spa-text); font-weight: 500; }
    .res-service { color: var(--spa-text); text-decoration: none; display: block; }
    a.res-service:hover { color: var(--spa-primary-dark); text-decoration: underline; }

    .res-sesion-pill {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 44px;
        padding: .18rem .5rem;
        border-radius: 8px;
        background: var(--spa-surface-tint);
        border: 1px solid var(--spa-border);
        font-weight: 800;
        font-size: .76rem;
        color: var(--spa-secondary-dark);
    }
    .res-sesion-sub { font-size: .67rem; color: var(--spa-muted); margin-top: .18rem; }

    .res-amount { font-weight: 800; font-size: .86rem; color: var(--spa-secondary-dark); white-space: nowrap; }
    .res-amount.is-ref { color: var(--spa-muted); font-weight: 700; }
    .res-amount-sub { font-size: .67rem; color: var(--spa-muted); margin-top: .14rem; }

    .res-pay-badge {
        display: inline-flex; align-items: center; gap: .28rem;
        padding: .2rem .55rem;
        border-radius: 999px;
        font-size: .71rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .res-pay-badge.success   { background: var(--spa-success-bg); color: #155d2c; }
    .res-pay-badge.info      { background: var(--spa-info-bg); color: #13497d; }
    .res-pay-badge.warning   { background: var(--spa-warning-bg); color: #8a4b00; }
    .res-pay-badge.danger    { background: var(--spa-danger-bg); color: #841c1d; }
    .res-pay-badge.secondary { background: #eee6eb; color: var(--spa-secondary); }
    .res-mixto-list { margin-top: .25rem; font-size: .69rem; color: var(--spa-muted); line-height: 1.3; }

    .res-comment {
        font-size: .76rem;
        color: var(--spa-muted);
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        word-break: break-word;
    }

    .res-table tfoot td {
        padding: .7rem .58rem;
        background: var(--spa-surface-tint);
        border-top: 2px solid var(--spa-border);
        font-size: .82rem;
    }

    /* Tarjetas móviles/tablet limpias (< 992px) */
    .res-cards { display: flex; flex-direction: column; gap: .65rem; padding: .75rem; background: var(--spa-surface-soft); }
    .res-card-item {
        background: #fff;
        border: 1px solid var(--spa-border);
        border-left: 4px solid var(--row-c, var(--spa-primary));
        border-radius: 12px;
        padding: .75rem .85rem;
        box-shadow: 0 1px 3px rgba(0,0,0,.04);
    }
    .res-card-top {
        display: flex; align-items: flex-start; justify-content: space-between; gap: .5rem;
        padding-bottom: .5rem; margin-bottom: .5rem;
        border-bottom: 1px dashed var(--spa-border-soft);
    }
    .res-card-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: .45rem .75rem;
        font-size: .79rem;
    }
    .res-card-field .lbl {
        display: block; font-size: .65rem; font-weight: 700; text-transform: uppercase;
        letter-spacing: .35px; color: var(--spa-muted); margin-bottom: .08rem;
    }
    .res-card-field.is-full { grid-column: 1 / -1; }
    .res-card-comment {
        margin-top: .55rem; padding: .42rem .6rem;
        border-radius: 8px;
        background: var(--spa-surface-tint);
        font-size: .76rem; color: var(--spa-muted);
    }

    @media (max-width: 991.98px) {
        .res-filters-grid { grid-template-columns: 1fr 1fr; }
        .res-field-search { grid-column: 1 / -1; }
        .res-filter-actions { grid-column: 1 / -1; }
        .res-filter-actions .btn:first-child { flex: 1; }
        .res-kpis .spa-stat .value { font-size: 1.2rem; }
    }
    @media (max-width: 575.98px) {
        .res-header { padding: .75rem .85rem; }
        .res-range-switch { width: 100%; justify-content: space-between; }
        .res-range-btn { flex: 1; text-align: center; padding: .34rem .4rem; }
    }
</style>
@endpush

@section('contenido')
@php
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $desdeVis = \Carbon\Carbon::parse($desdeStr)->format('d/m/Y');
    $hastaVis = \Carbon\Carbon::parse($hastaStr)->format('d/m/Y');
    $tiposMap = [
        'todos' => ['lbl' => 'Todos',           'color' => '#3b2042', 'cnt' => $kpis['registros']],
        'venta' => ['lbl' => 'Ventas / Abonos', 'color' => '#26994d', 'cnt' => null],
        'plan'  => ['lbl' => 'Sesiones plan',   'color' => '#7c3aed', 'cnt' => null],
        'cita'  => ['lbl' => 'Sin cobrar',      'color' => '#e08a1e', 'cnt' => null],
    ];
    $hayFiltros = $cabinaId !== '' || $tipo !== 'todos' || $q !== '';
@endphp

<div class="res-shell">
    {{-- Cabecera limpia --}}
    <div class="res-header">
        <div class="res-title-wrap">
            <div class="res-title-icon"><i class="bi bi-journal-text"></i></div>
            <div>
                <h1 class="res-title">Resumen general</h1>
                <p class="res-subtitle">
                    Movimientos del <strong>{{ $desdeVis }}</strong>@if($desdeStr !== $hastaStr) al <strong>{{ $hastaVis }}</strong>@endif
                    · {{ $kpis['registros'] }} {{ $kpis['registros'] === 1 ? 'registro' : 'registros' }}
                </p>
            </div>
        </div>
        <nav class="res-range-switch" aria-label="Rango rápido">
            @foreach(['hoy' => 'Hoy', '7dias' => '7 días', 'mes' => 'Este mes'] as $rk => $rl)
                <a href="{{ route('resumen.index', array_filter(['rango' => $rk, 'cabina_id' => $cabinaId, 'tipo' => $tipo !== 'todos' ? $tipo : null, 'q' => $q])) }}"
                   class="res-range-btn {{ $rango === $rk ? 'is-active' : '' }}">
                    {{ $rl }}
                </a>
            @endforeach
        </nav>
    </div>

    {{-- KPIs compactos y nivelados --}}
    <div class="row g-2 g-md-3 res-kpis">
        <div class="col-6 col-xl-3">
            <div class="spa-stat success">
                <div class="icon"><i class="bi bi-cash-coin"></i></div>
                <div class="label">Ingresos cobrados</div>
                <div class="value tabular-nums">{{ $sim }} {{ number_format($kpis['ingresos'], 2) }}</div>
                <div class="meta">{{ $kpis['ventas'] }} {{ $kpis['ventas'] === 1 ? 'cobro real' : 'cobros reales' }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="spa-stat info">
                <div class="icon"><i class="bi bi-qr-code-scan"></i></div>
                <div class="label">QR{{ $kpis['otros'] > 0 ? ' / Otros' : '' }}</div>
                <div class="value tabular-nums">{{ $sim }} {{ number_format($kpis['qr'] + $kpis['otros'], 2) }}</div>
                <div class="meta">Efectivo: {{ $sim }} {{ number_format($kpis['efectivo'], 2) }}</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="spa-stat">
                <div class="icon"><i class="bi bi-layers"></i></div>
                <div class="label">Sesiones de plan</div>
                <div class="value tabular-nums">{{ $kpis['sesiones'] }}</div>
                <div class="meta">Descontadas del paquete</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="spa-stat warning">
                <div class="icon"><i class="bi bi-clock-history"></i></div>
                <div class="label">Citas sin cobrar</div>
                <div class="value tabular-nums">{{ $kpis['citas'] }}</div>
                <div class="meta">De {{ $kpis['registros'] }} registros totales</div>
            </div>
        </div>
    </div>

    {{-- Filtros alineados en 2 filas claras --}}
    <form method="GET" action="{{ route('resumen.index') }}" class="res-filters-card">
        <div class="res-filters-grid">
            <div class="res-field">
                <label>Desde</label>
                <div class="input-group spa-datepicker">
                    <input type="text" class="form-control air-datepicker-input" readonly value="{{ $desdeVis }}">
                    <input type="hidden" name="desde" value="{{ $desdeStr }}">
                    <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                </div>
            </div>
            <div class="res-field">
                <label>Hasta</label>
                <div class="input-group spa-datepicker">
                    <input type="text" class="form-control air-datepicker-input" readonly value="{{ $hastaVis }}">
                    <input type="hidden" name="hasta" value="{{ $hastaStr }}">
                    <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                </div>
            </div>
            <div class="res-field res-field-search">
                <label>Buscar en el resumen</label>
                <div class="res-search-wrap">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ $q }}" class="form-control res-search-input"
                           placeholder="Paciente, atendido por, servicio o comentario...">
                    @if($q !== '')
                        <a href="{{ route('resumen.index', array_filter(['desde' => $desdeStr, 'hasta' => $hastaStr, 'cabina_id' => $cabinaId, 'tipo' => $tipo !== 'todos' ? $tipo : null])) }}"
                           class="spa-search-clear text-decoration-none" title="Limpiar búsqueda"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </div>
            <div class="res-filter-actions">
                <input type="hidden" name="tipo" value="{{ $tipo }}">
                <input type="hidden" name="cabina_id" value="{{ $cabinaId }}">
                <button type="submit" class="btn btn-spa-primary"><i class="bi bi-funnel"></i> Filtrar</button>
                @if($hayFiltros)
                    <a href="{{ route('resumen.index', ['desde' => $desdeStr, 'hasta' => $hastaStr]) }}" class="btn btn-spa-secondary" title="Limpiar filtros">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
        </div>

        <div class="res-pills-bar">
            <div class="res-pill-group">
                <span class="res-pill-label"><i class="bi bi-tag-fill"></i> Tipo</span>
                @foreach($tiposMap as $tk => $tm)
                    <a href="{{ route('resumen.index', array_filter(['desde' => $desdeStr, 'hasta' => $hastaStr, 'cabina_id' => $cabinaId, 'tipo' => $tk !== 'todos' ? $tk : null, 'q' => $q])) }}"
                       class="res-pill {{ $tipo === $tk ? 'is-active' : '' }}"
                       style="--pill-c: {{ $tm['color'] }}">
                        <span class="res-pill-dot"></span>
                        {{ $tm['lbl'] }}
                    </a>
                @endforeach
            </div>

            @if($sucursales->isNotEmpty())
                <div class="res-pill-group">
                    <span class="res-pill-label"><i class="bi bi-building-fill"></i> Sucursal</span>
                    <a href="{{ route('resumen.index', array_filter(['desde' => $desdeStr, 'hasta' => $hastaStr, 'tipo' => $tipo !== 'todos' ? $tipo : null, 'q' => $q])) }}"
                       class="res-pill {{ $cabinaId === '' ? 'is-active' : '' }}"
                       style="--pill-c: #3b2042">
                        Todas
                    </a>
                    @foreach($sucursales as $s)
                        @php $sc = $s->color ?: '#7a3d5e'; @endphp
                        <a href="{{ route('resumen.index', array_filter(['desde' => $desdeStr, 'hasta' => $hastaStr, 'cabina_id' => $s->id, 'tipo' => $tipo !== 'todos' ? $tipo : null, 'q' => $q])) }}"
                           class="res-pill {{ (string) $cabinaId === (string) $s->id ? 'is-active' : '' }}"
                           style="--pill-c: {{ $sc }}">
                            <span class="res-pill-dot"></span>
                            {{ $s->nombre }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </form>

    {{-- Tabla escritorio + tarjetas móvil --}}
    <div class="res-table-card">
        <div class="res-table-head">
            <div class="res-table-title">
                <i class="bi bi-list-ul text-spa-primary"></i>
                Detalle de movimientos
                <span class="spa-badge dark" style="padding:.12rem .5rem;font-size:.68rem">{{ $filas->count() }}</span>
            </div>
            <div class="res-legend">
                <span class="res-legend-item"><span class="res-legend-dot" style="background:#26994d"></span> Venta</span>
                <span class="res-legend-item"><span class="res-legend-dot" style="background:#2577c4"></span> Abono plan</span>
                <span class="res-legend-item"><span class="res-legend-dot" style="background:#7c3aed"></span> Sesión plan</span>
                <span class="res-legend-item"><span class="res-legend-dot" style="background:#e08a1e"></span> Sin cobrar</span>
            </div>
        </div>

        @if($filas->isEmpty())
            <div class="text-center py-5 text-spa-muted px-3">
                <i class="bi bi-journal-x" style="font-size:2.6rem;opacity:.32"></i>
                <p class="mt-2 mb-1 fw-bold" style="color:var(--spa-secondary)">No hay registros en este rango</p>
                <small>Cambia las fechas a <strong>7 días</strong> o <strong>Este mes</strong>, o limpia los filtros activos.</small>
            </div>
        @else
            {{-- Vista escritorio (>= 992px) --}}
            <div class="d-none d-lg-block table-responsive">
                <table class="res-table">
                    <colgroup>
                        <col style="width:13%">
                        <col style="width:14%">
                        <col style="width:12%">
                        <col style="width:17%">
                        <col style="width:8%">
                        <col style="width:10%">
                        <col style="width:12%">
                        <col style="width:14%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Ingreso</th>
                            <th>Paciente</th>
                            <th>Atendido por</th>
                            <th>Servicio</th>
                            <th class="text-center">N.º<br>sesión</th>
                            <th class="text-end">Costo<br>servicio</th>
                            <th>Cómo fue<br>cancelado</th>
                            <th>Comentario</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($filas as $f)
                            @php
                                $rowCls = match ($f['tipo_label']) {
                                    'Abono plan'  => 'abono',
                                    'Sesión plan' => 'plan',
                                    'Cita'        => 'cita',
                                    default       => 'venta',
                                };
                            @endphp
                            <tr class="res-row-{{ $rowCls }}">
                                <td>
                                    <div class="res-date tabular-nums">{{ $f['ingreso_fecha'] }} <span class="res-time">{{ $f['ingreso_hora'] }}</span></div>
                                    <div class="res-meta-line">
                                        <span class="res-chip {{ $rowCls }}">{{ $f['tipo_label'] }}</span>
                                        @if($f['ingreso_url'])
                                            <a href="{{ $f['ingreso_url'] }}" class="res-ref tabular-nums">{{ $f['ingreso_ref'] }}</a>
                                        @else
                                            <span class="res-ref tabular-nums">{{ $f['ingreso_ref'] }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if($f['paciente_url'])
                                        <a href="{{ $f['paciente_url'] }}" class="res-patient">{{ $f['paciente'] }}</a>
                                    @else
                                        <span class="res-patient">{{ $f['paciente'] }}</span>
                                    @endif
                                    @if(!empty($f['sucursal']))
                                        <div class="res-branch" style="--bc: {{ $f['sucursal_color'] ?: '#7a3d5e' }}">
                                            <i class="bi bi-circle-fill"></i> {{ $f['sucursal'] }}
                                        </div>
                                    @endif
                                </td>
                                <td class="res-staff">{{ $f['atendido_por'] }}</td>
                                <td>
                                    @if($f['servicio_url'])
                                        <a href="{{ $f['servicio_url'] }}" class="res-service">{{ $f['servicio'] }}</a>
                                    @else
                                        <span class="res-service">{{ $f['servicio'] }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($f['numero_sesion'] !== '—')
                                        <span class="res-sesion-pill tabular-nums">{{ $f['numero_sesion'] }}</span>
                                    @else
                                        <span class="text-spa-muted">—</span>
                                    @endif
                                    @if(!empty($f['numero_sesion_sub']))
                                        <div class="res-sesion-sub">{{ $f['numero_sesion_sub'] }}</div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="res-amount tabular-nums {{ $f['costo_es_ref'] ? 'is-ref' : '' }}">
                                        {{ $sim }} {{ number_format($f['costo'], 2) }}
                                    </div>
                                    @if($f['costo_es_ref'])
                                        <div class="res-amount-sub">{{ $f['tipo'] === 'plan' ? 'Ref. sesión' : 'Estimado' }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="res-pay-badge {{ $f['cancelado_badge'] }}">{{ $f['cancelado_label'] }}</span>
                                    @if(!empty($f['cancelado_detalle']))
                                        <div class="res-mixto-list tabular-nums">
                                            @foreach($f['cancelado_detalle'] as $dp)
                                                <div>{{ $dp['label'] }}: {{ $sim }} {{ number_format($dp['monto'], 2) }}</div>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if($f['comentario'] !== '')
                                        <div class="res-comment" title="{{ $f['comentario'] }}">{{ $f['comentario'] }}</div>
                                    @else
                                        <span class="text-spa-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-spa-muted fw-semibold">
                                Total de ingresos cobrados en el periodo ({{ $kpis['ventas'] }} {{ $kpis['ventas'] === 1 ? 'cobro' : 'cobros' }})
                            </td>
                            <td class="text-end fw-bold tabular-nums" style="color:var(--spa-secondary-dark);font-size:.92rem;white-space:nowrap">
                                {{ $sim }} {{ number_format($kpis['ingresos'], 2) }}
                            </td>
                            <td colspan="2" class="text-spa-muted tabular-nums" style="font-size:.74rem">
                                Efectivo: <strong>{{ $sim }} {{ number_format($kpis['efectivo'], 2) }}</strong>
                                · QR: <strong>{{ $sim }} {{ number_format($kpis['qr'], 2) }}</strong>
                                @if($kpis['otros'] > 0)
                                    · Otros: <strong>{{ $sim }} {{ number_format($kpis['otros'], 2) }}</strong>
                                @endif
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Vista móvil/tablet (< 992px): tarjetas limpias tipo recibo --}}
            <div class="d-lg-none res-cards">
                @foreach($filas as $f)
                    @php
                        $rowCls = match ($f['tipo_label']) {
                            'Abono plan'  => 'abono',
                            'Sesión plan' => 'plan',
                            'Cita'        => 'cita',
                            default       => 'venta',
                        };
                    @endphp
                    <article class="res-card-item res-row-{{ $rowCls }}">
                        <div class="res-card-top">
                            <div>
                                <div class="res-meta-line" style="margin-top:0">
                                    <span class="res-chip {{ $rowCls }}">{{ $f['tipo_label'] }}</span>
                                    <span class="res-date tabular-nums" style="font-size:.78rem">{{ $f['ingreso_fecha'] }} <span class="res-time">{{ $f['ingreso_hora'] }}</span></span>
                                </div>
                                @if($f['ingreso_url'])
                                    <a href="{{ $f['ingreso_url'] }}" class="res-ref tabular-nums">{{ $f['ingreso_ref'] }}</a>
                                @else
                                    <span class="res-ref tabular-nums">{{ $f['ingreso_ref'] }}</span>
                                @endif
                            </div>
                            <div class="text-end">
                                <div class="res-amount tabular-nums {{ $f['costo_es_ref'] ? 'is-ref' : '' }}">
                                    {{ $sim }} {{ number_format($f['costo'], 2) }}
                                </div>
                                @if($f['costo_es_ref'])
                                    <div class="res-amount-sub">{{ $f['tipo'] === 'plan' ? 'Ref. sesión' : 'Estimado' }}</div>
                                @endif
                            </div>
                        </div>

                        <div class="res-card-grid">
                            <div class="res-card-field">
                                <span class="lbl">Paciente</span>
                                @if($f['paciente_url'])
                                    <a href="{{ $f['paciente_url'] }}" class="res-patient">{{ $f['paciente'] }}</a>
                                @else
                                    <span class="res-patient">{{ $f['paciente'] }}</span>
                                @endif
                            </div>
                            <div class="res-card-field">
                                <span class="lbl">Atendido por</span>
                                <span>{{ $f['atendido_por'] }}</span>
                            </div>
                            <div class="res-card-field is-full">
                                <span class="lbl">Servicio</span>
                                @if($f['servicio_url'])
                                    <a href="{{ $f['servicio_url'] }}" class="res-service">{{ $f['servicio'] }}</a>
                                @else
                                    <span class="res-service">{{ $f['servicio'] }}</span>
                                @endif
                            </div>
                            <div class="res-card-field">
                                <span class="lbl">N.º sesión</span>
                                @if($f['numero_sesion'] !== '—')
                                    <span class="res-sesion-pill tabular-nums">{{ $f['numero_sesion'] }}</span>
                                @else
                                    <span class="text-spa-muted">—</span>
                                @endif
                                @if(!empty($f['numero_sesion_sub']))
                                    <div class="res-sesion-sub">{{ $f['numero_sesion_sub'] }}</div>
                                @endif
                            </div>
                            <div class="res-card-field">
                                <span class="lbl">Cómo fue cancelado</span>
                                <span class="res-pay-badge {{ $f['cancelado_badge'] }}">{{ $f['cancelado_label'] }}</span>
                                @if(!empty($f['cancelado_detalle']))
                                    <div class="res-mixto-list tabular-nums">
                                        @foreach($f['cancelado_detalle'] as $dp)
                                            <div>{{ $dp['label'] }}: {{ $sim }} {{ number_format($dp['monto'], 2) }}</div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if($f['comentario'] !== '')
                            <div class="res-card-comment">
                                <i class="bi bi-chat-left-text me-1"></i> {{ $f['comentario'] }}
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
