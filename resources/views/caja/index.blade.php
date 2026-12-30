@extends('layouts.app')
@section('titulo', 'Cierre de caja')

@section('contenido')
@php $sim = $configEmpresa?->simbolo_moneda ?? 'Bs'; @endphp

<div class="spa-card mb-3">
    <div class="spa-card-header flex-wrap gap-2">
        <div>
            <h3><i class="bi bi-safe2 text-spa-primary"></i> Cierre de caja</h3>
            <small class="text-spa-muted">Control de efectivo pendiente de entrega y confirmaciones por sucursal.</small>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            @foreach($sucursales as $s)
                @php $act = (int) $cabina === (int) $s->id; $sc = $s->color ?: '#7a3d5e'; @endphp
                <a href="{{ route('caja.index', ['cabina_id' => $s->id]) }}"
                   class="spa-branch-pill text-decoration-none"
                   style="--branch-color: {{ $sc }}; {{ $act ? 'border-width:2px;box-shadow:0 2px 8px rgba(46,28,51,.14);' : 'opacity:.72;' }}">
                    <span class="spa-branch-dot"></span>
                    @if($act)<i class="bi bi-check2"></i>@endif
                    {{ $s->nombre }}
                </a>
            @endforeach
            <a href="{{ route('caja.index', ['cabina_id' => 0]) }}"
               class="spa-branch-pill text-decoration-none"
               style="--branch-color: #6b5b70; {{ !$cabina ? 'border-width:2px;box-shadow:0 2px 8px rgba(46,28,51,.14);' : 'opacity:.72;' }}">
                <span class="spa-branch-dot"></span>
                @if(!$cabina)<i class="bi bi-check2"></i>@endif
                Sin sucursal
            </a>
        </div>
    </div>

    <div class="row g-3 align-items-stretch">
        <div class="col-12 col-lg-4">
            <div class="spa-stat success h-100">
                <div class="icon"><i class="bi bi-cash-coin"></i></div>
                <div class="label">Efectivo esperado</div>
                <div class="value">{{ $sim }} {{ number_format($esperado, 2) }}</div>
                <div class="meta">{{ $porPersona->count() }} {{ $porPersona->count() === 1 ? 'responsable' : 'responsables' }} con ventas pendientes</div>
            </div>
        </div>
        <div class="col-12 col-lg-8">
            <div class="table-responsive table-cards-wrap h-100">
                <table class="spa-table table-cards-mobile">
                    <thead>
                        <tr>
                            <th>Responsable</th>
                            <th class="text-end">Efectivo</th>
                            <th class="text-end">Otros medios</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($porPersona as $p)
                        <tr>
                            <td class="tc-head"><strong>{{ $p['nombre'] }}</strong></td>
                            <td data-label="Efectivo" class="text-end tabular-nums"><strong>{{ $sim }} {{ number_format($p['efectivo'], 2) }}</strong></td>
                            <td data-label="Otros medios" class="text-end tabular-nums">{{ $sim }} {{ number_format($p['otros'], 2) }}</td>
                            <td data-label="Total" class="text-end tabular-nums">{{ $sim }} {{ number_format($p['efectivo'] + $p['otros'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-spa-muted py-3">Sin ventas pendientes de cierre en esta sucursal.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('caja.cerrar') }}" class="row g-2 mt-3 pt-3" style="border-top:1px solid var(--spa-border-soft)">
        @csrf
        <input type="hidden" name="cabina_id" value="{{ $cabina }}">
        <div class="col-12 col-md-3">
            <label class="form-label" for="caja-contado">Efectivo contado ({{ $sim }}) *</label>
            <input type="number" step="0.10" min="0" id="caja-contado" name="contado" class="form-control @error('contado') is-invalid @enderror" placeholder="0.00" required value="{{ old('contado') }}">
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="caja-nota">Nota (opcional)</label>
            <input id="caja-nota" name="nota" class="form-control" placeholder="Observaciones del cierre o entrega..." value="{{ old('nota') }}">
        </div>
        <div class="col-12 col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-spa-primary w-100" @disabled($porPersona->isEmpty())>
                <i class="bi bi-check2-circle"></i> Cerrar y entregar
            </button>
        </div>
    </form>
</div>

<div class="spa-card">
    <div class="spa-card-header flex-wrap gap-2">
        <div>
            <h3><i class="bi bi-clock-history text-spa-primary"></i> Historial de cierres</h3>
            <small class="text-spa-muted">Últimos 30 cierres registrados.</small>
        </div>
    </div>

    @if($cierres->isEmpty())
        <div class="text-center py-4 text-spa-muted">
            <i class="bi bi-safe2" style="font-size:2.4rem;opacity:.4"></i>
            <p class="mt-2 mb-0">Aún no hay cierres registrados.</p>
        </div>
    @else
        <div class="table-responsive table-cards-wrap">
            <table class="spa-table table-cards-mobile">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Entregó</th>
                        <th class="text-end">Esperado</th>
                        <th class="text-end">Contado</th>
                        <th class="text-end">Recibido</th>
                        <th class="text-end">Diferencia</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($cierres as $c)
                    @php $dif = ($c->recibido ?? $c->contado) - $c->esperado; @endphp
                    <tr>
                        <td class="tc-head">
                            <strong>{{ \Carbon\Carbon::parse($c->created_at)->format('d/m/Y H:i') }}</strong>
                            @if($c->nota)
                                <small class="text-spa-muted d-block">{{ $c->nota }}</small>
                            @endif
                            @if(($anuladas[$c->id] ?? 0) > 0)
                                <span class="spa-badge danger mt-1">Anulado después: {{ $sim }} {{ number_format($anuladas[$c->id], 2) }}</span>
                            @endif
                        </td>
                        <td data-label="Entregó">{{ $nombres[$c->user_id] ?? '—' }}</td>
                        <td data-label="Esperado" class="text-end tabular-nums">{{ $sim }} {{ number_format($c->esperado, 2) }}</td>
                        <td data-label="Contado" class="text-end tabular-nums">{{ $sim }} {{ number_format($c->contado, 2) }}</td>
                        <td data-label="Recibido" class="text-end tabular-nums">
                            @if($c->recibido !== null)
                                <span class="spa-badge success">{{ $sim }} {{ number_format($c->recibido, 2) }}</span>
                                <small class="text-spa-muted d-block" style="font-size:.7rem">{{ $nombres[$c->confirmado_por] ?? '' }}</small>
                            @elseif(auth()->user()->esAdmin())
                                <form method="POST" action="{{ route('caja.confirmar', $c->id) }}" class="d-inline-flex flex-wrap gap-1 justify-content-end" style="max-width:100%">
                                    @csrf
                                    <input type="number" step="0.10" min="0" name="recibido" class="form-control form-control-sm" style="width:96px;max-width:100%" value="{{ number_format($c->contado, 2, '.', '') }}" required>
                                    <button class="btn btn-sm btn-spa-primary" title="Confirmar recepción"><i class="bi bi-check-lg"></i></button>
                                </form>
                            @else
                                <span class="spa-badge warning">Pendiente</span>
                            @endif
                        </td>
                        <td data-label="Diferencia" class="text-end tabular-nums">
                            <span class="spa-badge {{ abs($dif) < 0.01 ? 'success' : ($dif < 0 ? 'danger' : 'warning') }}">
                                {{ $dif > 0 ? '+' : '' }}{{ $sim }} {{ number_format($dif, 2) }}
                            </span>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
