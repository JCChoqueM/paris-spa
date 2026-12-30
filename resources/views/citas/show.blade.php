@extends('layouts.app')
@section('titulo', 'Cita #' . $cita->id)

@push('styles')
<style>
    .cita-back-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: .84rem;
        font-weight: 600;
        color: var(--spa-muted);
        text-decoration: none;
        margin-bottom: .75rem;
        transition: color .14s ease;
    }
    .cita-back-link:hover { color: var(--spa-primary-dark); }

    /* Hero / resumen principal */
    .cita-hero {
        position: relative;
        overflow: hidden;
        padding: 1.15rem 1.25rem;
        border-radius: var(--spa-radius);
        background: #fff;
        border: 1px solid var(--spa-border-soft);
        border-left: 6px solid var(--hero-accent, var(--spa-primary));
        box-shadow: 0 4px 16px rgba(46, 28, 51, .06);
        margin-bottom: 1rem;
    }
    .cita-hero-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }
    .cita-hero-date {
        font-size: 1.32rem;
        font-weight: 800;
        color: var(--spa-secondary-dark);
        line-height: 1.2;
        margin: 0;
    }
    .cita-hero-id {
        font-size: .74rem;
        font-weight: 700;
        color: var(--spa-muted);
        background: var(--spa-surface-soft);
        padding: 2px 8px;
        border-radius: 999px;
        font-variant-numeric: tabular-nums;
    }
    .cita-hero-time {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: .35rem;
        font-size: .96rem;
        font-weight: 700;
        color: var(--spa-primary-dark);
        font-variant-numeric: tabular-nums;
    }
    .cita-hero-badges {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .45rem;
        margin-top: .7rem;
    }
    .cita-estado-desc {
        font-size: .8rem;
        color: var(--spa-muted);
        margin-top: .35rem;
    }
    .cita-hero-total-box {
        text-align: right;
        background: var(--spa-surface-tint);
        border: 1px solid var(--spa-border-soft);
        border-radius: 12px;
        padding: .55rem .95rem;
        min-width: 132px;
    }
    .cita-hero-total-box .lbl {
        font-size: .7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .5px;
        color: var(--spa-muted);
    }
    .cita-hero-total-box .val {
        font-size: 1.38rem;
        font-weight: 800;
        color: var(--spa-secondary-dark);
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    .cita-hero-actions {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
        margin-top: .95rem;
        padding-top: .9rem;
        border-top: 1px solid var(--spa-border-soft);
    }
    .cita-hero-actions .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        font-weight: 600;
    }

    /* Selector visual de estado */
    .cita-status-card {
        background: #fff;
        border: 1px solid var(--spa-border-soft);
        border-radius: var(--spa-radius);
        padding: .9rem 1.1rem;
        margin-bottom: 1rem;
        box-shadow: 0 2px 10px rgba(46, 28, 51, .04);
    }
    .cita-status-title {
        font-size: .78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .45px;
        color: var(--spa-muted);
        margin-bottom: .6rem;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .cita-status-groups {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .5rem 1rem;
    }
    .cita-status-group {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .4rem;
    }
    .cita-status-divider {
        width: 1px;
        height: 24px;
        background: var(--spa-border-soft);
    }
    .cita-step-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: .4rem .82rem;
        border-radius: 999px;
        border: 1.5px solid var(--step-border, var(--spa-border));
        background: #fff;
        color: var(--step-text, var(--spa-secondary));
        font-size: .8rem;
        font-weight: 700;
        line-height: 1.2;
        cursor: pointer;
        transition: all .14s ease;
    }
    .cita-step-btn:hover {
        background: var(--step-bg, var(--spa-surface-tint));
        transform: translateY(-1px);
    }
    .cita-step-btn.is-current {
        background: var(--step-solid, var(--spa-primary-dark));
        border-color: var(--step-solid, var(--spa-primary-dark));
        color: #fff;
        box-shadow: 0 3px 10px rgba(0, 0, 0, .14);
        cursor: default;
        transform: none;
    }
    .cita-step-btn:focus-visible {
        outline: 3px solid var(--spa-accent);
        outline-offset: 2px;
    }

    /* Tarjetas de contenido */
    .cita-section-title {
        font-size: .95rem;
        font-weight: 700;
        color: var(--spa-secondary);
        display: flex;
        align-items: center;
        gap: 7px;
        margin: 0 0 .8rem;
    }
    .cita-section-title i { color: var(--spa-primary); }

    /* Lista de servicios */
    .cita-service-item {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: .75rem;
        padding: .68rem 0;
        border-bottom: 1px dashed rgba(164, 133, 152, .35);
    }
    .cita-service-item:first-child { padding-top: 0; }
    .cita-service-name {
        font-weight: 600;
        color: var(--spa-text);
        font-size: .92rem;
        line-height: 1.3;
    }
    .cita-service-dur {
        font-size: .78rem;
        color: var(--spa-muted);
        margin-top: 2px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .cita-service-price {
        font-weight: 700;
        color: var(--spa-secondary-dark);
        font-size: .92rem;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .cita-service-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding-top: .78rem;
        margin-top: .1rem;
    }
    .cita-service-summary .sum-meta {
        font-size: .82rem;
        color: var(--spa-muted);
        font-weight: 600;
    }
    .cita-service-summary .sum-total {
        font-size: 1.12rem;
        font-weight: 800;
        color: var(--spa-primary-darker);
        font-variant-numeric: tabular-nums;
    }

    /* Tarjeta cliente */
    .cita-client-row {
        display: flex;
        align-items: center;
        gap: .8rem;
    }
    .cita-client-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--spa-primary), var(--spa-accent));
        color: #fff;
        font-size: 1.2rem;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 3px 10px rgba(122, 61, 94, .22);
    }
    .cita-client-name {
        font-size: 1.02rem;
        font-weight: 700;
        color: var(--spa-secondary-dark);
        line-height: 1.25;
    }
    .cita-contact-list {
        display: flex;
        flex-direction: column;
        gap: .4rem;
        margin: .85rem 0;
        font-size: .86rem;
    }
    .cita-contact-item {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--spa-text);
        text-decoration: none;
        overflow-wrap: anywhere;
    }
    .cita-contact-item:hover { color: var(--spa-primary-dark); }
    .cita-contact-item i { color: var(--spa-primary); width: 16px; text-align: center; flex-shrink: 0; }

    /* Lista de información adicional */
    .cita-info-row {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: .75rem;
        padding: .6rem 0;
        border-bottom: 1px solid var(--spa-border-soft);
        font-size: .86rem;
    }
    .cita-info-row:first-of-type { padding-top: 0; }
    .cita-info-row:last-of-type { border-bottom: 0; padding-bottom: 0; }
    .cita-info-lbl {
        color: var(--spa-muted);
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-shrink: 0;
    }
    .cita-info-val {
        text-align: right;
        color: var(--spa-text);
        min-width: 0;
    }

    /* Notas */
    .cita-notes-box {
        background: var(--spa-surface-tint);
        border: 1px solid var(--spa-border-soft);
        border-left: 4px solid var(--spa-accent);
        border-radius: 10px;
        padding: .75rem .9rem;
        font-size: .9rem;
        color: var(--spa-text);
        white-space: pre-line;
        line-height: 1.45;
    }

    /* Zona de peligro separada */
    .cita-danger-zone {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: .75rem;
        margin-top: .5rem;
        padding: .8rem 1rem;
        border-radius: 12px;
        border: 1px dashed rgba(214, 54, 56, .38);
        background: rgba(214, 54, 56, .03);
    }
    .cita-danger-zone small {
        color: var(--spa-muted);
        font-size: .8rem;
    }

    @media (max-width: 576px) {
        .cita-hero { padding: .95rem .95rem; }
        .cita-hero-date { font-size: 1.12rem; }
        .cita-hero-total-box {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-align: left;
            padding: .48rem .8rem;
        }
        .cita-hero-total-box .val { font-size: 1.18rem; }
        .cita-hero-actions .btn { flex: 1 1 auto; }
        .cita-status-divider { display: none; }
        .cita-step-btn { flex: 1 1 auto; justify-content: center; font-size: .77rem; padding: .38rem .6rem; }
        .cita-info-row { flex-direction: column; gap: .2rem; }
        .cita-info-val { text-align: left; }
    }
