@extends('layouts.app')

@section('titulo', 'Dashboard')

@push('styles')
<style>
    .dash-welcome-actions {
        position: relative;
        z-index: 2;
        display: flex;
        gap: .45rem;
        flex-wrap: wrap;
        align-items: center;
    }
    .dash-month-pill {
        background: rgba(255, 255, 255, .16);
        border: 1px solid rgba(255, 255, 255, .28);
        padding: .34rem .78rem;
        border-radius: 999px;
        color: #fff;
        font-size: .82rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-variant-numeric: tabular-nums;
    }

    .dash-quick-card {
        padding: .85rem 1rem;
        margin-bottom: 1rem;
    }
    .dash-quick-card .spa-card-header {
        margin-bottom: .65rem;
        padding-bottom: .45rem;
    }
    .dash-quick-card .spa-card-header h3 { font-size: .96rem; }

    .chart-card {
        background: var(--spa-surface);
        border: 1px solid var(--spa-border);
        border-radius: var(--spa-radius);
        box-shadow: var(--spa-shadow);
        padding: 1.05rem 1.15rem;
        height: 100%;
    }
    .chart-card .chart-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        flex-wrap: wrap;
        margin-bottom: .75rem;
    }
    .chart-card .chart-title {
        font-weight: 700;
        color: var(--spa-secondary);
        margin: 0;
        font-size: .98rem;
        display: flex;
        align-items: center;
        gap: .45rem;
    }
    .chart-card .chart-subtitle {
        font-size: .77rem;
        color: var(--spa-muted);
        margin: 2px 0 0;
    }
    .chart-container {
        position: relative;
        height: 255px;
    }
    .chart-container.tall { height: 280px; }
    .chart-container.donut-compact { height: 175px; }
    .dash-pct-list {
        display: flex;
        flex-direction: column;
        gap: .42rem;
        margin-top: .75rem;
        padding-top: .65rem;
        border-top: 1px solid var(--spa-border-soft);
    }
    .dash-pct-row {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }
    .dash-pct-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        font-size: .78rem;
        line-height: 1.25;
    }
    .dash-pct-lbl {
        display: inline-flex;
        align-items: center;
        gap: .42rem;
        min-width: 0;
        color: var(--spa-secondary);
        font-weight: 600;
    }
    .dash-pct-dot {
        width: 9px;
        height: 9px;
        border-radius: 999px;
        flex-shrink: 0;
    }
    .dash-pct-vals {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        flex-shrink: 0;
        font-variant-numeric: tabular-nums;
    }
    .dash-pct-amt {
        color: var(--spa-muted);
        font-size: .74rem;
        font-weight: 500;
    }
    .dash-pct-badge {
        min-width: 48px;
        text-align: right;
        font-weight: 700;
        color: var(--spa-secondary-dark);
        font-size: .76rem;
    }
    .dash-pct-track {
        height: 5px;
        border-radius: 999px;
        background: var(--spa-border-soft);
        overflow: hidden;
    }
    .dash-pct-fill {
        height: 100%;
        border-radius: 999px;
        transition: width .3s ease;
    }
    .dash-pct-note {
        font-size: .71rem;
        color: var(--spa-muted);
        margin-top: .2rem;
        display: flex;
        align-items: center;
        gap: .3rem;
    }
    .dash-empty {
        text-align: center;
        padding: 2.2rem 1rem;
        color: var(--spa-muted);
        font-size: .86rem;
    }
    .dash-empty i { font-size: 2.2rem; opacity: .38; display: block; margin-bottom: .45rem; }

    .ranking-row {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: .62rem .35rem;
        border-bottom: 1px solid var(--spa-border-soft);
    }
    .ranking-row:last-child { border-bottom: none; }
    .ranking-row .pos {
        width: 28px;
        height: 28px;
        border-radius: 8px;
        background: var(--spa-secondary);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: .84rem;
        flex-shrink: 0;
        font-variant-numeric: tabular-nums;
    }
    .ranking-row .pos.gold   { background: linear-gradient(135deg, #d4a857, #a87f48); box-shadow: 0 3px 10px rgba(168, 127, 72, .38); }
    .ranking-row .pos.silver { background: linear-gradient(135deg, #c0c0c0, #909090); box-shadow: 0 3px 10px rgba(144, 144, 144, .36); }
    .ranking-row .pos.bronze { background: linear-gradient(135deg, #cd7f32, #8b5a23); box-shadow: 0 3px 10px rgba(139, 90, 35, .36); }
    .ranking-row .info { flex: 1; min-width: 0; }
    .ranking-row .info .name { font-weight: 600; color: var(--spa-secondary); line-height: 1.25; }
    .ranking-row .info .meta { font-size: .78rem; color: var(--spa-muted); font-variant-numeric: tabular-nums; }
    .ranking-row .value { font-weight: 800; color: var(--spa-primary-dark); font-variant-numeric: tabular-nums; }

    .dash-team-stats {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .6rem;
        margin-top: .9rem;
        padding-top: .85rem;
        border-top: 1px solid var(--spa-border-soft);
    }
    .dash-team-link {
        display: flex;
        flex-direction: column;
        gap: 2px;
        padding: .58rem .72rem;
        border-radius: 10px;
        border: 1px solid var(--spa-border-soft);
        background: var(--spa-surface-tint);
        text-decoration: none;
        transition: all .14s ease;
    }
    .dash-team-link:hover {
        border-color: var(--spa-primary);
        background: #fff;
        transform: translateY(-1px);
    }
    .dash-team-link.is-alert {
        border-color: rgba(214, 54, 56, .35);
        background: rgba(214, 54, 56, .05);
    }
    .dash-team-link .lbl {
        font-size: .7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .4px;
        color: var(--spa-muted);
    }
    .dash-team-link .num {
        font-size: 1.32rem;
        font-weight: 800;
        line-height: 1.15;
        color: var(--spa-secondary);
        font-variant-numeric: tabular-nums;
    }
    .dash-team-link.is-alert .num { color: var(--spa-danger); }

    /* Próximas citas clicables */
    .cita-row {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: .68rem .78rem;
        border: 1px solid var(--spa-border-soft);
        border-radius: 11px;
        margin-bottom: .5rem;
        background: #fff;
        text-decoration: none;
        color: inherit;
        transition: all .15s ease;
    }
    .cita-row:last-child { margin-bottom: 0; }
    .cita-row:hover {
        border-color: var(--spa-primary);
        transform: translateX(2px);
        box-shadow: 0 4px 12px rgba(46, 28, 51, .08);
        color: inherit;
    }
    .cita-row:active { transform: scale(.99); }
    .cita-row .hora-block {
        background: linear-gradient(135deg, var(--spa-secondary), var(--spa-secondary-dark));
        color: #fff;
        border-radius: 9px;
        padding: .36rem .55rem;
        text-align: center;
        flex-shrink: 0;
        min-width: 62px;
    }
    .cita-row.is-today .hora-block {
        background: linear-gradient(135deg, var(--spa-primary), var(--spa-primary-dark));
        box-shadow: 0 2px 8px rgba(122, 61, 94, .28);
    }
    .cita-row .hora-block .h {
        font-weight: 800;
        font-size: .96rem;
        line-height: 1.05;
        font-variant-numeric: tabular-nums;
    }
    .cita-row .hora-block .d {
        font-size: .64rem;
        font-weight: 700;
        opacity: .9;
        margin-top: 2px;
        letter-spacing: .3px;
    }
    .cita-row .info { flex: 1; min-width: 0; }
    .cita-row .info .cliente {
        font-weight: 700;
        color: var(--spa-secondary-dark);
        font-size: .9rem;
        line-height: 1.25;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .3rem;
    }
    .cita-row .info .meta {
        font-size: .78rem;
        color: var(--spa-muted);
        margin-top: 2px;
        line-height: 1.3;
        white-space: normal;
        overflow-wrap: break-word;
    }
    .cita-row .info .suc-line {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .35rem;
        margin-top: .25rem;
    }
    .cita-row .row-chevron {
        color: var(--spa-muted);
        opacity: .55;
        font-size: .95rem;
        flex-shrink: 0;
        transition: transform .15s ease, opacity .15s ease;
    }
    .cita-row:hover .row-chevron {
        transform: translateX(2px);
        opacity: 1;
        color: var(--spa-primary-dark);
    }

    @media (max-width: 576px) {
        .chart-card { padding: .85rem .8rem; }
        .chart-container, .chart-container.tall { height: 230px; }
        .dash-welcome-actions { width: 100%; }
        .dash-welcome-actions .btn { flex: 1 1 auto; }
        .cita-row { padding: .62rem .66rem; gap: .62rem; }
        .cita-row .hora-block { min-width: 56px; padding: .34rem .45rem; }
    }
</style>
@endpush

@section('contenido')
@php $sinCerrar = \App\Models\Cita::whereDate('fecha', '<', today())->whereIn('estado', ['pendiente', 'confirmada'])->when(auth()->user()->rol === 'profesional', fn ($q) => $q->where('profesional_id', auth()->id()))->count(); @endphp
@if($sinCerrar)<div class="alert alert-warning">Hay {{ $sinCerrar }} cita(s) pasadas sin cerrar. <a href="{{ route('citas.lista') }}">Revisar</a></div>@endif
    @php
        $simbolo = $configEmpresa?->simbolo_moneda ?? 'Bs';
        $hora    = (int) now()->format('H');
        $saludo  = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
        $tintHex = function (?string $hex, float $mix = 0.22): string {
            $h = ltrim((string) ($hex ?: '#7a3d5e'), '#');
            if (strlen($h) !== 6) return '#f3e8ef';
            $r = (int) round(hexdec(substr($h, 0, 2)) * $mix + 255 * (1 - $mix));
            $g = (int) round(hexdec(substr($h, 2, 2)) * $mix + 255 * (1 - $mix));
            $b = (int) round(hexdec(substr($h, 4, 2)) * $mix + 255 * (1 - $mix));
            return sprintf('#%02x%02x%02x', $r, $g, $b);
        };
    @endphp

    {{-- Bienvenida --}}
    <div class="spa-welcome">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h2 style="margin:0;font-weight:700">
                    {{ $saludo }}, {{ explode(' ', auth()->user()->name)[0] }}
                </h2>
                <p style="margin:.15rem 0 0;opacity:.92">
                    {{ ucfirst(\Carbon\Carbon::parse($hoy)->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY')) }}
                </p>
            </div>
            <div class="dash-welcome-actions">
                @if($permisos['verFinanzasAdmin'])
                    <div class="dash-month-pill">
                        <i class="bi bi-cash-stack"></i> Mes: <strong>{{ $simbolo }} {{ number_format($stats['ventas_mes'], 2) }}</strong>
                    </div>
                @endif
                @if($permisos['puedeAgendar'])
                    <a href="{{ route('citas.create') }}" class="btn btn-sm" style="background:#fff;color:var(--spa-secondary);font-weight:700">
                        <i class="bi bi-calendar-plus"></i> Nueva cita
                    </a>
                @endif
                @if($permisos['verVentasDia'])
                    <a href="{{ route('ventas.tpv') }}" class="btn btn-sm" style="background:{{ $permisos['puedeAgendar'] ? 'rgba(255,255,255,.18);color:#fff;border:1px solid rgba(255,255,255,.35)' : '#fff;color:var(--spa-secondary)' }};font-weight:700">
                        <i class="bi bi-cash-stack"></i> Ir al TPV
                    </a>
                @elseif(!$permisos['puedeAgendar'])
                    <a href="{{ route('citas.index') }}" class="btn btn-sm" style="background:#fff;color:var(--spa-secondary);font-weight:700">
                        <i class="bi bi-calendar-week"></i> Ver agenda
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- KPIs --}}
    @php $kpiColClass = 'col-12 col-sm-6 col-xl-3'; @endphp
    <div id="dash-kpis" class="row g-2 g-md-3 mb-3">
        <div class="{{ $kpiColClass }}">
            <div class="spa-stat h-100">
                <div class="icon"><i class="bi bi-calendar-event"></i></div>
                <div class="label">{{ $permisos['esProfesional'] ? 'Mis citas de hoy' : 'Citas de hoy' }}</div>
                <div class="value tabular-nums">{{ $stats['citas_hoy'] }}</div>
                <div class="meta"><i class="bi bi-clock"></i> Programadas</div>
                @include('dashboard.partials.sucursales_kpi', ['items' => $desgloseSucursales['citas_hoy'] ?? []])
            </div>
        </div>
        @if($permisos['verVentasDia'])
            <div class="{{ $kpiColClass }}">
                <div class="spa-stat success h-100">
                    <div class="icon"><i class="bi bi-cash-coin"></i></div>
                    <div class="label">Ventas de hoy</div>
                    <div class="value tabular-nums">{{ $simbolo }} {{ number_format($stats['ventas_hoy'], 2) }}</div>
                    <div class="meta"><i class="bi bi-arrow-up-right"></i> Total facturado</div>
                    @include('dashboard.partials.sucursales_kpi', [
                        'items' => $desgloseSucursales['ventas_hoy'] ?? [],
                        'mostrarMonto' => true,
                        'simbolo' => $simbolo,
                    ])
                </div>
            </div>
        @else
            <div class="{{ $kpiColClass }}">
                <div class="spa-stat success h-100">
                    <div class="icon"><i class="bi bi-check2-circle"></i></div>
                    <div class="label">Mis citas (asistido)</div>
                    <div class="value tabular-nums">{{ $stats['mis_citas_mes'] }}</div>
                    <div class="meta"><i class="bi bi-calendar"></i> Este mes</div>
                </div>
            </div>
        @endif
        <div class="{{ $kpiColClass }}">
            <div class="spa-stat info h-100">
                <div class="icon"><i class="bi bi-person-plus"></i></div>
                <div class="label">Clientes nuevos</div>
                <div class="value tabular-nums">{{ $stats['clientes_nuevos'] }}</div>
                <div class="meta"><i class="bi bi-calendar"></i> Esta semana</div>
                @include('dashboard.partials.sucursales_kpi', ['items' => $desgloseSucursales['clientes_nuevos'] ?? []])
            </div>
        </div>
        <div class="{{ $kpiColClass }}">
            <a href="{{ route('productos.index', ['stock_bajo' => 1]) }}" class="spa-stat {{ $stats['productos_bajo'] > 0 ? 'danger' : 'success' }} d-block text-decoration-none h-100">
                <div class="icon"><i class="bi bi-exclamation-triangle"></i></div>
                <div class="label">Stock bajo</div>
                <div class="value tabular-nums">{{ $stats['productos_bajo'] }}</div>
                <div class="meta"><i class="bi bi-box-seam"></i> {{ $stats['productos_bajo'] > 0 ? 'Por reponer · Ver lista' : 'Stock al día' }}</div>
            </a>
        </div>
    </div>

    {{-- Accesos rápidos (arriba para acción inmediata en móvil y escritorio) --}}
    <div class="spa-card dash-quick-card">
        <div class="spa-card-header">
            <h3><i class="bi bi-lightning-charge-fill text-spa-primary"></i> Accesos rápidos</h3>
            <span class="text-spa-muted" style="font-size:.8rem">Acciones más frecuentes</span>
        </div>
        <div class="row g-2 g-md-3">
            @foreach($accesosRapidos as $accion)
                <div class="col-6 col-md-3">
                    <a href="{{ $accion['ruta'] }}" class="spa-quick-action {{ $accion['color'] }}">
                        <div class="ic"><i class="bi bi-{{ $accion['icono'] }}"></i></div>
                        <div>{{ $accion['titulo'] }}</div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Gráficos principales --}}
    <div id="dash-graficos" class="row g-3 mb-3">
        @if($permisos['verFinanzasAdmin'])
            <div class="col-12 col-xl-8">
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <h3 class="chart-title"><i class="bi bi-graph-up-arrow text-spa-primary"></i> Evolución de ventas</h3>
                            <p class="chart-subtitle">Total facturado en los últimos 14 días</p>
                        </div>
                        <span class="spa-badge dark"><i class="bi bi-calendar-range"></i> 14 días</span>
                    </div>
                    <div class="chart-container tall">
                        <canvas id="chartVentas"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-12 col-xl-4">
        @elseif($permisos['verVentasDia'])
            <div class="col-12 col-xl-6">
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <h3 class="chart-title"><i class="bi bi-credit-card-fill text-spa-primary"></i> Métodos de pago (hoy)</h3>
                            <p class="chart-subtitle">Desglose de caja del día actual</p>
                        </div>
                        <span class="spa-badge dark tabular-nums">{{ $simbolo }} {{ number_format($totalMetodosPago, 2) }}</span>
                    </div>
                    @if($totalMetodosPago > 0)
                        <div class="chart-container donut-compact">
                            <canvas id="chartMetodosPago"></canvas>
                        </div>
                    @else
                        <div class="dash-empty" style="padding:1.25rem .75rem">
                            <i class="bi bi-credit-card"></i>
                            Sin ventas registradas hoy.
                        </div>
                    @endif
                    <div class="dash-pct-list">
                        @foreach($ventasPorMetodo as $m)
                            <div class="dash-pct-row">
                                <div class="dash-pct-top">
                                    <span class="dash-pct-lbl">
                                        <span class="dash-pct-dot" style="background:{{ $m->color }}"></span>
                                        <span>{{ $m->label }}</span>
                                    </span>
                                    <span class="dash-pct-vals">
                                        <span class="dash-pct-amt">{{ $simbolo }} {{ number_format($m->total, 2) }}</span>
                                        <span class="dash-pct-badge">{{ number_format($m->porcentaje, 1) }}%</span>
                                    </span>
                                </div>
                                <div class="dash-pct-track">
                                    <div class="dash-pct-fill" style="width:{{ $m->porcentaje }}%;background:{{ $m->color }}"></div>
                                </div>
                            </div>
                        @endforeach
                        <div class="dash-pct-note">
                            <i class="bi bi-info-circle"></i>
                            <span>
                                Activos: <strong>{{ implode(', ', $metodosActivosLabels) }}</strong>@if($permiteMixto) y <strong>Mixto</strong>
                                    @if($ventasMixtasCount > 0)
                                        ({{ $ventasMixtasCount }} {{ $ventasMixtasCount === 1 ? 'venta mixta desglosada' : 'ventas mixtas desglosadas' }})
                                    @else
                                        (sin ventas mixtas hoy)
                                    @endif
                                @endif.
                                <a href="{{ route('configuracion.edit') }}#tab-moneda" style="color:var(--spa-primary-dark);font-weight:600;text-decoration:none;margin-left:.25rem">Configurar</a>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-xl-6">
        @else
            <div class="col-12">
        @endif
                <div class="chart-card">
                    @php $totalDonut = collect($donutData)->sum('value'); @endphp
                    <div class="chart-header">
                        <div>
                            <h3 class="chart-title"><i class="bi bi-pie-chart-fill text-spa-primary"></i> {{ $permisos['esProfesional'] ? 'Estado de mis citas' : 'Estado de citas' }}</h3>
                            <p class="chart-subtitle">Distribución últimos 45 días</p>
                        </div>
                        <span class="spa-badge dark tabular-nums">{{ $totalDonut }} {{ $totalDonut === 1 ? 'cita' : 'citas' }}</span>
                    </div>
                    @if($totalDonut <= 0)
                        <div class="dash-empty">
                            <i class="bi bi-pie-chart"></i>
                            Sin citas en los últimos 45 días.
                        </div>
                    @else
                        <div class="chart-container donut-compact">
                            <canvas id="chartEstadoCitas"></canvas>
                        </div>
                        <div class="dash-pct-list">
                            @foreach($donutData as $d)
                                <div class="dash-pct-row">
                                    <div class="dash-pct-top">
                                        <span class="dash-pct-lbl">
                                            <span class="dash-pct-dot" style="background:{{ $d['color'] }}"></span>
                                            <span>{{ $d['label'] }}</span>
                                        </span>
                                        <span class="dash-pct-vals">
                                            <span class="dash-pct-amt">{{ $d['value'] }} {{ $d['value'] === 1 ? 'cita' : 'citas' }}</span>
                                            <span class="dash-pct-badge">{{ number_format($d['porcentaje'], 1) }}%</span>
                                        </span>
                                    </div>
                                    <div class="dash-pct-track">
                                        <div class="dash-pct-fill" style="width:{{ $d['porcentaje'] }}%;background:{{ $d['color'] }}"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
    </div>

    {{-- Segunda fila gráficos --}}
    <div class="row g-3 mb-3">
        <div class="col-12 {{ $permisos['verFinanzasAdmin'] ? 'col-xl-7' : '' }}">
            <div class="chart-card">
                <div class="chart-header">
                    <div>
                        <h3 class="chart-title"><i class="bi bi-bar-chart-fill text-spa-primary"></i> {{ $permisos['esProfesional'] ? 'Mis tratamientos frecuentes' : 'Top servicios' }}</h3>
                        <p class="chart-subtitle">Tratamientos más realizados (últimos 30 días)</p>
                    </div>
                </div>
                @if($topServicios->isEmpty())
                    <div class="dash-empty">
                        <i class="bi bi-bar-chart"></i>
                        Aún no hay datos suficientes.
                    </div>
                @else
                    <div class="chart-container tall">
                        <canvas id="chartTopServicios"></canvas>
                    </div>
                @endif
            </div>
        </div>

        @if($permisos['verFinanzasAdmin'])
            <div class="col-12 col-xl-5">
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <h3 class="chart-title"><i class="bi bi-credit-card-fill text-spa-primary"></i> Métodos de pago</h3>
                            <p class="chart-subtitle">Ventas del mes actual</p>
                        </div>
                        <span class="spa-badge dark tabular-nums">{{ $simbolo }} {{ number_format($totalMetodosPago, 2) }}</span>
                    </div>
                    @if($totalMetodosPago > 0)
                        <div class="chart-container donut-compact">
                            <canvas id="chartMetodosPago"></canvas>
                        </div>
                    @else
                        <div class="dash-empty" style="padding:1.25rem .75rem">
                            <i class="bi bi-credit-card"></i>
                            Sin ventas registradas este mes.
                        </div>
                    @endif
                    <div class="dash-pct-list">
                        @foreach($ventasPorMetodo as $m)
                            <div class="dash-pct-row">
                                <div class="dash-pct-top">
                                    <span class="dash-pct-lbl">
                                        <span class="dash-pct-dot" style="background:{{ $m->color }}"></span>
                                        <span>{{ $m->label }}</span>
                                    </span>
                                    <span class="dash-pct-vals">
                                        <span class="dash-pct-amt">{{ $simbolo }} {{ number_format($m->total, 2) }}</span>
                                        <span class="dash-pct-badge">{{ number_format($m->porcentaje, 1) }}%</span>
                                    </span>
                                </div>
                                <div class="dash-pct-track">
                                    <div class="dash-pct-fill" style="width:{{ $m->porcentaje }}%;background:{{ $m->color }}"></div>
                                </div>
                            </div>
                        @endforeach
                        <div class="dash-pct-note">
                            <i class="bi bi-info-circle"></i>
                            <span>
                                Activos: <strong>{{ implode(', ', $metodosActivosLabels) }}</strong>@if($permiteMixto) y <strong>Mixto</strong>
                                    @if($ventasMixtasCount > 0)
                                        ({{ $ventasMixtasCount }} {{ $ventasMixtasCount === 1 ? 'venta mixta desglosada' : 'ventas mixtas desglosadas' }})
                                    @else
                                        (sin ventas mixtas este mes)
                                    @endif
                                @endif.
                                <a href="{{ route('configuracion.edit') }}#tab-moneda" style="color:var(--spa-primary-dark);font-weight:600;text-decoration:none;margin-left:.25rem">Configurar</a>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Próximas citas + Top profesionales + equipo --}}
    <div id="dash-citas" class="row g-3">
        <div class="col-12 {{ $permisos['verFinanzasAdmin'] ? 'col-xl-7' : '' }}">
            <div class="chart-card">
                <div class="chart-header">
                    <div>
                        <h3 class="chart-title"><i class="bi bi-calendar-week-fill text-spa-primary"></i> Próximas citas</h3>
                        <p class="chart-subtitle">{{ $proximasCitas->count() }} pendientes y confirmadas</p>
                    </div>
                    <a href="{{ route('citas.index') }}" class="btn btn-sm btn-spa-secondary">Ver agenda <i class="bi bi-arrow-right"></i></a>
                </div>

                @if($proximasCitas->isEmpty())
                    <div class="dash-empty">
                        <i class="bi bi-calendar-x"></i>
                        No hay citas próximas.
                    </div>
                @else
                    @foreach($proximasCitas as $cita)
                        <a href="{{ route('citas.show', $cita) }}" class="cita-row {{ $cita->fecha->isToday() ? 'is-today' : '' }}">
                            <div class="hora-block">
                                <div class="h">{{ \Carbon\Carbon::parse($cita->hora_inicio)->format('H:i') }}</div>
                                <div class="d">
                                    @if($cita->fecha->isToday())     HOY
                                    @elseif($cita->fecha->isTomorrow()) MAÑ
                                    @else                              {{ $cita->fecha->format('d/m') }}
                                    @endif
                                </div>
                            </div>
                            <div class="info">
                                <div class="cliente">
                                    <span>{{ $cita->cliente->nombre_completo ?? 'Cliente' }}</span>
                                    <span class="spa-badge {{ $cita->estado_badge }}" style="font-size:.66rem;padding:1px 7px">
                                        {{ $cita->estado_label }}
                                    </span>
                                </div>
                                <div class="meta">
                                    <i class="bi bi-flower2"></i>
                                    {{ $cita->servicios->pluck('descripcion')->join(', ') ?: 'Servicio' }}
                                    @if($cita->profesional)
                                        · <i class="bi bi-person"></i> {{ explode(' ', $cita->profesional->name)[0] }}
                                    @endif
                                </div>
                                @if($cita->cabina)
                                    @php $sc = $cita->cabina->color ?: '#7a3d5e'; @endphp
                                    <div class="suc-line">
                                        <span class="badge-sucursal" style="--suc-color: {{ $sc }}; --suc-bg: {{ $tintHex($sc, 0.22) }}">
                                            <i class="bi bi-building-fill" style="color:{{ $sc }}"></i>
                                            {{ $cita->cabina->nombre }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                            <i class="bi bi-chevron-right row-chevron" aria-hidden="true"></i>
                        </a>
                    @endforeach
                @endif
            </div>
        </div>

        @if($permisos['verFinanzasAdmin'])
            <div class="col-12 col-xl-5">
                <div class="chart-card">
                    <div class="chart-header">
                        <div>
                            <h3 class="chart-title"><i class="bi bi-trophy-fill text-spa-primary"></i> Top profesionales</h3>
                            <p class="chart-subtitle">Citas con asistencia (últimos 30 días)</p>
                        </div>
                    </div>

                    @if($topProfesionales->isEmpty())
                        <div class="dash-empty">
                            <i class="bi bi-people"></i>
                            Aún no hay datos suficientes.
                        </div>
                    @else
                        @foreach($topProfesionales as $idx => $prof)
                            <div class="ranking-row">
                                <div class="pos {{ $idx === 0 ? 'gold' : ($idx === 1 ? 'silver' : ($idx === 2 ? 'bronze' : '')) }}">
                                    {{ $idx + 1 }}
                                </div>
                                <div class="info">
                                    <div class="name">{{ $prof->profesional?->name ?? 'Profesional' }}</div>
                                    <div class="meta">
                                        {{ $prof->total_citas }} {{ $prof->total_citas === 1 ? 'cita' : 'citas' }}
                                        · {{ $simbolo }} {{ number_format((float) $prof->ingresos, 2) }}
                                    </div>
                                </div>
                                <div class="value">{{ $prof->total_citas }}</div>
                            </div>
                        @endforeach
                    @endif

                    {{-- Resumen del equipo y alertas con enlaces directos --}}
                    <div class="dash-team-stats">
                        <a href="{{ route('empleados.index') }}" class="dash-team-link">
                            <span class="lbl"><i class="bi bi-people"></i> Profesionales</span>
                            <span class="num">{{ $stats['profesionales'] }}</span>
                        </a>
                        <a href="{{ route('productos.index', ['stock_bajo' => 1]) }}" class="dash-team-link {{ $stats['productos_bajo'] > 0 ? 'is-alert' : '' }}">
                            <span class="lbl"><i class="bi bi-exclamation-triangle"></i> Stock bajo</span>
                            <span class="num">{{ $stats['productos_bajo'] }}</span>
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <nav class="spa-float-nav d-lg-none" id="dash-float-nav" data-spa-float-nav aria-label="Navegación rápida del dashboard">
        <button type="button" class="spa-float-step is-active" data-spa-jump="#dash-kpis"><span class="num">1</span> Resumen</button>
        <button type="button" class="spa-float-step" data-spa-jump="#dash-graficos"><span class="num">2</span> Gráficos</button>
        <button type="button" class="spa-float-step" data-spa-jump="#dash-citas"><span class="num">3</span> Citas</button>
    </nav>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
    'use strict';

    const COL_PRIMARY = '#a35880';
    const COL_PRIMARY_DARK = '#7a3d5e';
    const COL_MUTED = '#5d4858';
    const COL_BORDER = '#c4a8b6';

    Chart.defaults.font.family = "'Poppins', 'Segoe UI', sans-serif";
    Chart.defaults.color = COL_MUTED;
    Chart.defaults.borderColor = COL_BORDER;

    const tooltipCommon = {
        backgroundColor: 'rgba(46, 28, 51, .95)',
        titleColor: '#fff',
        bodyColor: '#fff',
        padding: 12,
        cornerRadius: 8,
        boxPadding: 6,
        titleFont: { weight: '600', size: 13 },
        bodyFont: { size: 12 },
        displayColors: true,
        usePointStyle: true,
        borderColor: COL_PRIMARY,
        borderWidth: 1,
    };

    /* ============== 1. LÍNEA: Ventas últimos 14 días ============== */
    @if($permisos['verFinanzasAdmin'])
    const ventasData = @json($ventasPorDia);
    const ctxV = document.getElementById('chartVentas')?.getContext('2d');
    if (ctxV) {
        const grad = ctxV.createLinearGradient(0, 0, 0, 280);
        grad.addColorStop(0, 'rgba(163, 88, 128, 0.45)');
        grad.addColorStop(1, 'rgba(163, 88, 128, 0.02)');

        new Chart(ctxV, {
            type: 'line',
            data: {
                labels: ventasData.map(d => d.label),
                datasets: [{
                    label: 'Ventas',
                    data: ventasData.map(d => d.total),
                    borderColor: COL_PRIMARY,
                    backgroundColor: grad,
                    borderWidth: 3,
                    fill: true,
                    tension: 0.36,
                    pointRadius: 4,
                    pointHoverRadius: 7,
                    pointBackgroundColor: '#fff',
                    pointBorderColor: COL_PRIMARY_DARK,
                    pointBorderWidth: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...tooltipCommon,
                        callbacks: {
                            label: ctx => '  {{ $simbolo }} ' + new Intl.NumberFormat('es-GT', { minimumFractionDigits: 2 }).format(ctx.parsed.y),
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(196, 168, 182, 0.4)', drawBorder: false },
                        ticks: {
                            font: { size: 11 },
                            callback: v => '{{ $simbolo }} ' + v.toLocaleString('es-GT'),
                        }
                    }
                }
            }
        });
    }
    @endif

    /* ============== 2. DONUT: Estado de citas ============== */
    const donutData = @json($donutData);
    const ctxD = document.getElementById('chartEstadoCitas')?.getContext('2d');
    if (ctxD) {
        const datosFiltrados = donutData.filter(d => d.value > 0);
        const totalEstados = datosFiltrados.reduce((s, d) => s + Number(d.value || 0), 0);
        if (datosFiltrados.length > 0) {
            new Chart(ctxD, {
                type: 'doughnut',
                data: {
                    labels: datosFiltrados.map(d => d.label),
                    datasets: [{
                        data: datosFiltrados.map(d => d.value),
                        backgroundColor: datosFiltrados.map(d => d.color),
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: 10,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            ...tooltipCommon,
                            callbacks: {
                                label: ctx => {
                                    const pct = totalEstados > 0 ? ((ctx.parsed / totalEstados) * 100).toFixed(1) : '0.0';
                                    return '  ' + ctx.label + ': ' + ctx.parsed + ' citas (' + pct + '%)';
                                },
                            }
                        }
                    }
                }
            });
        }
    }

    /* ============== 3. BARRAS HORIZONTALES: Top servicios ============== */
    const topServicios = @json($topServicios);
    const ctxS = document.getElementById('chartTopServicios')?.getContext('2d');
    if (ctxS && topServicios.length > 0) {
        const colores = ['#a35880', '#7a3d5e', '#a87f48', '#4d8b58', '#487da0', '#c47736'];

        new Chart(ctxS, {
            type: 'bar',
            data: {
                labels: topServicios.map(s => s.descripcion.length > 28 ? s.descripcion.substring(0, 28) + '…' : s.descripcion),
                datasets: [{
                    label: 'Citas',
                    data: topServicios.map(s => s.total),
                    backgroundColor: topServicios.map((_, i) => colores[i % colores.length]),
                    borderRadius: 8,
                    borderSkipped: false,
                    barThickness: 22,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...tooltipCommon,
                        callbacks: {
                            label: ctx => @if($permisos['esProfesional']) '  ' + ctx.parsed.x + ' citas' @else '  ' + ctx.parsed.x + ' citas · {{ $simbolo }} ' +
                                          new Intl.NumberFormat('es-GT', { minimumFractionDigits: 2 }).format(topServicios[ctx.dataIndex].ingresos || 0) @endif,
                        }
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: { color: 'rgba(196, 168, 182, 0.4)' },
                        ticks: { font: { size: 11 }, precision: 0 }
                    },
                    y: {
                        grid: { display: false },
                        ticks: { font: { size: 11, weight: '500' } }
                    }
                }
            }
        });
    }

    /* ============== 4. PIE: Métodos de pago ============== */
    @if($permisos['verVentasDia'])
    const metodos = @json($ventasPorMetodo);
    const metodosConValor = metodos.filter(m => parseFloat(m.total) > 0);
    const totalMetodosVal = metodosConValor.reduce((s, m) => s + parseFloat(m.total || 0), 0);
    const ctxM = document.getElementById('chartMetodosPago')?.getContext('2d');
    if (ctxM && metodosConValor.length > 0) {
        new Chart(ctxM, {
            type: 'doughnut',
            data: {
                labels: metodosConValor.map(m => m.label),
                datasets: [{
                    data: metodosConValor.map(m => parseFloat(m.total)),
                    backgroundColor: metodosConValor.map(m => m.color || '#888'),
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: 10,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...tooltipCommon,
                        callbacks: {
                            label: ctx => {
                                const pct = totalMetodosVal > 0 ? ((ctx.parsed / totalMetodosVal) * 100).toFixed(1) : '0.0';
                                return '  ' + ctx.label + ': {{ $simbolo }} ' +
                                    new Intl.NumberFormat('es-GT', { minimumFractionDigits: 2 }).format(ctx.parsed) +
                                    ' (' + pct + '%)';
                            },
                        }
                    }
                }
            }
        });
    }
    @endif
})();
</script>
@endpush
