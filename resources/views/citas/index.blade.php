@extends('layouts.app')
@section('titulo', 'Agenda · Calendario semanal')

@push('styles')
<style>
    .cal-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: .45rem;
    }
    @media (max-width: 992px)  { .cal-grid { grid-template-columns: 1fr; gap: .65rem; } }

    /* Barra rápida de navegación por días (solo móvil / tablet) */
    .cal-day-nav {
        display: none;
    }
    @media (max-width: 992px) {
        .cal-day-nav {
            display: flex;
            align-items: center;
            gap: .4rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            position: sticky;
            top: 64px;
            z-index: 1015;
            background: rgba(255, 255, 255, .96);
            backdrop-filter: blur(8px);
            border: 1px solid var(--spa-border-soft);
            border-radius: 12px;
            padding: .45rem .5rem;
            margin-bottom: .85rem;
            box-shadow: 0 4px 14px rgba(46, 28, 51, .12);
        }
        .cal-day-nav::-webkit-scrollbar { display: none; }
        .cal-nav-pill {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 56px;
            padding: .35rem .5rem;
            border-radius: 10px;
            border: 1.5px solid var(--spa-border-soft);
            background: #fff;
            color: var(--spa-secondary);
            text-decoration: none;
            font-size: .7rem;
            line-height: 1.15;
            flex-shrink: 0;
            transition: all .15s ease;
        }
        .cal-nav-pill .p-dia { text-transform: uppercase; font-weight: 600; opacity: .8; font-size: .64rem; }
        .cal-nav-pill .p-num { font-size: 1rem; font-weight: 800; font-variant-numeric: tabular-nums; }
        .cal-nav-pill .p-cnt {
            font-size: .58rem;
            font-weight: 700;
            margin-top: 1px;
            padding: 0 5px;
            border-radius: 999px;
            background: var(--spa-surface-soft);
            color: var(--spa-secondary);
        }
        .cal-nav-pill.pasado {
            background: #ece9ef;
            border-color: #cfc9d4;
            color: #77707e;
        }
        .cal-nav-pill.pasado .p-cnt { background: #dcd8e1; color: #5f5966; }
        .cal-nav-pill.hoy {
            background: linear-gradient(135deg, var(--spa-primary-dark), var(--spa-secondary));
            border-color: var(--spa-primary-dark);
            color: #fff;
            box-shadow: 0 3px 10px rgba(122, 61, 94, .32);
        }
        .cal-nav-pill.hoy .p-dia { opacity: 1; }
        .cal-nav-pill.hoy .p-cnt { background: rgba(255, 255, 255, .24); color: #fff; }
        .cal-nav-pill.is-target { outline: 2px solid var(--spa-accent); outline-offset: 1px; }
    }

    .cal-day {
        background: #faf7fa;
        border: 1px solid var(--spa-border-soft);
        border-radius: 12px;
        padding: .7rem .55rem;
        min-height: 220px;
        display: flex;
        flex-direction: column;
        transition: box-shadow .18s ease;
        scroll-margin-top: 145px;
    }
    .cal-day:hover {
        box-shadow: 0 4px 14px rgba(46, 28, 51, .08);
    }
    .cal-day.pasado {
        background: #ebe9ee;
        border-color: #c8c3ce;
        color: #6f6975;
    }
    .cal-day.pasado .head { border-bottom-color: #d2cdd6; }
    .cal-day.pasado .head .dia,
    .cal-day.pasado .head .num { color: #7a7480; }
    .cal-day.pasado .head .cal-add-btn {
        background: #e1dee5;
        border-color: #c8c3ce;
        color: #7a7480;
    }
    .cal-day.pasado .cal-cita {
        background: #e2dfe6;
        border-top-color: #d0cbd4;
        border-right-color: #d0cbd4;
        border-bottom-color: #d0cbd4;
        border-left-color: #9b95a0 !important;
        color: #524c58;
        box-shadow: none;
    }
    .cal-day.pasado .cal-cita .hora { color: #5b5562; }
    .cal-day.pasado .cal-cita .badge-sucursal { opacity: .9; }
    .cal-day.pasado .cal-cita:hover {
        background: #f4f2f6;
        color: #36313c;
        box-shadow: 0 3px 10px rgba(46, 28, 51, .10);
    }

    .cal-day.hoy {
        background: linear-gradient(180deg, #f5e2ee 0%, #fdf6fa 42%, #ffffff 100%);
        border: 2px solid var(--spa-primary-dark);
        box-shadow: 0 0 0 4px rgba(122, 61, 94, .18), 0 10px 24px rgba(122, 61, 94, .18);
    }
    .cal-day.hoy .head { border-bottom: 2px solid rgba(122, 61, 94, .28); }
    .cal-day.hoy .head .dia { color: var(--spa-primary-dark); font-weight: 700; }
    .cal-day.hoy .head .num { color: var(--spa-primary-darker); }

    .cal-day .head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: .3rem;
        padding-bottom: .5rem;
        margin-bottom: .55rem;
        border-bottom: 1px solid var(--spa-border-soft);
    }
    .cal-day .head .dia {
        font-size: .7rem;
        text-transform: uppercase;
        color: var(--spa-muted);
        letter-spacing: .6px;
        font-weight: 700;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 2px;
    }
    .cal-day .head .num {
        font-size: 1.4rem;
        font-weight: 800;
        color: var(--spa-secondary);
        line-height: 1.05;
        font-variant-numeric: tabular-nums;
    }
    .cal-day .head .mes {
        font-size: .72rem;
        color: var(--spa-muted);
        font-weight: 500;
    }
    .cal-add-btn {
        width: 28px;
        height: 28px;
        padding: 0;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border: 1px solid var(--spa-border);
        background: #fff;
        color: var(--spa-secondary);
        transition: all .14s ease;
    }
    .cal-add-btn:hover {
        background: var(--spa-primary-dark);
        border-color: var(--spa-primary-dark);
        color: #fff;
        transform: scale(1.06);
    }
    .cal-day-count {
        font-size: .66rem;
        font-weight: 700;
        color: var(--spa-muted);
        background: rgba(74, 48, 80, .08);
        padding: 1px 6px;
        border-radius: 999px;
        margin-top: 3px;
        display: inline-block;
        font-variant-numeric: tabular-nums;
    }
    .cal-day.hoy .cal-day-count {
        background: rgba(122, 61, 94, .16);
        color: var(--spa-primary-darker);
    }
    .cal-collapse-btn {
        display: none;
    }

    @media (max-width: 992px) {
        .cal-day { min-height: auto; padding: .7rem .75rem; }
        .cal-day .head { cursor: pointer; user-select: none; margin-bottom: 0; padding-bottom: 0; border-bottom-color: transparent; }
        .cal-day.is-open .head { margin-bottom: .6rem; padding-bottom: .5rem; border-bottom-color: var(--spa-border-soft); }
        .cal-day.hoy.is-open .head { border-bottom-color: rgba(122, 61, 94, .28); }
        .cal-day .cal-body { display: none; }
        .cal-day.is-open .cal-body { display: block; }
        .cal-collapse-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 8px;
            border: 1px solid var(--spa-border-soft);
            background: #fff;
            color: var(--spa-muted);
            font-size: .8rem;
            transition: transform .18s ease;
        }
        .cal-day.pasado .cal-collapse-btn { background: #e1dee5; border-color: #c8c3ce; }
        .cal-day.is-open .cal-collapse-btn i { transform: rotate(180deg); }
    }

    .cal-body { display: flex; flex-direction: column; flex: 1; }

    .cal-cita {
        position: relative;
        display: block;
        background: #ffffff;
        border: 1px solid #dfd5dd;
        border-left: 5px solid var(--spa-primary);
        border-radius: 9px;
        padding: .5rem .52rem;
        margin-bottom: .5rem;
        text-decoration: none;
        color: var(--spa-text);
        font-size: .8rem;
        line-height: 1.3;
        box-shadow: 0 2px 5px rgba(46, 28, 51, .06);
        transition: transform .14s ease, box-shadow .14s ease, border-color .14s ease;
    }
    .cal-cita:last-child { margin-bottom: 0; }
    .cal-cita:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 14px rgba(46, 28, 51, .14);
        border-top-color: var(--spa-primary);
        border-right-color: var(--spa-primary);
        border-bottom-color: var(--spa-primary);
        color: var(--spa-secondary);
    }
    .cal-cita .top-line {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: .25rem;
        flex-wrap: wrap;
        margin-bottom: 3px;
    }
    .cal-cita .hora {
        font-weight: 700;
        color: var(--spa-secondary);
        font-size: .8rem;
        font-variant-numeric: tabular-nums;
    }
    .cal-cita .cliente {
        display: block;
        font-weight: 700;
        font-size: .82rem;
        color: var(--spa-text);
        line-height: 1.25;
        white-space: normal;
        overflow-wrap: break-word;
    }
    .cal-cita .servicio {
        font-size: .72rem;
        color: var(--spa-muted);
        margin-top: 2px;
        line-height: 1.26;
        white-space: normal;
        overflow-wrap: break-word;
    }
    .cal-cita .suc-row {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
        gap: .3rem;
        margin-top: .45rem;
        width: 100%;
    }
    .cal-cita .atendida-row {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 3px;
        font-size: .67rem;
        font-weight: 600;
        color: #155d2c;
        background: rgba(38, 153, 77, .10);
        border-radius: 6px;
        padding: 2px 6px;
        margin-top: .35rem;
        text-align: center;
        white-space: normal;
        overflow-wrap: break-word;
        line-height: 1.2;
    }
    .cal-day.pasado .cal-cita .atendida-row {
        background: rgba(95, 89, 102, .12);
        color: #494350;
    }
    .cal-cita.pendiente  { border-left-color: var(--spa-warning) !important; }
    .cal-cita.confirmada { border-left-color: var(--spa-info) !important; }
    .cal-cita.realizada  { border-left-color: var(--spa-success) !important; }
    .cal-cita.cancelada  { border-left-color: var(--spa-danger) !important; }
    .cal-cita.no_show    { border-left-color: var(--spa-noshow) !important; }

    .cal-empty {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: .4rem;
        text-align: center;
        color: var(--spa-muted);
        font-size: .76rem;
        padding: 1.25rem .4rem;
        border: 1.5px dashed rgba(164, 133, 152, .38);
        border-radius: 9px;
        opacity: .75;
    }
    .cal-empty i { font-size: 1.35rem; opacity: .5; }
    .cal-empty a {
        font-size: .74rem;
        font-weight: 600;
        color: var(--spa-primary-dark);
        text-decoration: none;
    }
    .cal-empty a:hover { text-decoration: underline; }

    @media (min-width: 993px) and (max-width: 1440px) {
        .cal-grid { gap: .32rem; }
        .cal-day { padding: .55rem .38rem; }
        .cal-cita { padding: .42rem .4rem; font-size: .75rem; }
        .cal-cita .cliente { font-size: .76rem; }
        .cal-cita .servicio { font-size: .67rem; }
        .cal-cita .hora { font-size: .75rem; }
        .cal-day .head .num { font-size: 1.2rem; }
        .badge-sucursal { font-size: .65rem; padding: 2px 6px; }
    }
</style>
@endpush

@section('contenido')
@php
    $puedeAgendar = auth()->user()?->tieneRol(['admin', 'recepcionista']) ?? false;
    $paramsLista = array_merge($queryBase);
    $totalSemana = $dias->sum(fn ($d) => $d['citas']->count());
    $tintHex = function (?string $hex, float $mix = 0.24): string {
        $h = ltrim((string) ($hex ?: '#7a3d5e'), '#');
        if (strlen($h) !== 6) return '#f3e8ef';
        $r = (int) round(hexdec(substr($h, 0, 2)) * $mix + 255 * (1 - $mix));
        $g = (int) round(hexdec(substr($h, 2, 2)) * $mix + 255 * (1 - $mix));
        $b = (int) round(hexdec(substr($h, 4, 2)) * $mix + 255 * (1 - $mix));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    };
    $hayHoyEnSemana = $dias->contains(fn ($d) => $d['es_hoy']);
@endphp

<div class="spa-card">
    <div class="spa-card-header flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h3><i class="bi bi-calendar-week-fill text-spa-primary"></i> Agenda semanal</h3>
                <span class="cita-count-chip">{{ $totalSemana }} {{ $totalSemana === 1 ? 'cita' : 'citas' }}</span>
            </div>
            <small class="text-spa-muted">{{ ucfirst($inicio->locale('es')->isoFormat('D [de] MMMM')) }} — {{ $fin->locale('es')->isoFormat('D [de] MMMM YYYY') }}</small>
        </div>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <div class="vista-toggle" role="tablist" aria-label="Cambiar vista">
                <a href="{{ route('citas.index', $queryBase) }}" class="active"><i class="bi bi-calendar-week"></i> Calendario</a>
                <a href="{{ route('citas.lista', $paramsLista) }}"><i class="bi bi-list-ul"></i> Lista</a>
            </div>
            @if($puedeAgendar)
                <a href="{{ route('citas.create') }}" class="btn btn-spa-primary"><i class="bi bi-plus-lg"></i> Nueva cita</a>
            @endif
        </div>
    </div>

    {{-- Panel unificado de controles y filtros --}}
    <div class="agenda-panel">
        {{-- Fila 1: Búsqueda + Navegación semanal --}}
        <div class="agenda-panel-row">
            <form method="GET" action="{{ route('citas.index') }}" class="agenda-search-group">
                <input type="hidden" name="inicio" value="{{ $inicio->format('Y-m-d') }}">
                @if($filtros['estado'] !== '')
                    <input type="hidden" name="estado" value="{{ $filtros['estado'] }}">
                @endif
                @if($filtros['cabina_id'] !== '')
                    <input type="hidden" name="cabina_id" value="{{ $filtros['cabina_id'] }}">
                @endif
                <div class="agenda-search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="{{ $filtros['q'] }}" class="form-control" placeholder="Buscar cliente o teléfono...">
                </div>
                <button type="submit" class="btn btn-spa-secondary btn-sm" style="height:36px;border-radius:999px;padding:0 .95rem">Buscar</button>
                @if($hayFiltros)
                    <a href="{{ route('citas.index', ['inicio' => $inicio->format('Y-m-d')]) }}" class="btn btn-outline-secondary btn-sm" style="height:36px;border-radius:999px;padding:0 .75rem" title="Limpiar todos los filtros">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </form>

            <div class="d-flex gap-1 align-items-center">
                <a href="{{ route('citas.index', array_merge($queryBase, ['inicio' => $semanaAnterior])) }}" class="btn btn-spa-secondary btn-sm" title="Semana anterior">
                    <i class="bi bi-chevron-left"></i> Anterior
                </a>
                <a href="{{ route('citas.index', array_merge($queryBase, ['inicio' => $hoyInicio])) }}" class="btn btn-spa-dark btn-sm" title="Ir a la semana actual">
                    Hoy
                </a>
                <a href="{{ route('citas.index', array_merge($queryBase, ['inicio' => $semanaSiguiente])) }}" class="btn btn-spa-secondary btn-sm" title="Semana siguiente">
                    Siguiente <i class="bi bi-chevron-right"></i>
                </a>
            </div>
        </div>

        {{-- Fila 2: Pestañas de Estado --}}
        <div class="agenda-row-group">
            <span class="agenda-row-label"><i class="bi bi-tag-fill"></i> Estado:</span>
            @php
                $baseEstado = array_merge(['inicio' => $inicio->format('Y-m-d')], array_diff_key($queryBase, ['estado' => 1]));
                $estadosFiltro = [
                    ''           => ['lbl' => 'Todos',      'cls' => 'secondary', 'dot' => 'var(--spa-secondary)', 'desc' => 'Mostrando citas de todos los estados.'],
                    'pendiente'  => ['lbl' => 'Pendiente',  'cls' => 'warning',   'dot' => 'var(--spa-warning)',   'desc' => 'Ámbar · Cita registrada pendiente de confirmación.'],
                    'confirmada' => ['lbl' => 'Confirmada', 'cls' => 'info',      'dot' => 'var(--spa-info)',      'desc' => 'Azul · Cita confirmada por el cliente.'],
                    'realizada'  => ['lbl' => 'Realizada',  'cls' => 'success',   'dot' => 'var(--spa-success)',   'desc' => 'Verde · Servicio atendido y completado.'],
                    'cancelada'  => ['lbl' => 'Cancelada',  'cls' => 'danger',    'dot' => 'var(--spa-danger)',    'desc' => 'Rojo · Cita cancelada con anticipación.'],
                    'no_show'    => ['lbl' => 'No asistió', 'cls' => 'noshow',    'dot' => 'var(--spa-noshow)',    'desc' => 'Morado · El cliente no se presentó a la cita.'],
                ];
            @endphp
            @foreach($estadosFiltro as $k => $info)
                @php
                    $activo = $filtros['estado'] === $k;
                    $paramsEst = $k === '' ? $baseEstado : array_merge($baseEstado, ['estado' => $k]);
                @endphp
                <a href="{{ route('citas.index', $paramsEst) }}"
                   class="estado-pill {{ $info['cls'] }} {{ $activo ? 'active' : '' }}"
                   title="{{ $info['desc'] }}">
                    @if($activo)
                        <i class="bi bi-check2"></i>
                    @else
                        <span class="estado-pill-dot" style="background:{{ $info['dot'] }}"></span>
                    @endif
                    {{ $info['lbl'] }}
                </a>
            @endforeach
        </div>

        {{-- Fila 3: Pestañas de Sucursal --}}
        @php $baseSucursal = array_merge(['inicio' => $inicio->format('Y-m-d')], array_diff_key($queryBase, ['cabina_id' => 1])); @endphp
        <div class="sucursal-tabs">
            <span class="agenda-row-label"><i class="bi bi-building-fill"></i> Sucursal:</span>
            <a href="{{ route('citas.index', $baseSucursal) }}"
               class="sucursal-tab {{ $filtros['cabina_id'] === '' ? 'active' : '' }}"
               style="--suc-color: var(--spa-secondary); --suc-bg: #fff; --suc-text: #fff">
                @if($filtros['cabina_id'] === '')<i class="bi bi-check2"></i>@endif Todas
            </a>
            @foreach($cabinas as $cab)
                @php
                    $sucActiva = (string) $filtros['cabina_id'] === (string) $cab->id;
                    $sucColor = $cab->color ?: '#7a3d5e';
                    $sucBg = $tintHex($sucColor, 0.22);
                    $hex = ltrim($sucColor, '#');
                    $sucText = (strlen($hex) === 6 && ((hexdec(substr($hex, 0, 2)) * 299 + hexdec(substr($hex, 2, 2)) * 587 + hexdec(substr($hex, 4, 2)) * 114) / 1000) > 150) ? '#1f1024' : '#ffffff';
                @endphp
                <a href="{{ route('citas.index', array_merge($baseSucursal, ['cabina_id' => $cab->id])) }}"
                   class="sucursal-tab {{ $sucActiva ? 'active' : '' }}"
                   style="--suc-color: {{ $sucColor }}; --suc-bg: {{ $sucBg }}; --suc-text: {{ $sucText }}">
                    @if($sucActiva)<i class="bi bi-check2"></i>@else<i class="bi bi-building-fill" style="color:{{ $sucColor }}"></i>@endif
                    {{ $cab->nombre }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Navegación rápida por días (móvil/tablet) --}}
    <nav class="cal-day-nav" aria-label="Saltar a un día de la semana">
        @foreach($dias as $d)
            @php
                $abrevDia = mb_substr($d['dia'], 0, 3);
                $cntNav = $d['citas']->count();
            @endphp
            <a href="#cal-day-{{ $d['fecha'] }}"
               class="cal-nav-pill {{ $d['es_hoy'] ? 'hoy' : ($d['es_pasado'] ? 'pasado' : '') }}"
               data-target-day="cal-day-{{ $d['fecha'] }}">
                <span class="p-dia">{{ $d['es_hoy'] ? 'Hoy' : $abrevDia }}</span>
                <span class="p-num">{{ $d['numero'] }}</span>
                <span class="p-cnt">{{ $cntNav }}</span>
            </a>
        @endforeach
    </nav>

    <div class="cal-grid">
        @foreach($dias as $d)
            @php
                $cantDia = $d['citas']->count();
                // En móvil: días pasados arrancan plegados; hoy y futuros arrancan abiertos.
                // Si la semana no incluye "hoy", dejar todos abiertos.
                $abiertoMovil = $d['es_hoy'] || !$d['es_pasado'] || !$hayHoyEnSemana;
            @endphp
            <div id="cal-day-{{ $d['fecha'] }}"
                 class="cal-day {{ $d['es_hoy'] ? 'hoy' : ($d['es_pasado'] ? 'pasado' : '') }} {{ $abiertoMovil ? 'is-open' : '' }}">
                <div class="head" data-cal-toggle="cal-day-{{ $d['fecha'] }}">
                    <div>
                        <div class="dia">{{ $d['dia'] }}@if($d['es_hoy'])<span class="badge-hoy">Hoy</span>@endif</div>
                        <div class="num">{{ $d['numero'] }} <span class="mes">{{ $d['mes'] }}</span></div>
                        @if($cantDia > 0)
                            <span class="cal-day-count">{{ $cantDia }} {{ $cantDia === 1 ? 'cita' : 'citas' }}</span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        @if($puedeAgendar)
                            <a href="{{ route('citas.create', ['fecha' => $d['fecha']]) }}"
                               class="cal-add-btn"
                               title="Nueva cita el {{ \Carbon\Carbon::parse($d['fecha'])->format('d/m/Y') }}"
                               onclick="event.stopPropagation()">
                                <i class="bi bi-plus-lg"></i>
                            </a>
                        @endif
                        <button type="button" class="cal-collapse-btn" aria-label="Mostrar u ocultar citas del día" tabindex="-1">
                            <i class="bi bi-chevron-down"></i>
                        </button>
                    </div>
                </div>

                <div class="cal-body">
                    @if($d['citas']->isEmpty())
                        <div class="cal-empty">
                            <i class="bi bi-calendar2"></i>
                            <span>{{ $hayFiltros ? 'Sin coincidencias' : 'Sin citas' }}</span>
                            @if($puedeAgendar && !$d['es_pasado'] && !$hayFiltros)
                                <a href="{{ route('citas.create', ['fecha' => $d['fecha']]) }}">+ Agendar</a>
                            @endif
                        </div>
                    @else
                        @foreach($d['citas'] as $c)
                            @php $servTxt = $c->servicios->pluck('descripcion')->join(', '); @endphp
                            <a href="{{ route('citas.show', $c) }}" class="cal-cita {{ $c->estado }}" title="{{ $c->cliente?->nombre_completo }} · {{ $c->estado_label }}{{ $servTxt ? ' · ' . $servTxt : '' }}">
                                <div class="top-line">
                                    <span class="hora">{{ \Carbon\Carbon::parse($c->hora_inicio)->format('H:i') }}</span>
                                    <span class="cal-estado-tag {{ $c->estado }}">{{ $c->estado_label }}</span>
                                </div>
                                <span class="cliente">{{ $c->cliente?->nombre_completo ?? '—' }}</span>
                                @if($servTxt)
                                    <div class="servicio">{{ $servTxt }}</div>
                                @endif
                                @if($c->cabina || $c->bono)
                                    <div class="suc-row">
                                        @if($c->cabina)
                                            @php $sc = $c->cabina->color ?: '#7a3d5e'; @endphp
                                            <span class="badge-sucursal" style="--suc-color: {{ $sc }}; --suc-bg: {{ $tintHex($sc, 0.24) }}">
                                                <i class="bi bi-building-fill" style="color:{{ $sc }}"></i>
                                                {{ $c->cabina->nombre }}
                                            </span>
                                        @endif
                                        @if($c->bono)
                                            <span title="Bono {{ $c->bono->codigo }}" style="font-size:.64rem;color:var(--spa-primary-dark);font-weight:700"><i class="bi bi-gift-fill"></i> Bono</span>
                                        @endif
                                    </div>
                                @endif
                                @if($c->estado === 'realizada' && $c->profesional)
                                    <div class="atendida-row" title="Atendida por {{ $c->profesional->name }}">
                                        <i class="bi bi-person-check-fill"></i>
                                        <span>{{ $c->profesional->name }}</span>
                                    </div>
                                @endif
                            </a>
                        @endforeach
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const isMobile = () => window.matchMedia('(max-width: 992px)').matches;

    // Plegar / desplegar días en móvil al tocar su encabezado
    document.querySelectorAll('[data-cal-toggle]').forEach((head) => {
        head.addEventListener('click', () => {
            if (!isMobile()) return;
            const dayEl = document.getElementById(head.getAttribute('data-cal-toggle'));
            if (dayEl) dayEl.classList.toggle('is-open');
        });
    });

    // Barra rápida de días en móvil: desplaza al día seleccionado y lo expande
    const navPills = document.querySelectorAll('.cal-nav-pill[data-target-day]');
    navPills.forEach((pill) => {
        pill.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = pill.getAttribute('data-target-day');
            const targetEl = document.getElementById(targetId);
            if (!targetEl) return;

            targetEl.classList.add('is-open');
            navPills.forEach((p) => p.classList.remove('is-target'));
            pill.classList.add('is-target');

            targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    // Centrar la píldora de HOY dentro de la barra horizontal en móvil
    const hoyPill = document.querySelector('.cal-nav-pill.hoy');
    if (hoyPill && isMobile()) {
        hoyPill.scrollIntoView({ inline: 'center', block: 'nearest' });
    }
})();
</script>
@endpush
