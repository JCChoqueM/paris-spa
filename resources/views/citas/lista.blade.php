@extends('layouts.app')
@section('titulo', 'Lista de citas')

@push('styles')
<style>
    .fila-pasada td {
        background: #efedf1 !important;
        color: #5f5965;
    }
    .fila-pasada:hover td {
        background: #e7e4ea !important;
        color: #3f3a45;
    }
    .fila-hoy td {
        background: linear-gradient(90deg, rgba(163, 88, 128, .15) 0%, rgba(243, 224, 235, .42) 100%) !important;
    }
    .fila-hoy td:first-child {
        font-weight: 700;
        color: var(--spa-primary-darker);
    }
    .fila-hoy:hover td {
        background: linear-gradient(90deg, rgba(163, 88, 128, .22) 0%, rgba(243, 224, 235, .60) 100%) !important;
    }
    tr.estado-pendiente td:first-child  { border-left: 6px solid var(--spa-warning) !important; }
    tr.estado-confirmada td:first-child { border-left: 6px solid var(--spa-info) !important; }
    tr.estado-realizada td:first-child  { border-left: 6px solid var(--spa-success) !important; }
    tr.estado-cancelada td:first-child  { border-left: 6px solid var(--spa-danger) !important; }
    tr.estado-no_show td:first-child    { border-left: 6px solid var(--spa-noshow) !important; }
    tr.fila-pasada td:first-child       { border-left: 6px solid #a8a2ae !important; }

    .lista-servicio {
        display: block;
        font-size: .84rem;
        color: var(--spa-muted);
        white-space: normal;
        overflow-wrap: break-word;
        line-height: 1.3;
    }
    .atendida-por {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: .7rem;
        font-weight: 600;
        color: #155d2c;
        margin-top: 3px;
        white-space: normal;
    }
    tr.fila-pasada .atendida-por { color: #494350; }
    .lista-empty {
        text-align: center;
        padding: 3rem 1rem;
        color: var(--spa-muted);
        border: 1.5px dashed var(--spa-border-soft);
        border-radius: 12px;
        background: var(--spa-surface-tint);
    }
    .lista-empty i { font-size: 2.5rem; opacity: .45; }

    /* En móvil y tablet: convertir cada fila en tarjeta compacta para eliminar el scroll horizontal */
    @media (max-width: 992px) {
        .lista-table-wrap {
            overflow-x: visible;
        }
        .lista-table {
            display: block;
            border-collapse: separate;
            border-spacing: 0;
        }
        .lista-table thead {
            display: none;
        }
        .lista-table tbody {
            display: flex;
            flex-direction: column;
            gap: .65rem;
        }
        .lista-table tr {
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            grid-template-areas:
                "fecha    hora     estado"
                "cliente  cliente  cliente"
                "servicio servicio servicio"
                "sucursal total    acciones";
            align-items: center;
            column-gap: .55rem;
            row-gap: .28rem;
            padding: .7rem .78rem;
            border: 1px solid var(--spa-border-soft);
            border-left: 5px solid var(--spa-primary);
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 2px 6px rgba(46, 28, 51, .06);
            transition: transform .12s ease, box-shadow .14s ease;
        }
        .lista-table tr:active {
            transform: scale(.992);
        }
        .lista-table tr.estado-pendiente  { border-left-color: var(--spa-warning); }
        .lista-table tr.estado-confirmada { border-left-color: var(--spa-info); }
        .lista-table tr.estado-realizada  { border-left-color: var(--spa-success); }
        .lista-table tr.estado-cancelada  { border-left-color: var(--spa-danger); }
        .lista-table tr.estado-no_show    { border-left-color: var(--spa-noshow); }
        .lista-table tr.fila-pasada {
            border-left-color: #a8a2ae;
            border-top-color: #d6d1dc;
            border-right-color: #d6d1dc;
            border-bottom-color: #d6d1dc;
            background: #efedf1;
            color: #5f5965;
            box-shadow: none;
        }
        .lista-table tr.fila-hoy {
            border-top-color: rgba(163, 88, 128, .45);
            border-right-color: rgba(163, 88, 128, .45);
            border-bottom-color: rgba(163, 88, 128, .45);
            background: linear-gradient(180deg, rgba(163, 88, 128, .12) 0%, rgba(248, 236, 243, .55) 100%);
            box-shadow: 0 3px 10px rgba(122, 61, 94, .12);
        }
        .lista-table tr td {
            display: block;
            border: 0 !important;
            padding: 0 !important;
            background: transparent !important;
            text-align: left !important;
            white-space: normal !important;
            min-width: 0;
        }
        .lista-table tr.fila-hoy td:first-child {
            font-weight: 700;
            color: var(--spa-primary-darker);
        }
        .lista-table td.c-fecha {
            grid-area: fecha;
            font-size: .78rem;
            font-weight: 600;
            color: var(--spa-muted);
            white-space: nowrap !important;
        }
        .lista-table td.c-hora {
            grid-area: hora;
            font-size: .86rem;
            color: var(--spa-secondary);
            white-space: nowrap !important;
        }
        .lista-table td.c-estado {
            grid-area: estado;
            justify-self: end;
            text-align: right !important;
            align-self: start;
        }
        .lista-table td.c-estado .atendida-por {
            text-align: right;
            font-size: .68rem;
        }
        .lista-table td.c-cliente {
            grid-area: cliente;
            font-size: .95rem;
            line-height: 1.25;
            margin-top: .12rem;
            color: var(--spa-text);
            overflow-wrap: break-word;
        }
        .lista-table td.c-servicio {
            grid-area: servicio;
            padding-bottom: .42rem !important;
            border-bottom: 1px dashed rgba(164, 133, 152, .35) !important;
        }
        .lista-table td.c-sucursal {
            grid-area: sucursal;
            padding-top: .18rem !important;
            justify-self: start;
        }
        .lista-table td.c-sucursal .badge-sucursal-lg {
            font-size: .73rem;
            padding: 2px 8px;
        }
        .lista-table td.c-total {
            grid-area: total;
            padding-top: .18rem !important;
            justify-self: end;
            text-align: right !important;
            font-size: .9rem;
            color: var(--spa-secondary);
            white-space: nowrap !important;
        }
        .lista-table td.c-acciones {
            grid-area: acciones;
            padding-top: .18rem !important;
            justify-self: end;
            display: flex;
            align-items: center;
            gap: .35rem;
            white-space: nowrap !important;
        }
        .lista-table td.c-acciones .btn {
            width: 34px;
            height: 34px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .lista-table tr.fila-pasada td.c-cliente,
        .lista-table tr.fila-pasada td.c-hora,
        .lista-table tr.fila-pasada td.c-total {
            color: #494350;
        }
    }
    @media (max-width: 440px) {
        .lista-table tr {
            grid-template-columns: minmax(0, 1fr) auto;
            grid-template-areas:
                "fecha    estado"
                "hora     estado"
                "cliente  cliente"
                "servicio servicio"
                "sucursal sucursal"
                "total    acciones";
        }
        .lista-table td.c-hora {
            font-size: .82rem;
        }
        .lista-table td.c-total {
            justify-self: start;
            text-align: left !important;
        }
    }
</style>
@endpush

@section('contenido')
@php
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $puedeAgendar = auth()->user()?->tieneRol(['admin', 'recepcionista', 'profesional']) ?? false;
    $tintHex = function (?string $hex, float $mix = 0.24): string {
        $h = ltrim((string) ($hex ?: '#7a3d5e'), '#');
        if (strlen($h) !== 6) return '#f3e8ef';
        $r = (int) round(hexdec(substr($h, 0, 2)) * $mix + 255 * (1 - $mix));
        $g = (int) round(hexdec(substr($h, 2, 2)) * $mix + 255 * (1 - $mix));
        $b = (int) round(hexdec(substr($h, 4, 2)) * $mix + 255 * (1 - $mix));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    };
@endphp

<div class="spa-card">
    <div class="spa-card-header flex-wrap gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h3><i class="bi bi-list-check text-spa-primary"></i> Lista de citas</h3>
                <span class="cita-count-chip">{{ $citas->total() }} {{ $citas->total() === 1 ? 'cita' : 'citas' }}</span>
            </div>
            <small class="text-spa-muted">Vista cronológica de todas las citas registradas.</small>
        </div>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <div class="vista-toggle" role="tablist" aria-label="Cambiar vista">
                <a href="{{ route('citas.index', $queryBase) }}"><i class="bi bi-calendar-week"></i> Calendario</a>
                <a href="{{ route('citas.lista', $queryBase) }}" class="active"><i class="bi bi-list-ul"></i> Lista</a>
            </div>
            <a href="{{ route('clientes.create', ['volver_a' => 'citas.lista']) }}" class="btn btn-spa-secondary"><i class="bi bi-person-plus"></i> Nuevo cliente</a>
            <a href="{{ request()->fullUrlWithQuery(['canceladas' => request()->boolean('canceladas') ? 0 : 1]) }}" class="btn btn-spa-secondary"><i class="bi {{ request()->boolean('canceladas') ? 'bi-check-square' : 'bi-square' }}"></i> Mostrar canceladas</a>
            @if($puedeAgendar)
                <a href="{{ route('citas.create') }}" class="btn btn-spa-primary"><i class="bi bi-plus-lg"></i> Nueva cita</a>
            @endif
        </div>
    </div>

    {{-- Panel desplegable de filtros --}}
    @php
        $cantFiltrosActivos = ($filtros['q'] !== '' ? 1 : 0)
            + ($filtros['estado'] !== '' ? 1 : 0)
            + ($filtros['cabina_id'] !== '' ? 1 : 0);
        $baseEstado = array_diff_key($queryBase, ['estado' => 1]);
        $baseSucursal = array_diff_key($queryBase, ['cabina_id' => 1]);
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
            <form method="GET" action="{{ route('citas.lista') }}" class="agenda-search-group" style="max-width:360px">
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
                        <a href="{{ route('citas.lista', array_diff_key($queryBase, ['q' => 1])) }}" class="spa-search-clear text-decoration-none" title="Limpiar búsqueda" aria-label="Limpiar búsqueda"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
                <button type="submit" class="btn btn-spa-secondary btn-sm agenda-search-btn">Buscar</button>
            </form>

            <div class="agenda-toolbar-right">
                @if($hayFiltros)
                    <a href="{{ route('citas.lista') }}" class="btn btn-outline-secondary btn-sm agenda-search-btn" style="padding:0 .65rem;display:inline-flex;align-items:center;gap:4px" title="Limpiar todos los filtros">
                        <i class="bi bi-x-lg"></i> <span class="d-none d-sm-inline">Limpiar</span>
                    </a>
                @endif
                <button type="button"
                        class="btn-filtros-toggle {{ $cantFiltrosActivos > 0 ? 'is-active' : '' }}"
                        data-filtros-toggle="lista-filtros-body"
                        aria-controls="lista-filtros-body"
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

        @if($filtros['estado'] !== '' || $filtros['cabina_id'] !== '')
            <div class="agenda-active-filters">
                <span class="agenda-active-filters-label">Filtros activos:</span>
                @if($filtros['estado'] !== '' && isset($estadosFiltro[$filtros['estado']]))
                    @php $estAct = $estadosFiltro[$filtros['estado']]; @endphp
                    <a href="{{ route('citas.lista', $baseEstado) }}" class="estado-pill {{ $estAct['cls'] }} active" title="Quitar filtro de estado">
                        {{ $estAct['lbl'] }} <i class="bi bi-x"></i>
                    </a>
                @endif
                @if($filtros['cabina_id'] !== '')
                    @php $cabAct = $cabinas->firstWhere('id', (int) $filtros['cabina_id']); @endphp
                    @if($cabAct)
                        <a href="{{ route('citas.lista', $baseSucursal) }}" class="estado-pill secondary" title="Quitar filtro de sucursal">
                            <i class="bi bi-building-fill" style="color:{{ $cabAct->color ?: '#7a3d5e' }}"></i> {{ $cabAct->nombre }} <i class="bi bi-x"></i>
                        </a>
                    @endif
                @endif
            </div>
        @endif

        <div id="lista-filtros-body" class="agenda-filtros-body">
            <div class="agenda-filters-row">
                <div class="agenda-row-group">
                    <span class="agenda-row-label"><i class="bi bi-tag-fill"></i> Estado:</span>
                    @foreach($estadosFiltro as $k => $info)
                        @php
                            $activo = $filtros['estado'] === $k;
                            $paramsEst = $k === '' ? $baseEstado : array_merge($baseEstado, ['estado' => $k]);
                        @endphp
                        <a href="{{ route('citas.lista', $paramsEst) }}"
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
                    <a href="{{ route('citas.lista', $baseSucursal) }}"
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
                        <a href="{{ route('citas.lista', array_merge($baseSucursal, ['cabina_id' => $cab->id])) }}"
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

    @if($citas->isEmpty())
        <div class="lista-empty">
            <i class="bi bi-calendar-x"></i>
            <p class="mt-2 mb-3">{{ $hayFiltros ? 'No se encontraron citas con los filtros seleccionados.' : 'Aún no hay citas registradas.' }}</p>
            @if($hayFiltros)
                <a href="{{ route('citas.lista') }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i> Quitar filtros</a>
            @elseif($puedeAgendar)
                <a href="{{ route('citas.create') }}" class="btn btn-spa-primary btn-sm"><i class="bi bi-plus-lg"></i> Crear primera cita</a>
            @endif
        </div>
    @else
        <div class="table-responsive lista-table-wrap">
            <table class="spa-table lista-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>Cliente</th>
                        <th>Servicio</th>
                        <th class="text-center">Sucursal</th>
                        <th>Estado</th>
                        <th class="text-end">Total</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($citas as $c)
                    @php
                        $esHoy = $c->fecha->isToday();
                        $esPasada = $c->fecha->copy()->startOfDay()->lt(\Carbon\Carbon::today());
                        $servTxt = $c->servicios->pluck('descripcion')->join(', ');
                        $clasesFila = trim(implode(' ', array_filter([
                            'estado-' . $c->estado,
                            $esHoy ? 'fila-hoy' : ($esPasada ? 'fila-pasada' : ''),
                        ])));
                    @endphp
                    <tr class="{{ $clasesFila }}">
                        <td class="c-fecha tabular-nums" style="white-space:nowrap">
                            {{ $c->fecha->format('d/m/Y') }}
                            @if($esHoy)<span class="badge-hoy">Hoy</span>@endif
                        </td>
                        <td class="c-hora tabular-nums" style="white-space:nowrap"><strong>{{ \Carbon\Carbon::parse($c->hora_inicio)->format('H:i') }}</strong></td>
                        <td class="c-cliente"><strong>{{ $c->cliente?->nombre_completo ?? '—' }}</strong></td>
                        <td class="c-servicio">
                            <span class="lista-servicio" title="{{ $servTxt }}">{{ $servTxt ?: '—' }}</span>
                        </td>
                        <td class="c-sucursal text-center">
                            @if($c->cabina)
                                @php $sc = $c->cabina->color ?: '#7a3d5e'; @endphp
                                <span class="badge-sucursal badge-sucursal-lg" style="--suc-color: {{ $sc }}; --suc-bg: {{ $tintHex($sc, 0.24) }}">
                                    <i class="bi bi-building-fill" style="color:{{ $sc }}"></i>
                                    {{ $c->cabina->nombre }}
                                </span>
                            @else
                                <small class="text-spa-muted">—</small>
                            @endif
                        </td>
                        <td class="c-estado" style="white-space:nowrap">
                            <span class="spa-badge {{ $c->estado_badge }}">{{ $c->estado_label }}</span> {!! $c->etiquetas !!}
                            @if($c->estado === 'realizada' && $c->profesional)
                                <div class="atendida-por d-block" title="Atendida por {{ $c->profesional->name }}">
                                    <i class="bi bi-person-check-fill"></i> {{ $c->profesional->name }}
                                </div>
                            @endif
                        </td>
                        <td class="c-total text-end tabular-nums" style="white-space:nowrap"><strong>{{ $sim }} {{ number_format($c->total, 2) }}</strong></td>
                        <td class="c-acciones text-end" style="white-space:nowrap">
                            <a href="{{ route('citas.show', $c) }}" class="btn btn-sm" style="background:var(--spa-info);color:#fff" title="Ver detalle"><i class="bi bi-eye"></i></a>
                            @if($puedeAgendar)
                                <a href="{{ route('citas.edit', $c) }}" class="btn btn-spa-secondary btn-sm" title="Editar cita"><i class="bi bi-pencil"></i></a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-spa-muted tabular-nums">
                Mostrando {{ $citas->firstItem() }}–{{ $citas->lastItem() }} de {{ $citas->total() }}
            </small>
            <div>{{ $citas->links() }}</div>
        </div>
    @endif
</div>
<div class="cal-fab-group" aria-label="Acciones rápidas de la lista de citas">
    <button type="button"
            id="cal-scroll-top-btn"
            class="cal-fab-btn"
            aria-label="Volver al encabezado de la lista"
            title="Volver arriba">
        <i class="bi bi-arrow-up"></i>
        <span>Arriba</span>
    </button>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const topbar = document.querySelector('.spa-topbar');
    const cardHeader = document.querySelector('.spa-card-header');
    const scrollTopBtn = document.getElementById('cal-scroll-top-btn');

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
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    window.addEventListener('scroll', syncScrollTopBtn, { passive: true });
    window.addEventListener('resize', syncScrollTopBtn, { passive: true });
    syncScrollTopBtn();

    document.querySelectorAll('[data-filtros-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const body = document.getElementById(btn.getAttribute('data-filtros-toggle'));
            if (!body) return;
            const abierto = body.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', abierto ? 'true' : 'false');
            setTimeout(syncScrollTopBtn, 0);
        });
    });
})();
</script>
@endpush