</style>
@endpush

@section('contenido')
@php
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $user = auth()->user();
    $puedeAgendar = $user?->tieneRol(['admin', 'recepcionista', 'profesional']) ?? false;
    $puedeCobrar = $user?->tieneRol(['admin', 'recepcionista', 'cajero', 'profesional']) ?? false;
    $puedeCambiarEstado = $user?->tieneRol(['admin', 'recepcionista', 'profesional']) ?? false;
    $planesPendientesDescuento = ($cita->cliente && isset($planesActivos))
        ? $planesActivos->filter(fn ($pl) => $pl->sesiones_restantes > 0 && ! $cita->planSesionesRegistros->contains('plan_sesion_id', $pl->id))
        : collect();
    $hayPlanPendienteDescuento = $planesPendientesDescuento->isNotEmpty();
    $duracionTotal = (int) $cita->servicios->sum('duracion_min');

    $estadoMeta = [
        'pendiente'  => ['var' => 'var(--spa-warning)', 'bg' => 'var(--spa-warning-bg)', 'txt' => '#8a4b00', 'icon' => 'bi-hourglass-split',  'lbl' => 'Pendiente',  'desc' => 'Registrada y pendiente de confirmación.'],
        'confirmada' => ['var' => 'var(--spa-info)',    'bg' => 'var(--spa-info-bg)',    'txt' => '#13497d', 'icon' => 'bi-check-circle',     'lbl' => 'Confirmada', 'desc' => 'Confirmada por el cliente.'],
        'realizada'  => ['var' => 'var(--spa-success)', 'bg' => 'var(--spa-success-bg)', 'txt' => '#155d2c', 'icon' => 'bi-patch-check-fill', 'lbl' => 'Asistido',   'desc' => 'Servicio atendido y completado.'],
        'cancelada'  => ['var' => 'var(--spa-danger)',  'bg' => 'var(--spa-danger-bg)',  'txt' => '#841c1d', 'icon' => 'bi-x-circle',         'lbl' => 'Cancelada',  'desc' => 'Cita cancelada con anticipación.'],
        'no_show'    => ['var' => 'var(--spa-noshow)',  'bg' => 'var(--spa-noshow-bg)',  'txt' => '#4c1d95', 'icon' => 'bi-person-x-fill',    'lbl' => 'No asistió', 'desc' => 'El cliente no se presentó a la cita.'],
    ];
    $actualMeta = $estadoMeta[$cita->estado] ?? $estadoMeta['pendiente'];

    $sucCol = $cita->cabina?->color ?: '#7a3d5e';
    $h = ltrim($sucCol, '#');
    $sucBg = strlen($h) === 6
        ? sprintf('#%02x%02x%02x', (int) round(hexdec(substr($h,0,2))*0.22 + 255*0.78), (int) round(hexdec(substr($h,2,2))*0.22 + 255*0.78), (int) round(hexdec(substr($h,4,2))*0.22 + 255*0.78))
        : '#f3e8ef';
@endphp

<a href="{{ route('citas.index') }}" class="cita-back-link">
    <i class="bi bi-arrow-left"></i> Volver a la agenda
</a>

