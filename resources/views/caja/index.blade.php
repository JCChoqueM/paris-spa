@extends('layouts.app')
@section('titulo', 'Cierre de caja')
@section('contenido')
<form class="mb-3"><select name="cabina_id" class="form-select" onchange="this.form.submit()">
@foreach($sucursales as $s)<option value="{{ $s->id }}" @selected($cabina == $s->id)>{{ $s->nombre }}</option>@endforeach
<option value="0" @selected(!$cabina)>Sin sucursal</option></select></form>
<div class="table-responsive"><table class="table"><tr><th>Persona</th><th>Efectivo</th><th>Otros medios</th></tr>
@forelse($porPersona as $p)<tr><td>{{ $p['nombre'] }}</td><td>{{ number_format($p['efectivo'], 2) }}</td><td>{{ number_format($p['otros'], 2) }}</td></tr>
@empty<tr><td colspan="3">Sin ventas pendientes.</td></tr>@endforelse</table></div>
<h5>Efectivo esperado: Bs {{ number_format($esperado, 2) }}</h5>
<form method="POST" action="{{ route('caja.cerrar') }}" class="row g-2 mb-4">@csrf
<input type="hidden" name="cabina_id" value="{{ $cabina }}">
<div class="col-md-3"><input type="number" step="0.01" min="0" name="contado" class="form-control" placeholder="Efectivo contado" required></div>
<div class="col-md-6"><input name="nota" class="form-control" placeholder="Nota (opcional)"></div>
<div class="col-md-3"><button class="btn btn-spa-primary w-100">Cerrar y entregar</button></div></form>
<h5>Historial</h5>
<div class="table-responsive"><table class="table"><tr><th>Fecha</th><th>Entregó</th><th>Esperado</th><th>Contado</th><th>Recibido</th><th>Diferencia</th></tr>
@foreach($cierres as $c)<tr><td>{{ $c->created_at }}<br><small>{{ $c->nota }}</small>
@if(($anuladas[$c->id] ?? 0) > 0)<br><span class="badge bg-danger">Anulado después: Bs {{ number_format($anuladas[$c->id], 2) }}</span>@endif</td><td>{{ $nombres[$c->user_id] ?? '—' }}</td><td>{{ $c->esperado }}</td><td>{{ $c->contado }}</td>
<td>@if($c->recibido !== null){{ $c->recibido }}<br><small>{{ $nombres[$c->confirmado_por] ?? '' }}</small>
@elseif(auth()->user()->esAdmin())<form method="POST" action="{{ route('caja.confirmar', $c->id) }}" class="d-flex gap-1">@csrf<input type="number" step="0.01" min="0" name="recibido" class="form-control form-control-sm" required><button class="btn btn-sm btn-spa-primary">OK</button></form>
@else Pendiente @endif</td>
<td>{{ number_format(($c->recibido ?? $c->contado) - $c->esperado, 2) }}</td></tr>@endforeach</table></div>
@endsection
