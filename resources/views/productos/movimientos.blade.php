@extends('layouts.app')
@section('titulo', 'Movimientos de stock')

@push('styles')
<style>
    .mov-filter-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: .34rem .78rem;
        border-radius: 999px;
        border: 1px solid #d7c3cf;
        background: #fff;
        color: var(--spa-secondary);
        font-size: .78rem;
        font-weight: 600;
        text-decoration: none;
        transition: all .13s ease;
    }
    .mov-filter-chip:hover { border-color: var(--spa-primary-dark); color: var(--spa-primary-darker); }
    .mov-filter-chip.active {
        background: var(--spa-secondary);
        border-color: var(--spa-secondary);
        color: #fff;
    }
    .mov-filter-chip .cnt {
        font-size: .7rem;
        font-weight: 700;
        padding: 0 6px;
        border-radius: 999px;
        background: rgba(0, 0, 0, .07);
        font-variant-numeric: tabular-nums;
    }
    .mov-filter-chip.active .cnt { background: rgba(255, 255, 255, .22); color: #fff; }
    .mov-qty {
        font-weight: 800;
        font-variant-numeric: tabular-nums;
    }
    .mov-qty.entrada  { color: #155d2c; }
    .mov-qty.salida   { color: #841c1d; }
    .mov-qty.ajuste   { color: #8a4b00; }
    .mov-qty.traspaso { color: #13497d; }
</style>
@endpush

@section('contenido')
@php $totalMovs = array_sum($resumenTipos); @endphp
<div class="spa-card">
    <div class="spa-card-header flex-wrap gap-2">
        <div>
            <h3><i class="bi bi-clock-history text-spa-primary"></i> Movimientos · {{ $producto->nombre }}</h3>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                <small class="text-spa-muted">Stock total: <strong>{{ $producto->stock_actual }} {{ $producto->unidad }}</strong></small>
                @foreach($sucursales as $s)
                    @php
                        $row = $producto->stocks->firstWhere('cabina_id', $s->id);
                        $qty = (int) ($row?->stock_actual ?? 0);
                        $min = ($row && $row->stock_minimo !== null) ? (int) $row->stock_minimo : (int) $producto->stock_minimo;
                        $sc = $s->color ?: '#7a3d5e';
                    @endphp
                    <span class="spa-branch-pill" style="--branch-color: {{ $sc }}; font-size:.72rem">
                        <span class="spa-branch-dot"></span>
                        {{ $s->nombre }}: <strong class="{{ $qty <= 0 ? 'text-danger' : ($qty <= $min ? 'text-warning' : 'text-success') }} tabular-nums">{{ $qty }}</strong>
                    </span>
                @endforeach
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('productos.edit', $producto) }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-pencil"></i> Editar</a>
            <a href="{{ route('productos.index') }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('productos.movimientos', $producto) }}" class="mov-filter-chip {{ $tipo === '' ? 'active' : '' }}">
            Todos <span class="cnt">{{ $totalMovs }}</span>
        </a>
        <a href="{{ route('productos.movimientos', [$producto, 'tipo' => 'entrada']) }}" class="mov-filter-chip {{ $tipo === 'entrada' ? 'active' : '' }}">
            <i class="bi bi-arrow-down-circle"></i> Entradas <span class="cnt">{{ $resumenTipos['entrada'] }}</span>
        </a>
        <a href="{{ route('productos.movimientos', [$producto, 'tipo' => 'salida']) }}" class="mov-filter-chip {{ $tipo === 'salida' ? 'active' : '' }}">
            <i class="bi bi-arrow-up-circle"></i> Salidas <span class="cnt">{{ $resumenTipos['salida'] }}</span>
        </a>
        <a href="{{ route('productos.movimientos', [$producto, 'tipo' => 'ajuste']) }}" class="mov-filter-chip {{ $tipo === 'ajuste' ? 'active' : '' }}">
            <i class="bi bi-sliders"></i> Ajustes <span class="cnt">{{ $resumenTipos['ajuste'] }}</span>
        </a>
        <a href="{{ route('productos.movimientos', [$producto, 'tipo' => 'traspaso']) }}" class="mov-filter-chip {{ $tipo === 'traspaso' ? 'active' : '' }}">
            <i class="bi bi-arrow-left-right"></i> Traspasos <span class="cnt">{{ $resumenTipos['traspaso'] }}</span>
        </a>
    </div>

    @if($movimientos->isEmpty())
        <div class="text-center py-5 text-spa-muted">
            <i class="bi bi-clock" style="font-size:2.6rem;opacity:.35"></i>
            <p class="mt-2 mb-0">Sin movimientos{{ $tipo ? ' de este tipo' : '' }}.</p>
        </div>
    @else
        <div class="table-responsive table-cards-wrap">
            <table class="spa-table table-cards-mobile">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Sucursal</th>
                        <th class="text-end">Cantidad</th>
                        <th>Cambio</th>
                        <th>Motivo</th>
                        <th>Usuario</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($movimientos as $m)
                    @php
                        $prefijo = match($m->tipo) {
                            'entrada'  => '+',
                            'salida'   => '−',
                            'traspaso' => '⇄ ',
                            default    => '= ',
                        };
                    @endphp
                    <tr>
                        <td class="tc-head">
                            <strong>{{ $m->created_at->format('d/m/Y') }}</strong>
                            <br><small class="text-spa-muted">{{ $m->created_at->format('H:i') }}</small>
                        </td>
                        <td data-label="Tipo">
                            @switch($m->tipo)
                                @case('entrada')<span class="spa-badge success"><i class="bi bi-arrow-down"></i> Entrada</span>@break
                                @case('salida')<span class="spa-badge danger"><i class="bi bi-arrow-up"></i> Salida</span>@break
                                @case('ajuste')<span class="spa-badge warning"><i class="bi bi-sliders"></i> Ajuste</span>@break
                                @case('traspaso')<span class="spa-badge info"><i class="bi bi-arrow-left-right"></i> Traspaso</span>@break
                            @endswitch
                        </td>
                        <td data-label="Sucursal">
                            @if($m->tipo === 'traspaso')
                                <small><strong>{{ $m->cabina?->nombre ?? '—' }}</strong> <i class="bi bi-arrow-right mx-1"></i> <strong>{{ $m->cabinaDestino?->nombre ?? '—' }}</strong></small>
                            @elseif($m->cabina)
                                <small>{{ $m->cabina->nombre }}</small>
                            @else
                                <small class="text-spa-muted">—</small>
                            @endif
                        </td>
                        <td data-label="Cantidad" class="text-md-end">
                            <span class="mov-qty {{ $m->tipo }}">{{ $prefijo }}{{ $m->cantidad }}</span>
                            <small class="text-spa-muted">{{ $producto->unidad }}</small>
                        </td>
                        <td data-label="Cambio">
                            <small class="tabular-nums text-spa-muted">{{ $m->stock_anterior }} <i class="bi bi-arrow-right"></i> <strong style="color:var(--spa-secondary-dark)">{{ $m->stock_nuevo }}</strong></small>
                        </td>
                        <td data-label="Motivo">
                            {{ $m->motivo ?? '—' }}
                            @if($m->cita_id)
                                <br><a href="{{ route('citas.show', $m->cita_id) }}" class="small">Ver cita #{{ $m->cita_id }}</a>
                            @endif
                        </td>
                        <td data-label="Usuario"><small>{{ $m->user?->name ?? '—' }}</small></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
            <small class="text-spa-muted">
                Mostrando {{ $movimientos->firstItem() }}–{{ $movimientos->lastItem() }} de {{ $movimientos->total() }}
            </small>
            <div>{{ $movimientos->links() }}</div>
        </div>
    @endif
</div>
@endsection