{{-- Resumen principal --}}
<section class="cita-hero" id="sec-cita-hero" style="--hero-accent: {{ $actualMeta['var'] }}">
    <div class="cita-hero-top">
        <div style="min-width:0;flex:1">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h2 class="cita-hero-date">{{ ucfirst($cita->fecha->locale('es')->isoFormat('dddd D [de] MMMM, YYYY')) }}</h2>
                <span class="cita-hero-id">#{{ $cita->id }}</span>
                @if($cita->fecha->isToday())
                    <span class="badge-hoy">Hoy</span>
                @endif
            </div>
            <div class="cita-hero-time">
                <i class="bi bi-clock"></i>
                <span>{{ \Carbon\Carbon::parse($cita->hora_inicio)->format('H:i') }} – {{ \Carbon\Carbon::parse($cita->hora_fin)->format('H:i') }}</span>
                @if($duracionTotal > 0)
                    <span class="text-spa-muted fw-semibold" style="font-size:.82rem">({{ \App\Support\Formato::duracion($duracionTotal) }})</span>
                @endif
            </div>
            <div class="cita-hero-badges">
                <span class="spa-badge {{ $cita->estado_badge }}">
                    <i class="bi {{ $actualMeta['icon'] }}"></i> {{ $cita->estado_label }}
                </span>
                @if($cita->cabina)
                    <span class="badge-sucursal badge-sucursal-lg" style="--suc-color: {{ $sucCol }}; --suc-bg: {{ $sucBg }}">
                        <i class="bi bi-building-fill" style="color:{{ $sucCol }}"></i>
                        {{ $cita->cabina->nombre }}
                    </span>
                @endif
                @if($cita->ventaActiva)
                    <span class="spa-badge success"><i class="bi bi-check2-all"></i> Cobrada</span>
                @endif
            </div>
            <div class="cita-estado-desc">{{ $actualMeta['desc'] }}</div>
        </div>

        <div class="cita-hero-total-box">
            <div class="lbl">Total</div>
            <div class="val">{{ $sim }} {{ number_format($cita->total, 2) }}</div>
        </div>
    </div>

    @if($puedeCobrar || $puedeAgendar)
        <div class="cita-hero-actions">
            @if($puedeCobrar)
                @if($cita->ventaActiva)
                    <a href="{{ route('ventas.show', $cita->ventaActiva) }}" class="btn" style="background:var(--spa-success);color:#fff">
                        <i class="bi bi-receipt"></i> Ver recibo ({{ $cita->ventaActiva->numero }})
                    </a>
                @elseif(!in_array($cita->estado, ['cancelada', 'no_show'], true))
                    @if($hayPlanPendienteDescuento)
                        <a href="#sec-cita-planes" class="btn" style="background:#D97706;color:#fff">
                            <i class="bi bi-layers"></i> Descontar del plan
                        </a>
                    @endif
                    <a href="{{ route('ventas.tpv', ['cita_id' => $cita->id]) }}" class="btn" style="background:var(--spa-success);color:#fff"
                       @if($hayPlanPendienteDescuento) title="Atención: el cliente tiene un plan activo. Úsalo solo si vas a cobrar servicios o productos aparte del paquete." @endif>
                        <i class="bi bi-cash-coin"></i> Cobrar cita
                    </a>
                @endif
            @endif
            @if($puedeAgendar && !in_array($cita->estado, ['cancelada', 'no_show', 'realizada'], true))
                <button type="button" class="btn btn-spa-secondary" data-bs-toggle="modal" data-bs-target="#modalReprogramar">
                    <i class="bi bi-calendar2-range"></i> Reprogramar
                </button>
            @endif
            @if($puedeAgendar)
                <a href="{{ route('citas.edit', $cita) }}" class="btn btn-spa-primary">
                    <i class="bi bi-pencil"></i> Editar
                </a>
            @endif
        </div>
    @endif
</section>

{{-- Cambio rápido de estado --}}
<section class="cita-status-card" aria-label="Estado de la cita">
    <div class="cita-status-title">
        <i class="bi bi-arrow-repeat"></i>
        <span>{{ $puedeCambiarEstado ? 'Actualizar estado de la cita' : 'Estado de la cita' }}</span>
    </div>
    @if($puedeCambiarEstado)
        <div class="cita-status-groups">
            <div class="cita-status-group" role="group" aria-label="Progreso de la cita">
                @foreach(['pendiente', 'confirmada', 'realizada'] as $est)
                    @php $m = $estadoMeta[$est]; $esActual = $cita->estado === $est; @endphp
                    @if($esActual)
                        <span class="cita-step-btn is-current" style="--step-solid: {{ $m['var'] }}" aria-current="step">
                            <i class="bi bi-check2"></i> {{ $m['lbl'] }}
                        </span>
                    @else
                        <form action="{{ route('citas.estado', $cita) }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="estado" value="{{ $est }}">
                            <button type="submit" class="cita-step-btn" title="{{ $m['desc'] }}"
                                    style="--step-border: {{ $m['var'] }}; --step-bg: {{ $m['bg'] }}; --step-text: {{ $m['txt'] }}">
                                <i class="bi {{ $m['icon'] }}"></i> {{ $m['lbl'] }}
                            </button>
                        </form>
                    @endif
                @endforeach
            </div>

            <div class="cita-status-divider" aria-hidden="true"></div>

            <div class="cita-status-group" role="group" aria-label="Incidencias">
                @foreach(['cancelada', 'no_show'] as $est)
                    @php $m = $estadoMeta[$est]; $esActual = $cita->estado === $est; $bloqueadoCobro = !$esActual && (bool) $cita->ventaActiva; @endphp
                    @if($esActual)
                        <span class="cita-step-btn is-current" style="--step-solid: {{ $m['var'] }}" aria-current="step">
                            <i class="bi bi-check2"></i> {{ $m['lbl'] }}
                        </span>
                    @elseif($bloqueadoCobro)
                        <span class="cita-step-btn" style="opacity:.45;cursor:not-allowed;background:#f4f2f6;color:var(--spa-muted);border-color:var(--spa-border-soft)"
                              title="Anula primero el recibo {{ $cita->ventaActiva->numero }} desde Ventas">
                            <i class="bi bi-lock"></i> {{ $m['lbl'] }}
                        </span>
                    @else
                        <form action="{{ route('citas.estado', $cita) }}" method="POST" class="d-inline">
                            @csrf
                            <input type="hidden" name="estado" value="{{ $est }}">
                            <button type="submit" class="cita-step-btn" title="{{ $m['desc'] }}"
                                    style="--step-border: {{ $m['var'] }}; --step-bg: {{ $m['bg'] }}; --step-text: {{ $m['txt'] }}">
                                <i class="bi {{ $m['icon'] }}"></i> {{ $m['lbl'] }}
                            </button>
                        </form>
                    @endif
                @endforeach
            </div>
        </div>
    @else
        <div class="text-spa-muted" style="font-size:.86rem">
            <i class="bi bi-lock"></i> Vista de solo lectura según tu rol.
        </div>
    @endif
