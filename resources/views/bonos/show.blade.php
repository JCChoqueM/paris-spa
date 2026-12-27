@extends('layouts.app')
@section('titulo', 'Bono ' . $bono->codigo)

@section('contenido')
@php $sim = $configEmpresa?->simbolo_moneda ?? 'Bs'; $pct = $bono->sesiones_total > 0 ? ($bono->sesiones_usadas / $bono->sesiones_total) * 100 : 0; @endphp

<div class="row g-3">
    <div class="col-12 col-lg-5">
        <div class="spa-card" style="background:linear-gradient(135deg, var(--spa-primary-dark), var(--spa-secondary));color:#fff;border:none;text-align:center">
            <div style="font-size:.78rem;opacity:.8;letter-spacing:1.5px">CÓDIGO</div>
            <div style="font-family:'Courier New',monospace;font-size:1.6rem;font-weight:700;letter-spacing:3px;margin:.4rem 0">{{ $bono->codigo }}</div>
            <h3 style="color:#fff;margin:.5rem 0">{{ $bono->nombre }}</h3>
            <div style="font-size:2.4rem;font-weight:800;margin:.8rem 0 .2rem">{{ $bono->sesiones_usadas }}/{{ $bono->sesiones_total }}</div>
            <div style="opacity:.85">sesiones usadas</div>
            <div style="height:8px;background:rgba(255,255,255,.18);border-radius:4px;margin:.85rem 0">
                <div style="height:100%;width:{{ $pct }}%;background:var(--spa-accent);border-radius:4px"></div>
            </div>
            <hr style="border-color:rgba(255,255,255,.18);margin:1rem 0">
            <div class="d-flex justify-content-between" style="font-size:.85rem">
                <div><div style="opacity:.7">Cliente</div><strong>{{ $bono->cliente?->nombre_completo }}</strong></div>
                <div style="text-align:right"><div style="opacity:.7">Estado</div><strong>{{ ucfirst($bono->estado) }}</strong></div>
            </div>
            <div class="d-flex justify-content-between mt-2" style="font-size:.85rem">
                <div><div style="opacity:.7">Compra</div><strong>{{ $bono->fecha_compra->format('d/m/Y') }}</strong></div>
                <div style="text-align:right"><div style="opacity:.7">Vence</div><strong>{{ $bono->fecha_vencimiento?->format('d/m/Y') ?? '—' }}</strong></div>
            </div>
        </div>

        <a href="{{ route('bonos.index') }}" class="btn btn-spa-secondary btn-block"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>

    <div class="col-12 col-lg-7">
        <div class="spa-card">
            <h5 style="color:var(--spa-secondary)"><i class="bi bi-plus-circle"></i> Registrar consumo de sesión</h5>
            @if($bono->estado === 'cancelado')
                <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i><div>Este bono está <strong>cancelado</strong> y no admite nuevos consumos.</div></div>
            @elseif($bono->esta_vencido)
                <div class="alert alert-danger"><i class="bi bi-calendar-x"></i><div>Este bono venció el <strong>{{ $bono->fecha_vencimiento->format('d/m/Y') }}</strong> y no admite nuevos consumos.</div></div>
            @elseif($bono->estado !== 'activo')
                <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i><div>Este bono está <strong>{{ $bono->estado }}</strong> y no admite nuevos consumos.</div></div>
            @elseif($bono->sesiones_restantes <= 0)
                <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i><div>Este bono ya no tiene sesiones disponibles.</div></div>
            @elseif(!auth()->user()?->tieneRol(['admin', 'recepcionista']))
                <div class="alert alert-info"><i class="bi bi-info-circle"></i><div>Tu rol es de solo consulta para bonos.</div></div>
            @else
                <form method="POST" action="{{ route('bonos.consumir', $bono) }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label">Fecha *</label>
                        <div class="input-group spa-datepicker">
                            <input type="text" class="form-control air-datepicker-input" required readonly placeholder="dd/mm/aaaa" value="{{ now()->format('d/m/Y') }}">
                            <input type="hidden" name="fecha" value="{{ now()->format('Y-m-d') }}">
                            <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                        </div>
                    </div>
                    <div class="col-md-8"><label class="form-label">Descripción</label><input type="text" name="descripcion" class="form-control" placeholder="Sesión {{ $bono->sesiones_usadas + 1 }}"></div>
                    <div class="col-12">
                        <label class="form-label"><i class="bi bi-calendar-event"></i> Vincular a cita (opcional)</label>
                        <select name="cita_id" class="form-select">
                            <option value="">— Sin vincular a cita —</option>
                            @foreach($citasCliente as $cc)
                                <option value="{{ $cc->id }}">
                                    #{{ $cc->id }} · {{ $cc->fecha->format('d/m/Y') }} {{ \Carbon\Carbon::parse($cc->hora_inicio)->format('H:i') }} — {{ $cc->servicios->pluck('descripcion')->join(', ') ?: 'Servicio' }} ({{ $cc->estado_label }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12"><button class="btn btn-spa-primary"><i class="bi bi-check-circle"></i> Registrar consumo</button></div>
                </form>
            @endif
        </div>

        <div class="spa-card">
            <h5 style="color:var(--spa-secondary)"><i class="bi bi-clock-history"></i> Historial de consumos</h5>
            @if($bono->consumos->isEmpty())
                <p class="text-spa-muted">Sin consumos.</p>
            @else
                <div class="table-responsive">
                    <table class="spa-table">
                        <thead><tr><th>Fecha</th><th>Descripción</th><th>Cita</th><th>Registrado por</th></tr></thead>
                        <tbody>
                        @foreach($bono->consumos as $c)
                            <tr>
                                <td>{{ $c->fecha->format('d/m/Y') }}</td>
                                <td>{{ $c->descripcion }}</td>
                                <td>
                                    @if($c->cita)
                                        <a href="{{ route('citas.show', $c->cita) }}" style="font-size:.82rem">
                                            <i class="bi bi-calendar-event"></i> #{{ $c->cita->id }} · {{ $c->cita->fecha->format('d/m') }} {{ \Carbon\Carbon::parse($c->cita->hora_inicio)->format('H:i') }}
                                        </a>
                                    @else
                                        <span class="text-spa-muted">—</span>
                                    @endif
                                </td>
                                <td><small>{{ $c->user?->name ?? '—' }}</small></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
