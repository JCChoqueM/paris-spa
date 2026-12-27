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
</style>
@endpush

@section('contenido')
@php
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $puedeAgendar = auth()->user()?->tieneRol(['admin', 'recepcionista']) ?? false;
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
            'realizada'  => ['lbl' => 'Realizada',  'cls' => 'success',   'dot' => 'var(--spa-success)',   'desc' => 'Verde · Servicio atendido y completado.'],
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
            <div class="d-flex flex-wrap gap-1 align-items-center" style="font-size:.72rem">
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
        <div class="table-responsive">
            <table class="spa-table">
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
                        <td class="tabular-nums" style="white-space:nowrap">
                            {{ $c->fecha->format('d/m/Y') }}
                            @if($esHoy)<span class="badge-hoy">Hoy</span>@endif
                        </td>
                        <td class="tabular-nums" style="white-space:nowrap"><strong>{{ \Carbon\Carbon::parse($c->hora_inicio)->format('H:i') }}</strong></td>
                        <td><strong>{{ $c->cliente?->nombre_completo ?? '—' }}</strong></td>
                        <td>
                            <span class="lista-servicio" title="{{ $servTxt }}">{{ $servTxt ?: '—' }}</span>
                            @if($c->bono)
                                <span class="spa-badge mt-1" style="font-size:.64rem;padding:1px 6px" title="Bono {{ $c->bono->codigo }}"><i class="bi bi-gift-fill"></i> Bono</span>
                            @endif
                        </td>
                        <td class="text-center">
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
                        <td style="white-space:nowrap">
                            <span class="spa-badge {{ $c->estado_badge }}">{{ $c->estado_label }}</span>
                            @if($c->estado === 'realizada' && $c->profesional)
                                <div class="atendida-por d-block" title="Atendida por {{ $c->profesional->name }}">
                                    <i class="bi bi-person-check-fill"></i> {{ $c->profesional->name }}
                                </div>
                            @endif
                        </td>
                        <td class="text-end tabular-nums" style="white-space:nowrap"><strong>{{ $sim }} {{ number_format($c->total, 2) }}</strong></td>
                        <td class="text-end" style="white-space:nowrap">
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
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-filtros-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const body = document.getElementById(btn.getAttribute('data-filtros-toggle'));
        if (!body) return;
        const abierto = body.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', abierto ? 'true' : 'false');
    });
});
</script>
@endpush