</section>

{{-- Cuerpo en 2 columnas --}}
<div class="row g-3">
    {{-- Columna principal: Servicios, Notas e Historial --}}
    <div class="col-12 col-lg-7">
        <div class="spa-card" id="sec-cita-servicios">
            <h5 class="cita-section-title">
                <i class="bi bi-flower2"></i> Servicios
                <span class="cita-count-chip ms-auto">{{ $cita->servicios->count() }}</span>
            </h5>
            @if($cita->servicios->isEmpty())
                <p class="text-spa-muted mb-0">Sin servicios registrados.</p>
            @else
                <div>
                    @foreach($cita->servicios as $s)
                        <div class="cita-service-item">
                            <div>
                                <div class="cita-service-name">{{ $s->descripcion }}</div>
                                <div class="cita-service-dur"><i class="bi bi-clock"></i> {{ \App\Support\Formato::duracion($s->duracion_min) }}</div>
                            </div>
                            <div class="cita-service-price">{{ $sim }} {{ number_format($s->precio, 2) }}</div>
                        </div>
                    @endforeach
                </div>
                <div class="cita-service-summary">
                    <span class="sum-meta">
                        <i class="bi bi-hourglass-bottom"></i> Duración total: {{ \App\Support\Formato::duracion($duracionTotal) }}
                    </span>
                    <span class="sum-total">Total: {{ $sim }} {{ number_format($cita->total, 2) }}</span>
                </div>
            @endif
        </div>

        @if($cita->notas)
            <div class="spa-card">
                <h5 class="cita-section-title"><i class="bi bi-journal-text"></i> Notas</h5>
                <div class="cita-notes-box">{{ $cita->notas }}</div>
            </div>
        @endif

        {{-- Productos de uso interno consumidos en esta cita --}}
        <div class="spa-card" id="productos-uso-interno">
            <h5 class="cita-section-title">
                <i class="bi bi-droplet-half"></i> Productos usados (uso interno)
                <span class="cita-count-chip ms-auto">{{ $cita->productosUsados->count() }}</span>
            </h5>

            @if($cita->productosUsados->isEmpty())
                <p class="text-spa-muted mb-3" style="font-size:.86rem">Aún no se registraron productos de uso interno en esta atención.</p>
            @else
                <div class="table-responsive table-cards-wrap mb-3">
                    <table class="spa-table table-cards-mobile">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Cant.</th>
                                <th>Sucursal</th>
                                <th>Nota</th>
                                @if($puedeCambiarEstado)<th class="text-end"></th>@endif
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($cita->productosUsados as $cp)
                            <tr>
                                <td class="tc-head">
                                    <strong>{{ $cp->producto?->nombre ?? 'Producto eliminado' }}</strong>
                                    <br><small class="text-spa-muted">{{ $cp->created_at->format('d/m H:i') }} · {{ $cp->user?->name ?? '—' }}</small>
                                </td>
                                <td data-label="Cant."><strong>{{ $cp->cantidad }}</strong> {{ $cp->producto?->unidad ?? 'u' }}</td>
                                <td data-label="Sucursal"><small>{{ $cp->cabina?->nombre ?? '—' }}</small></td>
                                <td data-label="Nota"><small>{{ $cp->nota ?? '—' }}</small></td>
                                @if($puedeCambiarEstado)
                                    <td class="text-end tc-actions">
                                        <form action="{{ route('citas.productos.destroy', [$cita, $cp]) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('¿Quitar este producto y devolver las unidades al stock?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm" style="background:rgba(214,54,56,.12);color:var(--spa-danger)" title="Quitar y devolver stock">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if($puedeCambiarEstado)
                @if($productosInternos->isEmpty())
                    <div class="alert alert-light border mb-0" style="font-size:.84rem">
                        <i class="bi bi-info-circle text-spa-primary"></i>
                        <div>
                            No hay productos activos marcados como <strong>Uso interno</strong>.
                            @if($user?->esAdmin())
                                <a href="{{ route('productos.index') }}" class="fw-bold">Activar en Productos &amp; Stock</a>
                            @else
                                Solicita al administrador habilitar «Uso interno» en los productos.
                            @endif
                        </div>
                    </div>
                @else
                    <form action="{{ route('citas.productos.store', $cita) }}" method="POST" class="row g-2 align-items-end pt-2" style="border-top:1px dashed var(--spa-border-soft)">
                        @csrf
                        <div class="col-12 col-md-4">
                            <label class="form-label mb-1" style="font-size:.76rem;color:var(--spa-muted)">Producto (uso interno) *</label>
                            <select name="producto_id" id="cpProductoId" class="form-select form-select-sm" required onchange="actualizarStockUsoInterno()">
                                <option value="">— Seleccionar —</option>
                                @foreach($productosInternos as $pi)
                                    @php
                                        $piStocks = [];
                                        foreach ($cabinas as $cab) {
                                            $piStocks[(string) $cab->id] = (int) ($pi->stocks->firstWhere('cabina_id', $cab->id)?->stock_actual ?? 0);
                                        }
                                    @endphp
                                    <option value="{{ $pi->id }}" data-unidad="{{ $pi->unidad }}" data-stocks='@json($piStocks)'>
                                        {{ $pi->nombre }} (total: {{ $pi->stock_actual }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @if($cabinas->isNotEmpty())
                        <div class="col-12 col-md-4">
                            <label class="form-label mb-1 d-block" style="font-size:.76rem;color:var(--spa-muted)">Sucursal *</label>
                            @if($cabinas->count() <= 6)
                                <div class="spa-pill-group">
                                    @foreach($cabinas as $cab)
                                        @php $cc = $cab->color ?: '#7a3d5e'; @endphp
                                        <label class="spa-radio-pill" style="--pill-color: {{ $cc }}">
                                            <input type="radio" name="cabina_id" value="{{ $cab->id }}"
                                                   class="cp-cabina-radio"
                                                   {{ (int) ($cita->cabina_id ?: $cabinas->first()?->id) === (int) $cab->id ? 'checked' : '' }}
                                                   onchange="actualizarStockUsoInterno()">
                                            <span><span class="spa-branch-dot" style="--branch-color: {{ $cc }}"></span>{{ $cab->nombre }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <select name="cabina_id" id="cpCabinaId" class="form-select form-select-sm" required onchange="actualizarStockUsoInterno()">
                                    @foreach($cabinas as $cab)
                                        <option value="{{ $cab->id }}" {{ (int) $cita->cabina_id === (int) $cab->id ? 'selected' : '' }}>{{ $cab->nombre }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        @endif
                        <div class="col-5 col-md-2">
                            <label class="form-label mb-1" style="font-size:.76rem;color:var(--spa-muted)">Cant. *</label>
                            <input type="number" name="cantidad" id="cpCantidad" class="form-control form-control-sm" min="1" value="1" required>
                        </div>
                        <div class="col-7 col-md-2">
                            <button type="submit" id="cpBtnAdd" class="btn btn-spa-primary btn-sm w-100"><i class="bi bi-plus-lg"></i> Usar</button>
                        </div>
                        <div class="col-12">
                            <input type="text" name="nota" class="form-control form-control-sm" maxlength="255" placeholder="Nota opcional (ej. aplicado en zona facial...)">
                            <small id="cpStockInfo" class="text-spa-muted d-block mt-1" style="font-size:.74rem"></small>
                        </div>
                    </form>
                @endif
            @endif
        </div>

        {{-- Planes de sesiones activos del cliente --}}
        @if($cita->cliente && isset($planesActivos) && $planesActivos->isNotEmpty())
            <div class="spa-card" id="sec-cita-planes" @if($hayPlanPendienteDescuento && $cita->estado === 'realizada' && ! $cita->ventaActiva) style="border:1.5px solid #F0C36D;background:#FFFDF6" @endif>
                <h5 class="cita-section-title mb-2"><i class="bi bi-layers"></i> Planes de sesiones activos</h5>
                @if($hayPlanPendienteDescuento && ! $cita->ventaActiva && ! in_array($cita->estado, ['cancelada', 'no_show'], true))
                    <div class="p-2 px-3 mb-2 rounded border d-flex align-items-start gap-2" style="background:#FFF8E7;border-color:#F0C36D !important;color:#6E4B00;font-size:.8rem">
                        <i class="bi bi-exclamation-circle-fill flex-shrink-0 mt-1" style="color:#B7791F"></i>
                        <div>
                            <strong>Evita cobrar doble:</strong> si esta cita pertenece al plan del cliente, pulsa <strong>Descontar sesión</strong> abajo y no la cobres de nuevo en el TPV. Los pagos pendientes se cobran en <strong>Planes de sesiones → Pagos y abonos</strong>.
                        </div>
                    </div>
                @endif
                <div class="d-flex flex-column gap-2">
                    @foreach($planesActivos as $pl)
                        @php $yaVinculada = $cita->planSesionesRegistros->contains('plan_sesion_id', $pl->id); @endphp
                        <div class="p-2 px-3 rounded border d-flex justify-content-between align-items-center flex-wrap gap-2" style="background:var(--spa-surface-tint);font-size:.84rem">
                            <div>
                                <a href="{{ route('planes.show', $pl) }}" class="fw-bold text-decoration-none" style="color:var(--spa-secondary-dark)">{{ $pl->titulo }}</a>
                                <div class="text-spa-muted tabular-nums" style="font-size:.76rem">
                                    {{ $pl->sesiones_realizadas }}/{{ $pl->sesiones_total }} sesiones
                                    @if($pl->saldo_pendiente > 0.009)
                                        · <span class="text-danger">Saldo: {{ $sim ?? ($configEmpresa?->simbolo_moneda ?? 'Bs') }} {{ number_format($pl->saldo_pendiente, 2) }}</span>
                                    @else
                                        · <span class="text-success">Pagado</span>
                                    @endif
                                </div>
                            </div>
                            @if($yaVinculada)
                                <span class="spa-badge success"><i class="bi bi-check2"></i> Sesión descontada</span>
                            @elseif($puedeCambiarEstado && $pl->sesiones_restantes > 0)
                                <form method="POST" action="{{ route('planes.sesiones.store', $pl) }}">
                                    @csrf
                                    <input type="hidden" name="fecha" value="{{ $cita->fecha->format('Y-m-d') }}">
                                    <input type="hidden" name="cabina_id" value="{{ $cita->cabina_id }}">
                                    <input type="hidden" name="cita_id" value="{{ $cita->id }}">
                                    <input type="hidden" name="profesional_id" value="{{ $cita->profesional_id }}">
                                    <input type="hidden" name="nota" value="Descontada desde cita #{{ $cita->id }}">
                                    <button type="submit" class="btn btn-sm btn-spa-primary"><i class="bi bi-check2-square"></i> Descontar sesión</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Acceso rápido al historial clínico vinculado a esta cita --}}
        @if($cita->cliente)
            <div class="spa-card" id="sec-cita-clinico">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <h5 class="cita-section-title mb-0"><i class="bi bi-clipboard2-pulse"></i> Historial clínico</h5>
                    @if($puedeCambiarEstado)
                        <a href="{{ route('clientes.show', ['cliente' => $cita->cliente, 'cita_id' => $cita->id]) }}#historial-clinico" class="btn btn-sm btn-spa-secondary">
                            <i class="bi bi-plus-lg"></i> Registrar / planificar
                        </a>
                    @endif
                </div>
                @if($cita->historiales->isEmpty())
                    <p class="text-spa-muted mb-0" style="font-size:.85rem">Aún no hay registro clínico vinculado a esta cita.</p>
                @else
                    @foreach($cita->historiales as $h)
                        <div class="p-2 rounded border mb-2" style="background:var(--spa-surface-tint);font-size:.85rem">
                            <div class="d-flex justify-content-between gap-2 flex-wrap">
                                <strong>{{ $h->fecha->format('d/m/Y') }}@if($h->motivo_consulta) · {{ $h->motivo_consulta }}@endif</strong>
                                <small class="text-spa-muted">{{ $h->user?->name ?? '—' }}</small>
                            </div>
                            @if($h->diagnostico_observaciones)
                                <div class="mt-1"><strong>Obs.:</strong> {{ $h->diagnostico_observaciones }}</div>
                            @endif
                            @if($h->proximo_encuentro_fecha || $h->proximo_encuentro_plan)
                                <div class="mt-1 text-spa-primary-dark">
                                    <i class="bi bi-calendar-heart"></i>
                                    <strong>Próximo encuentro:</strong>
                                    {{ $h->proximo_encuentro_fecha?->format('d/m/Y') ?? 'Por definir' }}
                                    @if($h->proximo_encuentro_plan) — {{ $h->proximo_encuentro_plan }}@endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                @endif
            </div>
        @endif

        @if($cita->reprogramaciones->isNotEmpty())
            <div class="spa-card">
                <h5 class="cita-section-title">
                    <i class="bi bi-clock-history"></i> Historial de reprogramaciones
                    <span class="cita-count-chip ms-auto">{{ $cita->reprogramaciones->count() }}</span>
                </h5>
                <div class="table-responsive table-cards-wrap">
                    <table class="spa-table table-cards-mobile">
                        <thead>
                            <tr>
                                <th>Registrado</th>
                                <th>Horario anterior</th>
                                <th>Nuevo horario</th>
                                <th>Motivo</th>
                                <th>Por</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach($cita->reprogramaciones as $rep)
                            <tr>
                                <td class="tc-head"><small>{{ $rep->created_at->format('d/m/Y H:i') }}</small></td>
                                <td data-label="Anterior">
                                    <div class="tc-stack">
                                        <span style="text-decoration:line-through;color:var(--spa-muted)">
                                            {{ $rep->fecha_anterior->format('d/m/Y') }}
                                            {{ substr((string) $rep->hora_inicio_anterior, 0, 5) }}–{{ substr((string) $rep->hora_fin_anterior, 0, 5) }}
                                        </span>
                                        @if($rep->cabinaAnterior && (int) $rep->cabina_anterior_id !== (int) $rep->cabina_nueva_id)
                                            <div style="font-size:.74rem;color:var(--spa-muted)">Suc.: {{ $rep->cabinaAnterior->nombre }}</div>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Nuevo">
                                    <div class="tc-stack">
                                        <strong>
                                            {{ $rep->fecha_nueva->format('d/m/Y') }}
                                            {{ substr((string) $rep->hora_inicio_nueva, 0, 5) }}–{{ substr((string) $rep->hora_fin_nueva, 0, 5) }}
                                        </strong>
                                        @if($rep->cabinaNueva && (int) $rep->cabina_anterior_id !== (int) $rep->cabina_nueva_id)
                                            <div style="font-size:.74rem;color:var(--spa-primary-dark)">Suc.: {{ $rep->cabinaNueva->nombre }}</div>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Motivo"><small>{{ $rep->motivo ?? '—' }}</small></td>
                                <td data-label="Por"><small>{{ $rep->user?->name ?? '—' }}</small></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    {{-- Columna lateral: Cliente e Información adicional --}}
    <div class="col-12 col-lg-5">
        <div class="spa-card">
            <h5 class="cita-section-title"><i class="bi bi-person-heart"></i> Cliente</h5>
            @if($cita->cliente)
                <div class="cita-client-row">
                    <div class="cita-client-avatar">
                        {{ strtoupper(mb_substr($cita->cliente->nombre ?? 'C', 0, 1)) }}
                    </div>
                    <div style="min-width:0">
                        <div class="cita-client-name">{{ $cita->cliente->nombre_completo }}</div>
                        @if($cita->cliente->documento)
                            <small class="text-spa-muted">{{ $cita->cliente->documento }}</small>
                        @endif
                    </div>
                </div>
                <div class="cita-contact-list">
                    @if($cita->cliente->telefono)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $cita->cliente->telefono) }}" class="cita-contact-item">
                            <i class="bi bi-telephone-fill"></i>
                            <span>{{ $cita->cliente->telefono }}</span>
                        </a>
                    @endif
                    @if($cita->cliente->email)
                        <a href="mailto:{{ $cita->cliente->email }}" class="cita-contact-item">
                            <i class="bi bi-envelope-fill"></i>
                            <span>{{ $cita->cliente->email }}</span>
                        </a>
                    @endif
                    @if(!$cita->cliente->telefono && !$cita->cliente->email)
                        <span class="text-spa-muted" style="font-size:.82rem">Sin teléfono ni correo registrados.</span>
                    @endif
                </div>
                <a href="{{ route('clientes.show', $cita->cliente) }}" class="btn btn-spa-secondary btn-sm w-100">
                    <i class="bi bi-person-vcard"></i> Ver ficha del cliente
                </a>
            @else
                <p class="text-spa-muted mb-0">Sin cliente asignado.</p>
            @endif
        </div>

        <div class="spa-card">
            <h5 class="cita-section-title"><i class="bi bi-info-circle"></i> Información</h5>

            <div class="cita-info-row">
                <span class="cita-info-lbl"><i class="bi bi-building"></i> Sucursal</span>
                <span class="cita-info-val">
                    @if($cita->cabina)
                        <span class="badge-sucursal" style="--suc-color: {{ $sucCol }}; --suc-bg: {{ $sucBg }}">
                            <i class="bi bi-building-fill" style="color:{{ $sucCol }}"></i>
                            {{ $cita->cabina->nombre }}
                        </span>
                    @else
                        <span class="text-spa-muted">Sin asignar</span>
                    @endif
                </span>
            </div>

            @if($cita->estado === 'realizada' && $cita->profesional)
                <div class="cita-info-row">
                    <span class="cita-info-lbl"><i class="bi bi-person-check"></i> Atendida por</span>
                    <span class="cita-info-val">
                        <span style="display:inline-flex;align-items:center;gap:5px;padding:2px 9px;border-radius:999px;background:var(--spa-success-bg);color:#155d2c;font-weight:700;font-size:.82rem">
                            <i class="bi bi-person-check-fill"></i>
                            {{ $cita->profesional->name }}
                        </span>
                    </span>
                </div>
            @endif

            <div class="cita-info-row">
                <span class="cita-info-lbl"><i class="bi bi-receipt"></i> Pago</span>
                <span class="cita-info-val">
                    @if($cita->ventaActiva)
                        <a href="{{ route('ventas.show', $cita->ventaActiva) }}" class="fw-bold">
                            {{ $cita->ventaActiva->numero }}
                        </a>
                        <div style="font-size:.74rem;color:var(--spa-muted)">
                            {{ $cita->ventaActiva->metodo_label }}@if($cita->ventaActiva->metodo_otro_detalle) ({{ $cita->ventaActiva->metodo_otro_detalle }})@endif
                        </div>
                    @else
                        <span class="text-spa-muted">Pendiente de cobro</span>
                    @endif
                </span>
            </div>

            <div class="cita-info-row">
                <span class="cita-info-lbl"><i class="bi bi-person-plus"></i> Registrada</span>
                <span class="cita-info-val">
                    <div class="fw-semibold">{{ $cita->creadaPor?->name ?? '—' }}</div>
                    <small class="text-spa-muted">{{ $cita->created_at->format('d/m/Y H:i') }}</small>
                </span>
            </div>
        </div>
    </div>
