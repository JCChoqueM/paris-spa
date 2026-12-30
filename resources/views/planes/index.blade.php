@extends('layouts.app')
@section('titulo', 'Planes de sesiones')

@section('contenido')
@php
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $puedeCrear = auth()->user()?->tieneRol(['admin', 'recepcionista', 'cajero', 'profesional']) ?? false;
    $cantFiltros = ($estado !== '' ? 1 : 0) + ($cabinaId !== '' ? 1 : 0);
    $filtrosActivos = $q !== '' || $cantFiltros > 0;
    $estadosMap = [
        ''           => ['lbl' => 'Todos',       'color' => 'var(--spa-secondary)'],
        'activo'     => ['lbl' => 'Activos',     'color' => 'var(--spa-info)'],
        'completado' => ['lbl' => 'Completados', 'color' => 'var(--spa-success)'],
        'cancelado'  => ['lbl' => 'Cancelados',  'color' => 'var(--spa-danger)'],
    ];
@endphp

<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-xl-3">
        <a href="{{ route('planes.index', ['estado' => 'activo']) }}" class="text-decoration-none d-block h-100">
            <div class="spa-stat info h-100">
                <div class="icon"><i class="bi bi-layers"></i></div>
                <div class="label">Planes activos</div>
                <div class="value tabular-nums">{{ $kpis['activos'] }}</div>
                <div class="meta">En seguimiento</div>
            </div>
        </a>
    </div>
    <div class="col-6 col-xl-3">
        <div class="spa-stat warning h-100">
            <div class="icon"><i class="bi bi-wallet2"></i></div>
            <div class="label">Saldo por cobrar</div>
            <div class="value tabular-nums">{{ $sim }} {{ number_format($kpis['saldo_total'], 2) }}</div>
            <div class="meta">Planes activos</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="spa-stat h-100">
            <div class="icon"><i class="bi bi-calendar2-check"></i></div>
            <div class="label">Sesiones pendientes</div>
            <div class="value tabular-nums">{{ $kpis['sesiones_pendientes'] }}</div>
            <div class="meta">Por realizar</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <a href="{{ route('planes.index', ['estado' => 'completado']) }}" class="text-decoration-none d-block h-100">
            <div class="spa-stat success h-100">
                <div class="icon"><i class="bi bi-check2-circle"></i></div>
                <div class="label">Completados</div>
                <div class="value tabular-nums">{{ $kpis['completados'] }}</div>
                <div class="meta">100% realizados y pagados</div>
            </div>
        </a>
    </div>
</div>

