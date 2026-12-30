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

    /* Barra rápida de navegación por días (solo móvil / tablet): 7 días en una sola fila, siempre fija bajo el header */
    .cal-day-nav-placeholder,
    .cal-day-nav,
    .cal-swipe-hint {
        display: none;
    }
    @media (max-width: 992px) {
        .cal-day-nav-placeholder {
            display: block;
            height: 0;
        }
        .cal-day-nav {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 3px;
            position: sticky;
            top: var(--spa-topbar-h);
            z-index: 1018;
            background: rgba(255, 255, 255, .98);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-top: 1px solid var(--spa-border-soft);
            border-bottom: 1px solid var(--spa-border);
            padding: .3rem .35rem;
            margin: 0 -1.25rem .6rem;
            box-shadow: 0 3px 10px rgba(46, 28, 51, .12);
            touch-action: pan-y;
            transition: transform .18s ease, opacity .18s ease;
        }
        .cal-day-nav.is-swiping {
            transition: none;
        }
        .cal-swipe-hint {
            display: none;
            position: fixed;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1025;
            background: var(--spa-secondary-dark);
            color: #fff;
            font-size: .74rem;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 999px;
            box-shadow: 0 4px 14px rgba(46, 28, 51, .3);
            pointer-events: none;
            white-space: nowrap;
        }
        .cal-swipe-hint.show { display: inline-flex; align-items: center; gap: 5px; }
        .cal-day-nav.is-fixed {
            position: fixed !important;
            right: auto;
            margin: 0 !important;
            border-radius: 0 !important;
            box-shadow: 0 4px 14px rgba(46, 28, 51, .18);
        }
        .cal-nav-pill {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 0;
            width: 100%;
            padding: .26rem .08rem;
            border-radius: 8px;
            border: 1.5px solid var(--spa-border-soft);
            background: #fff;
            color: var(--spa-secondary);
            font-size: .65rem;
            line-height: 1.08;
            cursor: pointer;
            transition: all .14s ease;
        }
        .cal-nav-pill .p-dia {
            text-transform: uppercase;
            font-weight: 700;
            opacity: .8;
            font-size: .56rem;
            letter-spacing: -.1px;
        }
        .cal-nav-pill .p-num {
            font-size: .9rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            margin: 1px 0;
        }
        .cal-nav-pill .p-cnt {
            font-size: .54rem;
            font-weight: 700;
            padding: 0 4px;
            border-radius: 999px;
            background: var(--spa-surface-soft);
            color: var(--spa-secondary);
            min-width: 14px;
            text-align: center;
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
            box-shadow: 0 2px 8px rgba(122, 61, 94, .30);
        }
        .cal-nav-pill.hoy .p-dia { opacity: 1; }
        .cal-nav-pill.hoy .p-cnt { background: rgba(255, 255, 255, .24); color: #fff; }
        .cal-nav-pill.is-target {
            border-color: var(--spa-primary-dark);
            box-shadow: 0 0 0 2px rgba(163, 88, 128, .35);
            transform: translateY(-1px);
        }
        .cal-nav-pill.hoy.is-target {
            box-shadow: 0 0 0 2px var(--spa-accent), 0 3px 10px rgba(122, 61, 94, .35);
        }
        .cal-nav-pill[aria-expanded="false"]:not(.is-target) {
            opacity: .72;
        }
    }
    @media (max-width: 768px) {
        .cal-day-nav { margin: 0 -.8rem .55rem; }
    }
    @media (max-width: 576px) {
        .cal-day-nav {
            margin: 0 -.62rem .55rem;
            padding: .26rem .28rem;
            gap: 2px;
        }
        .cal-nav-pill .p-dia { font-size: .53rem; }
        .cal-nav-pill .p-num { font-size: .84rem; }
    }

    .cal-day {
        background: #faf7fa;
        border: 1px solid var(--spa-border-soft);
        border-radius: 12px;
        padding: .7rem .55rem;
        min-height: 220px;
        display: flex;
        flex-direction: column;
        transition: box-shadow .2s ease, border-color .2s ease, background .2s ease;
        scroll-margin-top: calc(var(--spa-topbar-h) + 52px);
    }
    .cal-day.is-selected {
        border: 2.5px solid var(--spa-primary-dark);
        box-shadow: 0 0 0 4px rgba(163, 88, 128, .28), 0 10px 24px rgba(46, 28, 51, .16);
        background: linear-gradient(180deg, #f9eef4 0%, #ffffff 35%);
    }
    .cal-day.pasado.is-selected {
        border-color: var(--spa-secondary);
        box-shadow: 0 0 0 4px rgba(74, 48, 80, .24), 0 10px 24px rgba(46, 28, 51, .14);
        background: linear-gradient(180deg, #e5e0ea 0%, #f1eef4 40%);
    }
    .cal-day.hoy.is-selected {
        border-color: var(--spa-primary-dark);
        box-shadow: 0 0 0 4px rgba(168, 127, 72, .40), 0 12px 26px rgba(122, 61, 94, .22);
    }
    .cal-day.is-selected .head .dia { color: var(--spa-primary-dark); }
    .cal-day.pasado.is-selected .head .dia,
    .cal-day.pasado.is-selected .head .num { color: var(--spa-secondary); }
    #cal-scroll-spacer { height: 0; }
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

    /* Bloque compacto para agrupar días anteriores a HOY solo en móvil/tablet (sin romper el orden Lun → Dom) */
    .cal-past-group,
    .cal-past-days {
        display: contents;
    }
    .cal-past-toggle {
        display: none;
    }

    @media (max-width: 992px) {
        .cal-empty { padding: .85rem .5rem; }
        .cal-day { min-height: auto; padding: .7rem .75rem; }
        .cal-past-group {
            display: block;
        }
        .cal-past-toggle {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .45rem;
            width: 100%;
            padding: .18rem .2rem;
            border: 0;
            background: transparent;
            color: var(--spa-muted);
            font-size: .71rem;
            font-weight: 600;
            line-height: 1.2;
            cursor: pointer;
            opacity: .8;
            transition: opacity .14s ease, color .14s ease;
        }
        .cal-past-toggle::before,
        .cal-past-toggle::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--spa-border-soft);
        }
        .cal-past-toggle:hover,
        .cal-past-toggle:focus-visible {
            color: var(--spa-secondary);
            opacity: 1;
            outline: none;
        }
        .cal-past-toggle-inner {
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            padding: .14rem .55rem;
            border-radius: 999px;
            white-space: nowrap;
            transition: background .14s ease;
        }
        .cal-past-toggle:hover .cal-past-toggle-inner,
        .cal-past-toggle:focus-visible .cal-past-toggle-inner {
            background: rgba(74, 48, 80, .06);
        }
        .cal-past-count {
            font-size: .66rem;
            font-weight: 600;
            opacity: .78;
            font-variant-numeric: tabular-nums;
        }
        .cal-past-toggle .past-chevron {
            transition: transform .18s ease;
            font-size: .68rem;
        }
        .cal-past-group.is-expanded .cal-past-toggle {
            color: var(--spa-secondary);
            opacity: 1;
        }
        .cal-past-group.is-expanded .cal-past-toggle .past-chevron {
            transform: rotate(180deg);
        }
        .cal-past-days {
            display: none;
            flex-direction: column;
            gap: .65rem;
            margin-top: .4rem;
        }
        .cal-past-group.is-expanded .cal-past-days {
            display: flex;
        }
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
    .cal-cita:active {
        transform: scale(.99);
    }
    .cal-cita .hora {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-weight: 700;
        color: var(--spa-secondary);
        font-size: .8rem;
        font-variant-numeric: tabular-nums;
    }
    .cal-cita .hora i { font-size: .68rem; opacity: .72; }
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
    $puedeAgendar = auth()->user()?->tieneRol(['admin', 'recepcionista', 'profesional']) ?? false;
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
            <a href="{{ request()->fullUrlWithQuery(['canceladas' => request()->boolean('canceladas') ? 0 : 1]) }}" class="btn btn-spa-secondary"><i class="bi {{ request()->boolean('canceladas') ? 'bi-check-square' : 'bi-square' }}"></i> Mostrar canceladas</a>
            @if($puedeAgendar)
                <a href="{{ route('citas.create') }}" class="btn btn-spa-primary"><i class="bi bi-plus-lg"></i> Nueva cita</a>
            @endif
        </div>
    </div>

    {{-- Panel desplegable de filtros y navegación semanal --}}
    @php
        $cantFiltrosActivos = ($filtros['estado'] !== '' ? 1 : 0)
            + ($filtros['cabina_id'] !== '' ? 1 : 0);
        $baseEstado = array_merge(['inicio' => $inicio->format('Y-m-d')], array_diff_key($queryBase, ['estado' => 1]));
        $baseSucursal = array_merge(['inicio' => $inicio->format('Y-m-d')], array_diff_key($queryBase, ['cabina_id' => 1]));
        $estadosFiltro = [
            ''           => ['lbl' => 'Todos',      'cls' => 'secondary', 'dot' => 'var(--spa-secondary)', 'desc' => 'Mostrando citas de todos los estados.'],
            'pendiente'  => ['lbl' => 'Pendiente',  'cls' => 'warning',   'dot' => 'var(--spa-warning)',   'desc' => 'Ámbar · Cita registrada pendiente de confirmación.'],
            'confirmada' => ['lbl' => 'Confirmada', 'cls' => 'info',      'dot' => 'var(--spa-info)',      'desc' => 'Azul · Cita confirmada por el cliente.'],
            'realizada'  => ['lbl' => 'Asistido',   'cls' => 'success',   'dot' => 'var(--spa-success)',   'desc' => 'Verde · Servicio atendido y completado.'],
            'cancelada'  => ['lbl' => 'Cancelada',  'cls' => 'danger',    'dot' => 'var(--spa-danger)',    'desc' => 'Rojo · Cita cancelada con anticipación.'],
            'no_show'    => ['lbl' => 'No asistió', 'cls' => 'noshow',    'dot' => 'var(--spa-noshow)',    'desc' => 'Morado · El cliente no se presentó a la cita.'],
        ];
    @endphp
    <div class="agenda-panel">
        <div class="agenda-toolbar">
            <div class="agenda-week-nav">
                <a href="{{ route('citas.index', array_merge($queryBase, ['inicio' => $semanaAnterior])) }}" class="btn btn-spa-secondary btn-sm" title="Semana anterior">
                    <i class="bi bi-chevron-left"></i> <span class="d-none d-sm-inline">Anterior</span>
                </a>
                <a href="{{ route('citas.index', array_merge($queryBase, ['inicio' => $hoyInicio])) }}" class="btn btn-spa-dark btn-sm" title="Ir a la semana actual">
                    Hoy
                </a>
                <a href="{{ route('citas.index', array_merge($queryBase, ['inicio' => $semanaSiguiente])) }}" class="btn btn-spa-secondary btn-sm" title="Semana siguiente">
                    <span class="d-none d-sm-inline">Siguiente</span> <i class="bi bi-chevron-right"></i>
                </a>
            </div>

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
                    @if($filtros['q'] !== '')
                        <a href="{{ route('citas.index', array_merge(['inicio' => $inicio->format('Y-m-d')], array_diff_key($queryBase, ['q' => 1]))) }}" class="spa-search-clear text-decoration-none" title="Limpiar búsqueda" aria-label="Limpiar búsqueda"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
                <button type="submit" class="btn btn-spa-secondary btn-sm agenda-search-btn">Buscar</button>
            </form>

            <div class="agenda-toolbar-right">
                @if($hayFiltros)
                    <a href="{{ route('citas.index', ['inicio' => $inicio->format('Y-m-d')]) }}" class="btn btn-outline-secondary btn-sm agenda-search-btn" style="padding:0 .65rem;display:inline-flex;align-items:center;gap:4px" title="Limpiar todos los filtros">
                        <i class="bi bi-x-lg"></i> <span class="d-none d-sm-inline">Limpiar</span>
                    </a>
                @endif
                <button type="button"
                        class="btn-filtros-toggle {{ $cantFiltrosActivos > 0 ? 'is-active' : '' }}"
                        data-filtros-toggle="agenda-filtros-body"
                        aria-controls="agenda-filtros-body"
                        aria-expanded="false">
                    <i class="bi bi-funnel-fill"></i>
                    <span>Filtros</span>
                    @if($cantFiltrosActivos > 0)
                        <span class="filtros-badge">{{ $cantFiltrosActivos }}</span>
                    @endif
                    <i class="bi bi-chevron-down toggle-chevron"></i>
                </button>
            </div>
        </div>

        @if($hayFiltros)
            <div class="agenda-active-filters">
                <span class="agenda-active-filters-label">Filtros activos:</span>
                @if($filtros['q'] !== '')
                    <a href="{{ route('citas.index', array_merge(['inicio' => $inicio->format('Y-m-d')], array_diff_key($queryBase, ['q' => 1]))) }}" class="estado-pill secondary" title="Quitar búsqueda">
                        <i class="bi bi-search"></i> "{{ $filtros['q'] }}" <i class="bi bi-x"></i>
                    </a>
                @endif
                @if($filtros['estado'] !== '' && isset($estadosFiltro[$filtros['estado']]))
                    @php $estAct = $estadosFiltro[$filtros['estado']]; @endphp
                    <a href="{{ route('citas.index', $baseEstado) }}" class="estado-pill {{ $estAct['cls'] }} active" title="Quitar filtro de estado">
                        {{ $estAct['lbl'] }} <i class="bi bi-x"></i>
                    </a>
                @endif
                @if($filtros['cabina_id'] !== '')
                    @php $cabAct = $cabinas->firstWhere('id', (int) $filtros['cabina_id']); @endphp
                    @if($cabAct)
                        <a href="{{ route('citas.index', $baseSucursal) }}" class="estado-pill secondary" title="Quitar filtro de sucursal">
                            <i class="bi bi-building-fill" style="color:{{ $cabAct->color ?: '#7a3d5e' }}"></i> {{ $cabAct->nombre }} <i class="bi bi-x"></i>
                        </a>
                    @endif
                @endif
            </div>
        @endif

        <div id="agenda-filtros-body" class="agenda-filtros-body">
            <div class="agenda-filters-row">
                <div class="agenda-row-group">
                    <span class="agenda-row-label"><i class="bi bi-tag-fill"></i> Estado:</span>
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
        </div>
    </div>

    {{-- Navegación rápida por días (móvil/tablet): los 7 días visibles, siempre fija bajo el header --}}
    <div id="cal-day-nav-placeholder" class="cal-day-nav-placeholder" aria-hidden="true"></div>
    <nav id="cal-day-nav"
         class="cal-day-nav"
         data-prev-week-url="{{ route('citas.index', array_merge($queryBase, ['inicio' => $semanaAnterior])) }}"
         data-next-week-url="{{ route('citas.index', array_merge($queryBase, ['inicio' => $semanaSiguiente])) }}"
         aria-label="Mostrar u ocultar días de la semana">
        @foreach($dias as $d)
            @php
                $abrevDia = mb_substr($d['dia'], 0, 3);
                $cntNav = $d['citas']->count();
                $abiertoIni = $hayFiltros ? ($cntNav > 0) : $d['es_hoy'];
            @endphp
            <button type="button"
                    class="cal-nav-pill {{ $d['es_hoy'] ? 'hoy' : ($d['es_pasado'] ? 'pasado' : '') }}"
                    data-target-day="cal-day-{{ $d['fecha'] }}"
                    aria-controls="cal-day-{{ $d['fecha'] }}"
                    aria-expanded="{{ $abiertoIni ? 'true' : 'false' }}"
                    title="{{ ucfirst($d['dia']) }} {{ $d['numero'] }} ({{ $cntNav }} {{ $cntNav === 1 ? 'cita' : 'citas' }})">
                <span class="p-dia">{{ $d['es_hoy'] ? 'Hoy' : $abrevDia }}</span>
                <span class="p-num">{{ $d['numero'] }}</span>
                <span class="p-cnt">{{ $cntNav }}</span>
            </button>
        @endforeach
    </nav>
    <div id="cal-swipe-hint" class="cal-swipe-hint" aria-hidden="true"></div>

    @php
        $diasPasadosSemana = $hayHoyEnSemana ? $dias->filter(fn ($d) => $d['es_pasado'])->values() : collect();
        $totalPasadas = $diasPasadosSemana->sum(fn ($d) => $d['citas']->count());
        $pastGroupExpandidoIni = $hayFiltros && $totalPasadas > 0;
        $pastGroupOpen = false;
        $pastCountRendered = 0;
        if ($diasPasadosSemana->isNotEmpty()) {
            $pFirst = $diasPasadosSemana->first();
            $pLast = $diasPasadosSemana->last();
            $pFirstLbl = ucfirst(mb_substr($pFirst['dia'], 0, 3));
            $pLastLbl = ucfirst(mb_substr($pLast['dia'], 0, 3));
            $pastLabel = $diasPasadosSemana->count() === 1
                ? "{$pFirstLbl} {$pFirst['numero']}"
                : "{$pFirstLbl}–{$pLastLbl}";
        }
    @endphp
    <div class="cal-grid">
        @foreach($dias as $d)
            @php
                $cantDia = $d['citas']->count();
                // En móvil: sin filtros solo HOY arranca desplegado; con filtros se despliegan los días con coincidencias.
                $abiertoMovil = $hayFiltros ? ($cantDia > 0) : $d['es_hoy'];
                $abrirGrupoPasados = $diasPasadosSemana->isNotEmpty() && $d['es_pasado'] && !$pastGroupOpen;
                if ($abrirGrupoPasados) {
                    $pastGroupOpen = true;
                }
            @endphp
            @if($abrirGrupoPasados)
                <div id="cal-past-group" class="cal-past-group {{ $pastGroupExpandidoIni ? 'is-expanded' : '' }}">
                    <button type="button"
                            id="cal-past-toggle"
                            class="cal-past-toggle"
                            aria-controls="cal-past-days"
                            aria-expanded="{{ $pastGroupExpandidoIni ? 'true' : 'false' }}"
                            title="Mostrar u ocultar días anteriores ({{ $totalPasadas }} {{ $totalPasadas === 1 ? 'cita' : 'citas' }})">
                        <span class="cal-past-toggle-inner">
                            <i class="bi bi-chevron-down past-chevron"></i>
                            <span>{{ $pastLabel }}</span>
                            <span class="cal-past-count">({{ $totalPasadas }})</span>
                        </span>
                    </button>
                    <div id="cal-past-days" class="cal-past-days">
            @endif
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
                        @if($puedeAgendar && !$d['es_pasado'])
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
                                    <span class="hora"><i class="bi bi-clock"></i>{{ \Carbon\Carbon::parse($c->hora_inicio)->format('H:i') }}</span>
                                    <span class="cal-estado-tag {{ $c->estado }}">{{ $c->estado_label }}</span>
                                </div>
                                <span class="cliente">{{ $c->cliente?->nombre_completo ?? '—' }}</span>
                                <div>{!! $c->etiquetas !!}</div>
                                @if($servTxt)
                                    <div class="servicio">{{ $servTxt }}</div>
                                @endif
                                @if($c->cabina)
                                    <div class="suc-row">
                                        @php $sc = $c->cabina->color ?: '#7a3d5e'; @endphp
                                        <span class="badge-sucursal" style="--suc-color: {{ $sc }}; --suc-bg: {{ $tintHex($sc, 0.24) }}">
                                            <i class="bi bi-building-fill" style="color:{{ $sc }}"></i>
                                            {{ $c->cabina->nombre }}
                                        </span>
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
            @if($pastGroupOpen && $d['es_pasado'])
                @php $pastCountRendered++; @endphp
                @if($pastCountRendered === $diasPasadosSemana->count())
                    </div>
                </div>
                    @php $pastGroupOpen = false; @endphp
                @endif
            @endif
        @endforeach
    </div>
    <div id="cal-scroll-spacer" aria-hidden="true"></div>
</div>
<div class="cal-fab-group" aria-label="Acciones rápidas de la agenda">
    <button type="button"
            id="cal-collapse-all-btn"
            class="cal-fab-btn cal-fab-collapse"
            aria-label="Plegar todos los días abiertos"
            title="Plegar todos los días">
        <i class="bi bi-chevron-bar-contract"></i>
        <span>Plegar</span>
    </button>
    <button type="button"
            id="cal-scroll-top-btn"
            class="cal-fab-btn"
            aria-label="Volver al encabezado de la agenda"
            title="Volver arriba">
        <i class="bi bi-arrow-up"></i>
        <span>Arriba</span>
    </button>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const isMobile = () => window.matchMedia('(max-width: 992px)').matches;
    const topbar = document.querySelector('.spa-topbar');
    const cardHeader = document.querySelector('.spa-card-header');
    const dayNav = document.getElementById('cal-day-nav');
    const navPlaceholder = document.getElementById('cal-day-nav-placeholder');
    const scrollSpacer = document.getElementById('cal-scroll-spacer');
    const scrollTopBtn = document.getElementById('cal-scroll-top-btn');
    const collapseAllBtn = document.getElementById('cal-collapse-all-btn');
    const pastGroup = document.getElementById('cal-past-group');
    const pastToggle = document.getElementById('cal-past-toggle');
    const navPills = document.querySelectorAll('.cal-nav-pill[data-target-day]');
    const allDays = document.querySelectorAll('.cal-day');

    const setPastExpanded = (expanded) => {
        if (!pastGroup || !pastToggle) return;
        pastGroup.classList.toggle('is-expanded', expanded);
        pastToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    };

    if (pastToggle) {
        pastToggle.addEventListener('click', () => {
            setPastExpanded(!pastGroup.classList.contains('is-expanded'));
            setTimeout(syncStickyNav, 50);
        });
    }

    const MIN_DIAS_PARA_PLEGAR = 3;

    const syncCollapseAllBtn = () => {
        if (!collapseAllBtn) return;
        const abiertos = isMobile() ? document.querySelectorAll('.cal-day.is-open').length : 0;
        const mostrar = abiertos >= MIN_DIAS_PARA_PLEGAR;
        collapseAllBtn.classList.toggle('is-visible', mostrar);
        const label = collapseAllBtn.querySelector('span');
        if (label) {
            label.textContent = mostrar ? `Plegar (${abiertos})` : 'Plegar';
        }
        collapseAllBtn.setAttribute('title', mostrar ? `Plegar los ${abiertos} días abiertos` : 'Plegar todos los días');
    };

    const syncScrollTopBtn = () => {
        if (!scrollTopBtn) return;
        const topbarBottom = topbar ? Math.max(0, Math.round(topbar.getBoundingClientRect().bottom)) : 0;
        const headerOculto = cardHeader
            ? cardHeader.getBoundingClientRect().bottom < topbarBottom
            : window.scrollY > 220;
        scrollTopBtn.classList.toggle('is-visible', headerOculto && window.scrollY > 100);
    };

    if (scrollTopBtn) {
        scrollTopBtn.addEventListener('click', () => {
            if (scrollSpacer) scrollSpacer.style.height = '0px';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    if (collapseAllBtn) {
        collapseAllBtn.addEventListener('click', () => {
            allDays.forEach((d) => d.classList.remove('is-open', 'is-selected'));
            setPastExpanded(false);
            navPills.forEach((p) => {
                p.classList.remove('is-target');
                p.setAttribute('aria-expanded', 'false');
            });
            if (scrollSpacer) scrollSpacer.style.height = '0px';
            syncCollapseAllBtn();
            const topbarBottom = topbar ? Math.max(0, Math.round(topbar.getBoundingClientRect().bottom)) : 0;
            const headerOculto = cardHeader
                ? cardHeader.getBoundingClientRect().bottom < topbarBottom
                : window.scrollY > 100;
            if (headerOculto) {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
            setTimeout(syncStickyNav, 50);
        });
    }

    // Fijar cal-day-nav pegada exactamente debajo del header manteniendo su ancho/posición exactos
    const syncStickyNav = () => {
        syncScrollTopBtn();
        syncCollapseAllBtn();
        if (!dayNav || !navPlaceholder) return;
        if (!isMobile()) {
            dayNav.classList.remove('is-fixed');
            dayNav.style.top = '';
            dayNav.style.left = '';
            dayNav.style.width = '';
            navPlaceholder.style.height = '0px';
            navPlaceholder.style.marginLeft = '';
            navPlaceholder.style.marginRight = '';
            navPlaceholder.style.marginBottom = '';
            if (scrollSpacer) scrollSpacer.style.height = '0px';
            return;
        }
        const topbarBottom = topbar ? Math.max(0, Math.round(topbar.getBoundingClientRect().bottom)) : 0;
        const anchorEl = dayNav.classList.contains('is-fixed') ? navPlaceholder : dayNav;
        const rect = anchorEl.getBoundingClientRect();

        if (rect.top <= topbarBottom) {
            if (!dayNav.classList.contains('is-fixed')) {
                const navRect = dayNav.getBoundingClientRect();
                const cs = getComputedStyle(dayNav);
                navPlaceholder.style.height = Math.round(navRect.height) + 'px';
                navPlaceholder.style.marginLeft = cs.marginLeft;
                navPlaceholder.style.marginRight = cs.marginRight;
                navPlaceholder.style.marginBottom = cs.marginBottom;
                dayNav.classList.add('is-fixed');
            }
            const pRect = navPlaceholder.getBoundingClientRect();
            dayNav.style.top = topbarBottom + 'px';
            dayNav.style.left = pRect.left + 'px';
            dayNav.style.width = pRect.width + 'px';
        } else {
            if (dayNav.classList.contains('is-fixed')) {
                dayNav.classList.remove('is-fixed');
                dayNav.style.top = '';
                dayNav.style.left = '';
                dayNav.style.width = '';
                navPlaceholder.style.height = '0px';
                navPlaceholder.style.marginLeft = '';
                navPlaceholder.style.marginRight = '';
                navPlaceholder.style.marginBottom = '';
            }
        }
    };

    window.addEventListener('scroll', syncStickyNav, { passive: true });
    window.addEventListener('resize', syncStickyNav, { passive: true });
    syncStickyNav();

    // Filtros desplegables
    document.querySelectorAll('[data-filtros-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const body = document.getElementById(btn.getAttribute('data-filtros-toggle'));
            if (!body) return;
            const abierto = body.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', abierto ? 'true' : 'false');
            setTimeout(syncStickyNav, 0);
        });
    });

    const syncSpacerAndScroll = (targetEl, behavior = 'smooth') => {
        if (!scrollSpacer || !targetEl || !isMobile()) return;
        const topbarHeight = topbar ? Math.round(topbar.getBoundingClientRect().height) : 0;
        const navHeight = dayNav ? Math.round(dayNav.getBoundingClientRect().height) : 0;
        const stickyOffset = topbarHeight + navHeight;

        const targetDocTop = targetEl.getBoundingClientRect().top + window.scrollY;
        const desiredScrollY = Math.max(0, Math.round(targetDocTop - stickyOffset));

        // Altura máxima actual sin contar el spacer
        const currentSpacer = parseFloat(scrollSpacer.style.height) || 0;
        const docHeightWithoutSpacer = document.documentElement.scrollHeight - currentSpacer;
        const maxScrollWithoutSpacer = Math.max(0, docHeightWithoutSpacer - window.innerHeight);

        const neededSpacer = desiredScrollY > maxScrollWithoutSpacer
            ? Math.ceil(desiredScrollY - maxScrollWithoutSpacer)
            : 0;

        scrollSpacer.style.height = neededSpacer + 'px';

        // Actualizar fijado de cal-day-nav y desplazar justo para apegar el día debajo de cal-day-nav
        window.scrollTo({ top: desiredScrollY, behavior });
    };

    const syncPillState = (dayId, isOpen) => {
        const pill = document.querySelector(`.cal-nav-pill[data-target-day="${dayId}"]`);
        const dayEl = document.getElementById(dayId);
        if (!pill) return;
        pill.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        if (!isOpen) {
            pill.classList.remove('is-target');
            if (dayEl) dayEl.classList.remove('is-selected');
        }
    };

    // Plegar / desplegar días en móvil al tocar su encabezado
    document.querySelectorAll('[data-cal-toggle]').forEach((head) => {
        head.addEventListener('click', () => {
            if (!isMobile()) return;
            const dayId = head.getAttribute('data-cal-toggle');
            const dayEl = document.getElementById(dayId);
            if (!dayEl) return;
            const isOpen = dayEl.classList.toggle('is-open');
            syncPillState(dayId, isOpen);
            syncCollapseAllBtn();
        });
    });

    // Deslizar izquierda / derecha sobre cal-day-nav para cambiar de semana (conservando filtros activos)
    const swipeHint = document.getElementById('cal-swipe-hint');
    let suppressPillClick = false;

    if (dayNav) {
        const prevUrl = dayNav.getAttribute('data-prev-week-url');
        const nextUrl = dayNav.getAttribute('data-next-week-url');
        const SWIPE_THRESHOLD = 55;
        let startX = 0, startY = 0, lastDx = 0, isSwiping = false, isTracking = false, isNavigating = false;

        const resetSwipeUI = () => {
            dayNav.classList.remove('is-swiping');
            dayNav.style.transform = '';
            dayNav.style.opacity = '';
            if (swipeHint) swipeHint.classList.remove('show');
        };

        const showHint = (dx) => {
            if (!swipeHint) return;
            const navRect = dayNav.getBoundingClientRect();
            swipeHint.style.top = (Math.round(navRect.bottom) + 8) + 'px';
            if (dx < 0) {
                swipeHint.innerHTML = 'Semana siguiente <i class="bi bi-arrow-right"></i>';
            } else {
                swipeHint.innerHTML = '<i class="bi bi-arrow-left"></i> Semana anterior';
            }
            swipeHint.classList.add('show');
        };

        dayNav.addEventListener('touchstart', (e) => {
            if (isNavigating || !isMobile() || e.touches.length !== 1) return;
            startX = e.touches[0].clientX;
            startY = e.touches[0].clientY;
            lastDx = 0;
            isSwiping = false;
            isTracking = true;
        }, { passive: true });

        dayNav.addEventListener('touchmove', (e) => {
            if (!isTracking || isNavigating || e.touches.length !== 1) return;
            const dx = e.touches[0].clientX - startX;
            const dy = e.touches[0].clientY - startY;

            if (!isSwiping) {
                if (Math.abs(dx) > 12 && Math.abs(dx) > Math.abs(dy) * 1.3) {
                    isSwiping = true;
                    dayNav.classList.add('is-swiping');
                } else if (Math.abs(dy) > 12) {
                    isTracking = false;
                    return;
                } else {
                    return;
                }
            }

            lastDx = dx;
            const clamped = Math.max(-42, Math.min(42, dx * 0.35));
            dayNav.style.transform = `translateX(${clamped}px)`;
            dayNav.style.opacity = Math.abs(dx) >= SWIPE_THRESHOLD ? '0.88' : '0.96';
            showHint(dx);
        }, { passive: true });

        const finishSwipe = () => {
            if (!isTracking || isNavigating) return;
            isTracking = false;

            if (isSwiping && Math.abs(lastDx) >= SWIPE_THRESHOLD) {
                const targetUrl = lastDx < 0 ? nextUrl : prevUrl;
                suppressPillClick = true;
                setTimeout(() => { suppressPillClick = false; }, 350);

                if (targetUrl) {
                    isNavigating = true;
                    dayNav.classList.remove('is-swiping');
                    dayNav.style.transform = `translateX(${lastDx < 0 ? -50 : 50}px)`;
                    dayNav.style.opacity = '0.45';
                    setTimeout(() => { window.location.href = targetUrl; }, 90);
                    return;
                }
            } else if (isSwiping) {
                suppressPillClick = true;
                setTimeout(() => { suppressPillClick = false; }, 250);
            }

            isSwiping = false;
            resetSwipeUI();
        };

        dayNav.addEventListener('touchend', finishSwipe, { passive: true });
        dayNav.addEventListener('touchcancel', () => {
            isTracking = false;
            isSwiping = false;
            resetSwipeUI();
        }, { passive: true });
    }

    // Barra rápida de días en móvil:
    // - Primer click en un día: lo abre, resalta su área y lo apega debajo de cal-day-nav (incluso sáb/dom).
    // - Repetir click en el mismo día activo y abierto: lo cierra, quita el resaltado y contrae el espacio extra.
    navPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            if (suppressPillClick) return;
            const targetId = pill.getAttribute('data-target-day');
            const targetEl = document.getElementById(targetId);
            if (!targetEl) return;

            const yaActivoYAbierto = pill.classList.contains('is-target') && targetEl.classList.contains('is-open');

            if (yaActivoYAbierto) {
                targetEl.classList.remove('is-open', 'is-selected');
                pill.classList.remove('is-target');
                pill.setAttribute('aria-expanded', 'false');
                if (scrollSpacer) scrollSpacer.style.height = '0px';
                syncCollapseAllBtn();
                setTimeout(syncStickyNav, 0);
                return;
            }

            if (pastGroup && pastGroup.contains(targetEl) && !pastGroup.classList.contains('is-expanded')) {
                setPastExpanded(true);
            }
            targetEl.classList.add('is-open');
            navPills.forEach((p) => p.classList.remove('is-target'));
            allDays.forEach((d) => d.classList.remove('is-selected'));
            pill.classList.add('is-target');
            pill.setAttribute('aria-expanded', 'true');
            targetEl.classList.add('is-selected');

            syncSpacerAndScroll(targetEl);
            syncCollapseAllBtn();
            setTimeout(syncStickyNav, 50);
        });
    });
})();
</script>
@endpush