</div>

@if($user?->esAdmin())
    <div class="cita-danger-zone">
        <div>
            <strong style="font-size:.86rem;color:var(--spa-danger)"><i class="bi bi-exclamation-triangle"></i> Zona de administración</strong><br>
            @if($cita->ventaActiva)
                <small>Para eliminar esta cita primero debes anular la venta <strong>{{ $cita->ventaActiva->numero }}</strong> desde Ventas.</small>
            @else
                <small>Eliminar esta cita la quitará de la agenda.</small>
            @endif
        </div>
        @if($cita->ventaActiva)
            <a href="{{ route('ventas.show', $cita->ventaActiva) }}" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-receipt"></i> Ver venta
            </a>
        @else
            <form action="{{ route('citas.destroy', $cita) }}" method="POST" onsubmit="return confirm('¿Eliminar esta cita?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash"></i> Eliminar cita
                </button>
            </form>
        @endif
    </div>
@endif

<nav class="spa-float-nav d-lg-none" id="cita-show-float-nav" data-spa-float-nav>
    <button type="button" class="spa-float-step is-active" data-spa-jump="#sec-cita-hero">
        <span class="num">1</span> Cita
    </button>
    <button type="button" class="spa-float-step" data-spa-jump="#sec-cita-servicios">
        <span class="num">2</span> Servicios
    </button>
    <button type="button" class="spa-float-step" data-spa-jump="#productos-uso-interno">
        <span class="num">3</span> Uso int.
    </button>
    @if($cita->cliente)
        <button type="button" class="spa-float-step" data-spa-jump="#sec-cita-clinico">
            <span class="num">4</span> Clínico
        </button>
    @endif