<div class="spa-card">
    <div class="spa-card-header flex-wrap gap-2">
        <div>
            <h3><i class="bi bi-layers text-spa-primary"></i> Planes de sesiones</h3>
            <small class="text-spa-muted">Tratamientos por varias sesiones con descuento y pagos por partes</small>
        </div>
        @if($puedeCrear)
            <a href="{{ route('planes.create') }}" class="btn btn-spa-primary"><i class="bi bi-plus-lg"></i> Nuevo plan</a>
        @endif
    </div>

    <form method="GET" class="mb-3">
        <input type="hidden" name="estado" value="{{ $estado }}">
        <input type="hidden" name="cabina_id" value="{{ $cabinaId }}">
        <div class="spa-filter-toolbar">
            <div class="spa-search-box">
                <i class="bi bi-search spa-search-ico"></i>
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Buscar por cliente o nombre del plan...">
                @if($q !== '')
                    <a href="{{ route('planes.index', array_filter(['estado' => $estado, 'cabina_id' => $cabinaId])) }}" class="spa-search-clear text-decoration-none" title="Limpiar búsqueda"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
            <button type="button" class="spa-filter-btn {{ $cantFiltros > 0 ? 'is-active' : '' }}" data-spa-filter-toggle="#planes-filter-panel" aria-expanded="false">
                <i class="bi bi-funnel"></i> Filtros
                @if($cantFiltros > 0)<span class="filtros-badge">{{ $cantFiltros }}</span>@endif
                <i class="bi bi-chevron-down spa-filter-chev"></i>
            </button>
            @if($filtrosActivos)
                <a href="{{ route('planes.index') }}" class="spa-filter-clear text-decoration-none" title="Quitar filtros"><i class="bi bi-x-lg"></i></a>
            @endif
            <button type="submit" class="btn btn-spa-secondary"><i class="bi bi-search"></i></button>
        </div>
        <div id="planes-filter-panel" class="spa-filter-panel" hidden>
            <div class="row g-2">
                <div class="col-12 col-md-6">
                    <label class="form-label mb-1 d-block" style="font-size:.73rem;font-weight:700;text-transform:uppercase;color:var(--spa-muted)">Estado</label>
                    <div class="spa-pill-group">
                        @foreach($estadosMap as $val => $meta)
                            @php $act = $estado === $val; @endphp
                            <a href="{{ route('planes.index', array_filter(['q' => $q, 'estado' => $val, 'cabina_id' => $cabinaId])) }}" class="spa-radio-pill text-decoration-none" style="--pill-color: {{ $meta['color'] }}">
                                <span style="{{ $act ? 'border-color:' . $meta['color'] . ';background:color-mix(in srgb,' . $meta['color'] . ' 14%,#fff);font-weight:700' : '' }}">{{ $meta['lbl'] }}@if($act) <i class="bi bi-check2"></i>@endif</span>
                            </a>
                        @endforeach
                    </div>
                </div>
                @if($sucursales->isNotEmpty())
                <div class="col-12 col-md-6">
                    <label class="form-label mb-1 d-block" style="font-size:.73rem;font-weight:700;text-transform:uppercase;color:var(--spa-muted)">Sucursal</label>
                    <div class="spa-pill-group">
                        <a href="{{ route('planes.index', array_filter(['q' => $q, 'estado' => $estado])) }}" class="spa-radio-pill text-decoration-none" style="--pill-color: var(--spa-secondary)">
                            <span style="{{ $cabinaId === '' ? 'border-color:var(--spa-secondary);background:var(--spa-surface-soft);font-weight:700' : '' }}">Todas</span>
                        </a>
                        @foreach($sucursales as $s)
                            @php $actS = (int) $cabinaId === (int) $s->id; $sc = $s->color ?: '#7a3d5e'; @endphp
                            <a href="{{ route('planes.index', array_filter(['q' => $q, 'estado' => $estado, 'cabina_id' => $s->id])) }}" class="spa-radio-pill text-decoration-none" style="--pill-color: {{ $sc }}">
                                <span style="{{ $actS ? 'border-color:' . $sc . ';background:color-mix(in srgb,' . $sc . ' 14%,#fff);font-weight:700' : '' }}">
                                    <span class="spa-branch-dot" style="--branch-color: {{ $sc }}"></span>{{ $s->nombre }}@if($actS) <i class="bi bi-check2"></i>@endif
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>
    </form>

    @if($planes->isEmpty())
        <div class="text-center py-5 text-spa-muted">
            <i class="bi bi-layers" style="font-size:2.6rem;opacity:.35"></i>
            <p class="mt-2 mb-1 fw-semibold">No hay planes de sesiones registrados</p>
            <small>Crea un plan cuando un cliente quiera completar varias sesiones con descuento o pago por partes.</small>
            @if($puedeCrear)
                <div class="mt-3">
                    <a href="{{ route('planes.create') }}" class="btn btn-sm btn-spa-primary"><i class="bi bi-plus-lg"></i> Crear primer plan</a>
                </div>
            @endif
        </div>
    @else
        <div class="table-responsive table-cards-wrap">
            <table class="spa-table table-cards-mobile">
                <thead>
                    <tr>
                        <th>Plan / Cliente</th>
                        <th>Sesiones</th>
                        <th>Pago / Saldo</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($planes as $p)
                    <tr>
                        <td class="tc-head">
                            <strong><a href="{{ route('planes.show', $p) }}" class="text-decoration-none" style="color:var(--spa-secondary-dark)">{{ $p->titulo }}</a></strong>
                            <div class="text-spa-muted mt-1" style="font-size:.8rem">
                                <i class="bi bi-person"></i> {{ $p->cliente?->nombre_completo ?? '—' }}
                                @if($p->cabina)
                                    · <span class="spa-branch-pill ms-1" style="--branch-color: {{ $p->cabina->color ?: '#7a3d5e' }}; font-size:.7rem; padding:1px 6px"><span class="spa-branch-dot"></span>{{ $p->cabina->nombre }}</span>
                                @endif
                            </div>
                        </td>
                        <td data-label="Sesiones">
                            <div class="tc-stack" style="min-width:130px">
                                <div class="d-flex justify-content-between align-items-center" style="font-size:.8rem">
                                    <strong class="tabular-nums">{{ $p->sesiones_realizadas }} / {{ $p->sesiones_total }}</strong>
                                    <span class="text-spa-muted tabular-nums">{{ $p->sesiones_restantes }} pend.</span>
                                </div>
                                <div style="height:6px;border-radius:999px;background:var(--spa-border-soft);overflow:hidden;margin-top:3px">
                                    <div style="height:100%;width:{{ $p->progreso_sesiones }}%;border-radius:999px;background:var(--spa-primary-dark)"></div>
                                </div>
                            </div>
                        </td>
                        <td data-label="Pago / Saldo">
                            <div class="tc-stack" style="min-width:155px">
                                <div class="d-flex justify-content-between align-items-center gap-2" style="font-size:.8rem">
                                    <span class="spa-badge {{ $p->estado_pago_badge }}" style="font-size:.66rem">{{ $p->estado_pago_label }}</span>
                                    <strong class="tabular-nums">{{ $sim }} {{ number_format($p->total_acordado, 2) }}</strong>
                                </div>
                                <small class="text-spa-muted d-block mt-1 tabular-nums">
                                    Pagado: {{ $sim }} {{ number_format($p->total_pagado, 2) }}
                                    @if($p->saldo_pendiente > 0.009)
                                        · <strong class="text-danger">Saldo: {{ $sim }} {{ number_format($p->saldo_pendiente, 2) }}</strong>
                                    @endif
                                </small>
                            </div>
                        </td>
                        <td data-label="Estado">
                            <span class="spa-badge {{ $p->estado_badge }}">{{ $p->estado_label }}</span>
                        </td>
                        <td class="text-end tc-actions">
                            <a href="{{ route('planes.show', $p) }}" class="btn btn-sm btn-spa-primary"><i class="bi bi-eye"></i> Ver</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $planes->links() }}</div>
    @endif
</div>
@endsection
