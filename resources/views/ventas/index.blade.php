@extends('layouts.app')
@section('titulo', 'Historial de ventas')

@section('contenido')
@php $sim = $configEmpresa?->simbolo_moneda ?? 'Bs'; @endphp

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="spa-stat success">
            <div class="icon"><i class="bi bi-cash-coin"></i></div>
            <div class="label">Total facturado</div>
            <div class="value">{{ $sim }} {{ number_format($totales['total'], 2) }}</div>
            <div class="meta">{{ $desde }} → {{ $hasta }}</div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="spa-stat info">
            <div class="icon"><i class="bi bi-receipt"></i></div>
            <div class="label">Ventas pagadas</div>
            <div class="value">{{ $totales['count'] }}</div>
            <div class="meta">en el período</div>
        </div>
    </div>
</div>

<div class="spa-card">
    <div class="spa-card-header">
        <div>
            <h3><i class="bi bi-receipt text-spa-primary"></i> Historial de ventas</h3>
            <small class="text-spa-muted">Tickets emitidos en el período seleccionado.</small>
        </div>
        <a href="{{ route('ventas.tpv') }}" class="btn btn-spa-primary"><i class="bi bi-cash-stack"></i> Ir al TPV</a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <label class="form-label">Desde</label>
            <div class="input-group spa-datepicker">
                <input type="text" class="form-control air-datepicker-input" readonly placeholder="dd/mm/aaaa" value="{{ $desde ? \Carbon\Carbon::parse($desde)->format('d/m/Y') : '' }}">
                <input type="hidden" name="desde" value="{{ $desde }}">
                <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
            </div>
        </div>
        <div class="col-md-4">
            <label class="form-label">Hasta</label>
            <div class="input-group spa-datepicker">
                <input type="text" class="form-control air-datepicker-input" readonly placeholder="dd/mm/aaaa" value="{{ $hasta ? \Carbon\Carbon::parse($hasta)->format('d/m/Y') : '' }}">
                <input type="hidden" name="hasta" value="{{ $hasta }}">
                <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
            </div>
        </div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-spa-secondary btn-block"><i class="bi bi-search"></i> Filtrar</button></div>
    </form>

    @if($ventas->isEmpty())
        <div class="text-center py-4 text-spa-muted"><i class="bi bi-receipt" style="font-size:2.5rem;opacity:.4"></i><p>Sin ventas en este período.</p></div>
    @else
        <div class="spa-search-box mb-3" style="max-width:340px">
            <i class="bi bi-search spa-search-ico"></i>
            <input type="text" class="form-control form-control-sm" placeholder="Buscar en esta página (ticket, cliente, método)..."
                   data-spa-quick-search="#tabla-ventas tbody tr" data-spa-clear="#clear-ventas-q" data-spa-empty="#ventas-q-empty">
            <button type="button" id="clear-ventas-q" class="spa-search-clear d-none" aria-label="Limpiar búsqueda"><i class="bi bi-x-lg"></i></button>
        </div>
        <div id="ventas-q-empty" class="text-center py-3 text-spa-muted d-none">Sin coincidencias en esta página.</div>
        <div class="table-responsive table-cards-wrap">
            <table class="spa-table table-cards-mobile" id="tabla-ventas">
                <thead><tr><th>Número</th><th>Fecha</th><th>Sucursal</th><th>Cliente</th><th>Cajero</th><th>Método</th><th>Total</th><th>Estado</th><th class="text-end">Ver</th></tr></thead>
                <tbody>
                @foreach($ventas as $v)
                    <tr data-search="{{ $v->numero }} {{ $v->cliente?->nombre_completo ?? 'cliente eventual' }} {{ $v->cabina?->nombre ?? '' }} {{ $v->user?->name ?? '' }} {{ $v->metodo_label }} {{ $v->estado }}">
                        <td class="tc-head"><strong><code>{{ $v->numero }}</code></strong></td>
                        <td data-label="Fecha">{{ $v->fecha->format('d/m/Y H:i') }}</td>
                        <td data-label="Sucursal">
                            @if($v->cabina)
                                <span class="spa-branch-pill" style="--branch-color: {{ $v->cabina->color ?: '#7a3d5e' }}">
                                    <span class="spa-branch-dot"></span>{{ $v->cabina->nombre }}
                                </span>
                            @else
                                <small class="text-spa-muted">—</small>
                            @endif
                        </td>
                        <td data-label="Cliente">{{ $v->cliente?->nombre_completo ?? '— Cliente eventual —' }}</td>
                        <td data-label="Cajero"><small>{{ $v->user?->name ?? '—' }}</small></td>
                        <td data-label="Método">
                            <span class="spa-badge">{{ $v->metodo_label }}</span>
                            @if($v->metodo_otro_detalle)
                                <small class="text-spa-muted d-block" style="font-size:.7rem">{{ $v->metodo_otro_detalle }}</small>
                            @endif
                        </td>
                        <td data-label="Total"><strong>{{ $sim }} {{ number_format($v->total, 2) }}</strong></td>
                        <td data-label="Estado">
                            @if($v->estado === 'pagada')<span class="spa-badge success">Pagada</span>
                            @elseif($v->estado === 'anulada')<span class="spa-badge danger">Anulada</span>
                            @else<span class="spa-badge warning">Pendiente</span>@endif
                        </td>
                        <td class="text-end tc-actions">
                            <a href="{{ route('ventas.show', $v) }}" class="btn btn-sm" style="background:var(--spa-info);color:#fff" title="Ver ticket"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $ventas->links() }}</div>
    @endif
</div>
@endsection