</nav>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.SpaUI && typeof window.SpaUI.initRadioPillToggle === 'function') {
            window.SpaUI.initRadioPillToggle('#modalReprogramar input[name="cabina_id"]');
        }
    });
</script>

@if($puedeAgendar && !in_array($cita->estado, ['cancelada', 'no_show', 'realizada'], true))
<div class="modal fade" id="modalReprogramar" tabindex="-1" aria-labelledby="modalReprogramarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:var(--spa-radius)">
            <form method="POST" action="{{ route('citas.reprogramar', $cita) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalReprogramarLabel" style="color:var(--spa-secondary)">
                        <i class="bi bi-calendar2-range text-spa-primary"></i> Reprogramar cita #{{ $cita->id }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-6">
                        <div class="spa-label-row">
                            <label class="form-label mb-0" for="rep_fecha_visible">Nueva fecha *</label>
                            <button type="button" class="spa-btn-ahora"
                                    data-spa-ahora-fecha="#rep_fecha_iso"
                                    data-spa-ahora-hora="#rep_hora_inicio"
                                    title="Completa fecha y hora con hoy y la hora actual (redondeado a 5 min)">
                                <i class="bi bi-calendar-check"></i> Usar fecha y hora actual
                            </button>
                        </div>
                        @php $fechaRep = old('fecha', $cita->fecha->format('Y-m-d')); @endphp
                        <div class="input-group spa-datepicker"
                             data-min-date="today"
                             @if(!empty($configAgenda['dias_laborales'])) data-dias-laborales="{{ implode(',', $configAgenda['dias_laborales']) }}" @endif>
                            <input type="text" id="rep_fecha_visible" class="form-control air-datepicker-input" required readonly placeholder="dd/mm/aaaa"
                                   value="{{ \Carbon\Carbon::parse($fechaRep)->format('d/m/Y') }}">
                            <input type="hidden" name="fecha" id="rep_fecha_iso" value="{{ $fechaRep }}">
                            <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                        </div>
                        <small class="text-spa-muted" style="font-size:.73rem">
                            Laborales: {{ implode(', ', array_map('ucfirst', $configAgenda['dias_laborales'] ?? [])) }}
                        </small>
                    </div>
                    <div class="col-md-6">
                        <div class="spa-label-row">
                            <label class="form-label mb-0" for="rep_hora_inicio">Nueva hora *</label>
                        </div>
                        @php $horaRep = old('hora_inicio', substr((string) $cita->hora_inicio, 0, 5)); @endphp
                        <div class="input-group clockpicker"
                             @if(empty($configAgenda['sin_horario']) && !empty($configAgenda['hora_apertura']) && !empty($configAgenda['hora_cierre']))
                                 data-hora-apertura="{{ $configAgenda['hora_apertura'] }}"
                                 data-hora-cierre="{{ $configAgenda['hora_cierre'] }}"
                             @endif>
                            <input type="text" name="hora_inicio" id="rep_hora_inicio" class="form-control clockpicker-input" required readonly
                                   pattern="([01]\d|2[0-3]):[0-5]\d" placeholder="HH:mm" value="{{ $horaRep }}">
                            <span class="input-group-text input-group-addon"><i class="bi bi-clock"></i></span>
                        </div>
                        <small class="text-spa-muted" style="font-size:.73rem">
                            @if(!empty($configAgenda['sin_horario']))
                                Sin límite de horario
                            @else
                                Horario: {{ $configAgenda['hora_apertura'] }}–{{ $configAgenda['hora_cierre'] }}
                            @endif
                        </small>
                        <div id="rep-aviso-horario" class="text-danger mt-1 d-none" style="font-size:.76rem;font-weight:600"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><i class="bi bi-building text-spa-primary"></i> Sucursal</label>
                        @if($cabinas->count() <= 6)
                            <div class="spa-pill-group">
                                @foreach($cabinas as $cab)
                                    @php $cc = $cab->color ?: '#7a3d5e'; @endphp
                                    <label class="spa-radio-pill" style="--pill-color: {{ $cc }}">
                                        <input type="radio" name="cabina_id" value="{{ $cab->id }}" {{ (string) old('cabina_id', $cita->cabina_id) === (string) $cab->id ? 'checked' : '' }}>
                                        <span><span class="spa-branch-dot" style="--branch-color: {{ $cc }}"></span>{{ $cab->nombre }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <select name="cabina_id" class="form-select">
                                <option value="">— Sin asignar —</option>
                                @foreach($cabinas as $cab)
                                    <option value="{{ $cab->id }}" {{ (string) old('cabina_id', $cita->cabina_id) === (string) $cab->id ? 'selected' : '' }}>{{ $cab->nombre }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="col-12">
                        <label class="form-label">Motivo (opcional)</label>
                        <input type="text" name="motivo" class="form-control" maxlength="255" placeholder="Ej. Solicitud del cliente, cambio de horario..." value="{{ old('motivo') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-spa-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-spa-primary"><i class="bi bi-check2-circle"></i> Guardar reprogramación</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@if($puedeAgendar && !in_array($cita->estado, ['cancelada', 'no_show', 'realizada'], true))
@push('scripts')
<script>
    (function () {
        const cfg = @json($configAgenda);
        const duracion = {{ (int) ($cita->servicios->sum('duracion_min') ?: 30) }};

        function toMin(hhmm) {
            if (!hhmm || !/^\d{2}:\d{2}$/.test(hhmm)) return null;
            const [h, m] = hhmm.split(':').map(Number);
            return h * 60 + m;
        }
        function toHHMM(min) {
            const mod = ((min % 1440) + 1440) % 1440;
            return `${String(Math.floor(mod / 60)).padStart(2, '0')}:${String(mod % 60).padStart(2, '0')}`;
        }
        function validarRep() {
            const input = document.getElementById('rep_hora_inicio');
            const aviso = document.getElementById('rep-aviso-horario');
            if (!input || !aviso) return;

            if (cfg.sin_horario || !cfg.hora_apertura || !cfg.hora_cierre) {
                aviso.classList.add('d-none');
                input.classList.remove('is-invalid');
                return;
            }
            const ini = toMin(input.value);
            const ap = toMin(cfg.hora_apertura);
            const ci = toMin(cfg.hora_cierre);
            if (ini === null || ap === null || ci === null) {
                aviso.classList.add('d-none');
                input.classList.remove('is-invalid');
                return;
            }
            const fin = ini + duracion;
            if (ini < ap || fin > ci) {
                aviso.textContent = `El horario de la cita (${toHHMM(ini)}–${toHHMM(fin)}) debe estar dentro del horario laboral (${cfg.hora_apertura}–${cfg.hora_cierre}).`;
                aviso.classList.remove('d-none');
                input.classList.add('is-invalid');
            } else {
                aviso.classList.add('d-none');
                aviso.textContent = '';
                input.classList.remove('is-invalid');
            }
        }
        document.addEventListener('DOMContentLoaded', () => {
            const input = document.getElementById('rep_hora_inicio');
            if (!input) return;
            input.addEventListener('change', validarRep);
            input.addEventListener('input', validarRep);
            if (window.jQuery) window.jQuery(input).on('change input', validarRep);
            validarRep();
        });
    })();
</script>
@endpush
@endif

@push('scripts')
<script>
function actualizarStockUsoInterno() {
    const selP = document.getElementById('cpProductoId');
    const selC = document.getElementById('cpCabinaId');
    const radioC = document.querySelector('.cp-cabina-radio:checked');
    const inp = document.getElementById('cpCantidad');
    const info = document.getElementById('cpStockInfo');
    const btn = document.getElementById('cpBtnAdd');
    if (!selP || !inp || !info || !btn) return;

    const opt = selP.options[selP.selectedIndex];
    if (!opt || !opt.value) {
        info.textContent = '';
        btn.disabled = false;
        inp.removeAttribute('max');
        return;
    }

    let stocks = {};
    try { stocks = JSON.parse(opt.dataset.stocks || '{}'); } catch (e) { stocks = {}; }
    const cabId = radioC ? String(radioC.value) : (selC ? String(selC.value) : '');
    const unidad = opt.dataset.unidad || 'u';
    const disp = (cabId && Object.prototype.hasOwnProperty.call(stocks, cabId))
        ? (parseInt(stocks[cabId], 10) || 0)
        : 0;

    if (cabId) {
        if (disp <= 0) {
            info.innerHTML = '<span class="text-danger fw-semibold"><i class="bi bi-exclamation-circle"></i> Sin stock disponible en esta sucursal.</span>';
            inp.max = 1;
            btn.disabled = true;
        } else {
            info.textContent = 'Disponible en esta sucursal: ' + disp + ' ' + unidad;
            inp.max = disp;
            if (parseInt(inp.value || '1', 10) > disp) inp.value = disp;
            btn.disabled = false;
        }
    } else {
        info.textContent = '';
        btn.disabled = false;
    }
}
document.addEventListener('DOMContentLoaded', actualizarStockUsoInterno);
</script>
@endpush
