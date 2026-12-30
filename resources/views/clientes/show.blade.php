@extends('layouts.app')
@section('titulo', $cliente->nombre_completo)

@push('styles')
<style>
    .prox-plan-card {
        background: linear-gradient(135deg, #fff 0%, #f8eef4 100%);
        border: 1.5px solid var(--spa-primary);
        border-left: 5px solid var(--spa-primary-dark);
        border-radius: var(--spa-radius);
        padding: .95rem 1.15rem;
        margin-bottom: 1rem;
        box-shadow: 0 4px 14px rgba(122, 61, 94, .10);
    }
    .hc-item {
        border: 1px solid var(--spa-border-soft);
        border-left: 4px solid var(--spa-primary);
        border-radius: 11px;
        padding: .85rem 1rem;
        margin-bottom: .75rem;
        background: #fff;
    }
    .hc-item:last-child { margin-bottom: 0; }
    .hc-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: .5rem;
        flex-wrap: wrap;
        margin-bottom: .45rem;
    }
    .hc-field {
        font-size: .88rem;
        margin-top: .32rem;
        line-height: 1.42;
        white-space: pre-line;
    }
    .hc-next-box {
        margin-top: .55rem;
        padding: .5rem .72rem;
        border-radius: 8px;
        background: rgba(163, 88, 128, .08);
        border: 1px dashed rgba(122, 61, 94, .42);
        font-size: .84rem;
    }
</style>
@endpush

@section('contenido')
@php
    $user = auth()->user();
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $puedeEditarCliente = $user?->tieneRol(['admin', 'recepcionista', 'cajero']) ?? false;
    $puedeCrearPlan = $user?->tieneRol(['admin', 'recepcionista', 'cajero', 'profesional']) ?? false;
    $puedeRegistrarHistorial = $user?->tieneRol(['admin', 'recepcionista', 'profesional']) ?? false;
    $puedeAgendar = $user?->tieneRol(['admin', 'recepcionista', 'profesional']) ?? false;
    $esAdmin = $user?->esAdmin() ?? false;
    $statCol = $puedeEditarCliente ? 'col-md-6' : 'col-12';
    $proximoPlan = $cliente->historiales->first(fn ($h) => $h->proximo_encuentro_fecha || trim((string) $h->proximo_encuentro_plan) !== '');
    $citaPreseleccionada = request()->filled('cita_id') ? request()->integer('cita_id') : null;
@endphp

<div class="row g-3">
    {{-- Tarjeta de cliente --}}
    <div class="col-12 col-lg-4" id="sec-cli-perfil">
        <div class="spa-card text-center" style="background:linear-gradient(135deg, var(--spa-secondary), var(--spa-primary-dark));color:#fff;border:none">
            <div style="width:90px;height:90px;border-radius:50%;background:rgba(255,255,255,.18);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:2.2rem;margin:0 auto 1rem">
                {{ strtoupper(substr($cliente->nombre, 0, 1)) }}
            </div>
            <h3 style="color:#fff;margin:0 0 .25rem">{{ $cliente->nombre_completo }}</h3>
            @if($cliente->fecha_nacimiento)<div style="opacity:.85;font-size:.9rem">{{ $cliente->edad }} años · {{ $cliente->fecha_nacimiento->locale('es')->isoFormat('D MMM YYYY') }}</div>@endif
            <div style="margin-top:1rem">
                @include('layouts.partials.estado_toggle', ['recurso' => 'clientes', 'id' => $cliente->id, 'activo' => $cliente->activo, 'puede' => $puedeEditarCliente])
                @if($cliente->acepta_marketing)<span class="spa-badge info">Acepta promos</span>@endif
            </div>
            <hr style="border-color:rgba(255,255,255,.2);margin:1.2rem 0">
            <div style="text-align:left;font-size:.92rem;display:flex;flex-direction:column;gap:.5rem">
                @if($cliente->telefono)<div><i class="bi bi-telephone"></i> {{ $cliente->telefono }}</div>@endif
                @if($cliente->email)<div><i class="bi bi-envelope"></i> {{ $cliente->email }}</div>@endif
                @if($cliente->direccion)<div><i class="bi bi-geo-alt"></i> {{ $cliente->direccion }}{{ $cliente->ciudad ? ', '.$cliente->ciudad : '' }}</div>@endif
                @if($cliente->documento)<div><i class="bi bi-credit-card-2-front"></i> {{ $cliente->documento }}</div>@endif
            </div>
        </div>

        <div class="d-flex gap-2 mb-3">
            @if($puedeEditarCliente)
                <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-spa-primary btn-block"><i class="bi bi-pencil"></i> Editar</a>
            @endif
            <a href="{{ route('clientes.index') }}" class="btn btn-spa-secondary {{ $puedeEditarCliente ? '' : 'btn-block' }}"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>

        @if($cliente->alergias)
            <div class="spa-allergy-note mb-3">
                <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0"></i>
                <div><strong>Alergias / Contraindicaciones</strong><br>{{ $cliente->alergias }}</div>
            </div>
        @endif

        @if($cliente->notas)
            <div class="spa-card"><h5 style="color:var(--spa-secondary)"><i class="bi bi-journal-text"></i> Notas</h5><p style="margin:0;color:var(--spa-muted)">{{ $cliente->notas }}</p></div>
        @endif
    </div>

    {{-- Historial --}}
    <div class="col-12 col-lg-8">
        <div class="row g-3 mb-2">
            <div class="{{ $statCol }}"><div class="spa-stat"><div class="icon"><i class="bi bi-calendar-event"></i></div><div class="label">Citas</div><div class="value">{{ $cliente->citas->count() }}</div></div></div>
            @if($puedeEditarCliente)
                <div class="{{ $statCol }}"><div class="spa-stat success"><div class="icon"><i class="bi bi-cash-coin"></i></div><div class="label">Total gastado</div><div class="value">{{ $sim }} {{ number_format($cliente->ventas->sum('total'), 2) }}</div></div></div>
            @endif
        </div>

        {{-- Planes de sesiones del cliente --}}
        <div class="spa-card mb-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <h5 class="mb-0" style="color:var(--spa-secondary)"><i class="bi bi-layers text-spa-primary"></i> Planes de sesiones</h5>
                @if($puedeCrearPlan)
                    <a href="{{ route('planes.create', ['cliente_id' => $cliente->id]) }}" class="btn btn-sm btn-spa-primary">
                        <i class="bi bi-plus-lg"></i> Nuevo plan
                    </a>
                @endif
            </div>
            @if($cliente->planesSesiones->isEmpty())
                <p class="text-spa-muted mb-0" style="font-size:.86rem">Este cliente aún no tiene planes de varias sesiones.</p>
            @else
                <div class="d-flex flex-column gap-2">
                    @foreach($cliente->planesSesiones as $pl)
                        <a href="{{ route('planes.show', $pl) }}" class="text-decoration-none p-2 px-3 rounded border d-flex justify-content-between align-items-center flex-wrap gap-2" style="color:inherit;background:var(--spa-surface-tint)">
                            <div>
                                <strong>{{ $pl->titulo }}</strong>
                                <span class="spa-badge {{ $pl->estado_badge }} ms-1" style="font-size:.66rem">{{ $pl->estado_label }}</span>
                                <div class="text-spa-muted tabular-nums" style="font-size:.78rem">
                                    Sesiones: <strong>{{ $pl->sesiones_realizadas }}/{{ $pl->sesiones_total }}</strong>
                                    · Pagado: {{ $sim }} {{ number_format($pl->total_pagado, 2) }} / {{ $sim }} {{ number_format($pl->total_acordado, 2) }}
                                </div>
                            </div>
                            <span class="spa-badge {{ $pl->estado_pago_badge }} tabular-nums">
                                {{ $pl->saldo_pendiente > 0.009 ? 'Saldo: ' . $sim . ' ' . number_format($pl->saldo_pendiente, 2) : 'Pagado' }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Planificación del siguiente encuentro --}}
        @if($proximoPlan)
            <div class="prox-plan-card">
                <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                    <div>
                        <div style="font-size:.74rem;font-weight:700;text-transform:uppercase;letter-spacing:.45px;color:var(--spa-primary-dark)">
                            <i class="bi bi-calendar-heart-fill"></i> Planificación del siguiente encuentro
                        </div>
                        <div style="font-size:1.05rem;font-weight:800;color:var(--spa-secondary-dark);margin-top:.15rem">
                            {{ $proximoPlan->proximo_encuentro_fecha ? $proximoPlan->proximo_encuentro_fecha->locale('es')->isoFormat('dddd D [de] MMMM, YYYY') : 'Fecha por definir' }}
                        </div>
                        @if($proximoPlan->proximo_encuentro_plan)
                            <div style="font-size:.88rem;color:var(--spa-text);margin-top:.25rem;white-space:pre-line">{{ $proximoPlan->proximo_encuentro_plan }}</div>
                        @endif
                        <small class="text-spa-muted d-block mt-1">
                            Registrado el {{ $proximoPlan->fecha->format('d/m/Y') }} por {{ $proximoPlan->user?->name ?? '—' }}
                        </small>
                    </div>
                    @if($puedeAgendar)
                        @php
                            $paramsAgendar = ['cliente_id' => $cliente->id];
                            if ($proximoPlan->proximo_encuentro_fecha && $proximoPlan->proximo_encuentro_fecha->gte(now()->startOfDay())) {
                                $paramsAgendar['fecha'] = $proximoPlan->proximo_encuentro_fecha->format('Y-m-d');
                            }
                        @endphp
                        <a href="{{ route('citas.create', $paramsAgendar) }}" class="btn btn-sm btn-spa-primary">
                            <i class="bi bi-calendar-plus"></i> Agendar siguiente cita
                        </a>
                    @endif
                </div>
            </div>
        @endif

        {{-- Historial clínico del paciente --}}
        <div class="spa-card" id="historial-clinico">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h5 style="color:var(--spa-secondary);margin:0">
                    <i class="bi bi-clipboard2-pulse text-spa-primary"></i> Historial clínico
                    <span class="spa-badge ms-1">{{ $cliente->historiales->count() }}</span>
                </h5>
                @if($puedeRegistrarHistorial)
                    <button type="button" class="btn btn-sm btn-spa-primary" onclick="abrirNuevoHistorial()">
                        <i class="bi bi-plus-lg"></i> Nuevo registro
                    </button>
                @endif
            </div>

            @if($cliente->historiales->isEmpty())
                <p class="text-spa-muted mb-0" style="font-size:.88rem">
                    Sin registros clínicos todavía. Usa <strong>Nuevo registro</strong> para documentar evaluaciones, evolución y planificar el próximo encuentro.
                </p>
            @else
                @foreach($cliente->historiales as $h)
                    @php
                        $payloadH = [
                            'id'                        => $h->id,
                            'fecha'                     => $h->fecha->format('Y-m-d'),
                            'cita_id'                   => $h->cita_id,
                            'motivo_consulta'           => $h->motivo_consulta ?? '',
                            'diagnostico_observaciones' => $h->diagnostico_observaciones ?? '',
                            'tratamiento_realizado'     => $h->tratamiento_realizado ?? '',
                            'productos_recomendados'    => $h->productos_recomendados ?? '',
                            'proximo_encuentro_fecha'   => $h->proximo_encuentro_fecha?->format('Y-m-d') ?? '',
                            'proximo_encuentro_plan'    => $h->proximo_encuentro_plan ?? '',
                        ];
                    @endphp
                    <div class="hc-item">
                        <div class="hc-head">
                            <div>
                                <strong style="color:var(--spa-secondary-dark)">
                                    <i class="bi bi-calendar3 text-spa-primary"></i> {{ $h->fecha->format('d/m/Y') }}
                                </strong>
                                @if($h->motivo_consulta)
                                    <span class="ms-1">· {{ $h->motivo_consulta }}</span>
                                @endif
                                <div style="font-size:.76rem;color:var(--spa-muted)">
                                    Por {{ $h->user?->name ?? '—' }}
                                    @if($h->cita)
                                        · <a href="{{ route('citas.show', $h->cita) }}">Cita #{{ $h->cita->id }} ({{ $h->cita->fecha->format('d/m/Y') }})</a>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex gap-1">
                                @if($puedeRegistrarHistorial)
                                    <button type="button" class="btn btn-sm btn-spa-secondary" onclick='abrirEditarHistorial(@json($payloadH))' title="Editar registro">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                @endif
                                @if($esAdmin)
                                    <form action="{{ route('clientes.historial.destroy', [$cliente, $h]) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este registro clínico?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm" style="background:rgba(214,54,56,.12);color:var(--spa-danger)" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if($h->diagnostico_observaciones)
                            <div class="hc-field"><strong>Diagnóstico / Observaciones:</strong> {{ $h->diagnostico_observaciones }}</div>
                        @endif
                        @if($h->tratamiento_realizado)
                            <div class="hc-field"><strong>Tratamiento realizado:</strong> {{ $h->tratamiento_realizado }}</div>
                        @endif
                        @if($h->productos_recomendados)
                            <div class="hc-field"><strong>Recomendaciones / Cuidados en casa:</strong> {{ $h->productos_recomendados }}</div>
                        @endif
                        @if($h->proximo_encuentro_fecha || $h->proximo_encuentro_plan)
                            <div class="hc-next-box d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <i class="bi bi-calendar-heart text-spa-primary"></i>
                                    <strong>Próximo encuentro:</strong>
                                    {{ $h->proximo_encuentro_fecha?->format('d/m/Y') ?? 'Fecha por definir' }}
                                    @if($h->proximo_encuentro_plan)
                                        <div style="white-space:pre-line;margin-top:2px">{{ $h->proximo_encuentro_plan }}</div>
                                    @endif
                                </div>
                                @if($puedeAgendar)
                                    @php
                                        $pNext = ['cliente_id' => $cliente->id];
                                        if ($h->proximo_encuentro_fecha && $h->proximo_encuentro_fecha->gte(now()->startOfDay())) {
                                            $pNext['fecha'] = $h->proximo_encuentro_fecha->format('Y-m-d');
                                        }
                                    @endphp
                                    <a href="{{ route('citas.create', $pNext) }}" class="btn btn-sm btn-spa-secondary">
                                        <i class="bi bi-calendar-plus"></i> Agendar
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>

        <div class="spa-card" id="sec-cli-citas">
            <h5 style="color:var(--spa-secondary)"><i class="bi bi-calendar-week"></i> Historial de citas</h5>
            @if($cliente->citas->isEmpty())
                <p class="text-spa-muted">Sin citas registradas.</p>
            @else
                <div class="table-responsive table-cards-wrap">
                    <table class="spa-table table-cards-mobile">
                        <thead><tr><th>Fecha</th><th>Servicio</th><th>Profesional</th><th>Estado</th><th>Total</th></tr></thead>
                        <tbody>
                        @foreach($cliente->citas->take(20) as $c)
                            <tr>
                                <td class="tc-head">
                                    <a href="{{ route('citas.show', $c) }}" style="font-weight:600;color:var(--spa-secondary-dark)">{{ $c->fecha->format('d/m/Y') }}</a>
                                    <small class="text-spa-muted">{{ \Carbon\Carbon::parse($c->hora_inicio)->format('H:i') }}</small>
                                </td>
                                <td data-label="Servicio">
                                    {{ $c->servicios->pluck('descripcion')->join(', ') ?: '—' }}
                                    @if($c->productosUsados->isNotEmpty())
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            @foreach($c->productosUsados as $cp)
                                                <span class="spa-badge" style="font-size:.66rem;padding:1px 6px;background:rgba(163,88,128,.12);color:var(--spa-primary-darker)">
                                                    <i class="bi bi-droplet-half"></i> {{ $cp->producto?->nombre ?? 'Producto' }} ×{{ $cp->cantidad }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td data-label="Profesional"><small>{{ $c->profesional?->name ?? '—' }}</small></td>
                                <td data-label="Estado"><span class="spa-badge {{ $c->estado_badge }}">{{ $c->estado_label }}</span></td>
                                <td data-label="Total"><strong>{{ $sim }} {{ number_format($c->total, 2) }}</strong></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>

<nav class="spa-float-nav d-lg-none" id="cli-show-float-nav" data-spa-float-nav>
    <button type="button" class="spa-float-step is-active" data-spa-jump="#sec-cli-perfil">
        <span class="num">1</span> Perfil
    </button>
    <button type="button" class="spa-float-step" data-spa-jump="#historial-clinico">
        <span class="num">2</span> Clínico
    </button>
    <button type="button" class="spa-float-step" data-spa-jump="#sec-cli-citas">
        <span class="num">3</span> Citas
    </button>
</nav>

@if($puedeRegistrarHistorial)
{{-- Modal registrar / editar historial clínico --}}
<div class="modal fade" id="modalHistorial" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" id="formHistorial" action="{{ route('clientes.historial.store', $cliente) }}" class="modal-content">
            @csrf
            <input type="hidden" name="_method" id="hcMethod" value="POST">
            <div class="modal-header">
                <h5 class="modal-title" id="hcModalTitle"><i class="bi bi-clipboard2-pulse text-spa-primary"></i> Nuevo registro clínico</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <div class="spa-label-row">
                            <label class="form-label mb-0" for="hcFechaVis">Fecha *</label>
                            <button type="button" class="spa-btn-ahora" data-spa-ahora-fecha="#hcFecha" title="Poner la fecha de hoy">
                                <i class="bi bi-calendar-check"></i> Hoy
                            </button>
                        </div>
                        <div class="input-group spa-datepicker" id="hcFechaWrap">
                            <input type="text" id="hcFechaVis" class="form-control air-datepicker-input" readonly required placeholder="dd/mm/aaaa" value="{{ now()->format('d/m/Y') }}">
                            <input type="hidden" name="fecha" id="hcFecha" value="{{ now()->format('Y-m-d') }}">
                            <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Cita vinculada (opcional)</label>
                        <select name="cita_id" id="hcCitaId" class="form-select">
                            <option value="">— Sin vincular —</option>
                            @foreach($cliente->citas->take(30) as $c)
                                <option value="{{ $c->id }}">#{{ $c->id }} · {{ $c->fecha->format('d/m/Y') }} ({{ $c->servicios->pluck('descripcion')->join(', ') ?: 'Cita' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Motivo de consulta</label>
                        <input type="text" name="motivo_consulta" id="hcMotivo" class="form-control" maxlength="255" placeholder="Ej. Limpieza facial, control...">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Diagnóstico / Observaciones</label>
                        <textarea name="diagnostico_observaciones" id="hcDiag" class="form-control" rows="2" placeholder="Evaluación, tipo de piel, reacciones, evolución..."></textarea>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Tratamiento realizado</label>
                        <textarea name="tratamiento_realizado" id="hcTrat" class="form-control" rows="2" placeholder="Procedimiento y técnicas aplicadas..."></textarea>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Productos recomendados / cuidados</label>
                        <textarea name="productos_recomendados" id="hcProdRec" class="form-control" rows="2" placeholder="Indicaciones para casa..."></textarea>
                    </div>
                    <div class="col-12">
                        <hr class="my-1" style="border-color:var(--spa-border-soft)">
                        <strong style="font-size:.86rem;color:var(--spa-secondary)"><i class="bi bi-calendar-heart text-spa-primary"></i> Planificación del siguiente encuentro</strong>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label">Fecha sugerida</label>
                        <div class="input-group spa-datepicker" id="hcProxFechaWrap">
                            <input type="text" class="form-control air-datepicker-input" readonly placeholder="dd/mm/aaaa" value="">
                            <input type="hidden" name="proximo_encuentro_fecha" id="hcProxFecha" value="">
                            <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                        </div>
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label">Plan para el próximo encuentro</label>
                        <textarea name="proximo_encuentro_plan" id="hcProxPlan" class="form-control" rows="2" placeholder="Qué sesión o seguimiento realizar en el próximo encuentro..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-spa-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-spa-primary"><i class="bi bi-save"></i> Guardar registro</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@if($puedeRegistrarHistorial)
@push('scripts')
<script>
const HC_STORE_URL = @json(route('clientes.historial.store', $cliente));
const HC_BASE_URL = @json(url('clientes/' . $cliente->id . '/historial'));
const HC_HOY_ISO = @json(now()->format('Y-m-d'));
const HC_CITA_PRE = @json($citaPreseleccionada);

function setSpaDatepicker(wrapperId, isoDate) {
    const wrap = document.getElementById(wrapperId);
    if (!wrap) return;
    const hidden = wrap.querySelector('input[type="hidden"]');
    const visible = wrap.querySelector('input.air-datepicker-input');
    if (wrap._spaDp) {
        if (isoDate && /^\d{4}-\d{2}-\d{2}$/.test(isoDate)) {
            const [y, m, d] = isoDate.split('-').map(Number);
            const dt = new Date(y, m - 1, d);
            wrap._spaDp.selectDate(dt, { silent: true });
            wrap._spaDp.setViewDate(dt);
            if (hidden) hidden.value = isoDate;
        } else {
            wrap._spaDp.clear({ silent: true });
            if (hidden) hidden.value = '';
        }
    } else if (hidden && visible) {
        hidden.value = isoDate || '';
        visible.value = isoDate ? isoDate.split('-').reverse().join('/') : '';
    }
}

function abrirNuevoHistorial(citaId = '') {
    document.getElementById('formHistorial').action = HC_STORE_URL;
    document.getElementById('hcMethod').value = 'POST';
    document.getElementById('hcModalTitle').innerHTML = '<i class="bi bi-clipboard2-pulse text-spa-primary"></i> Nuevo registro clínico';
    setSpaDatepicker('hcFechaWrap', HC_HOY_ISO);
    document.getElementById('hcCitaId').value = citaId ? String(citaId) : '';
    document.getElementById('hcMotivo').value = '';
    document.getElementById('hcDiag').value = '';
    document.getElementById('hcTrat').value = '';
    document.getElementById('hcProdRec').value = '';
    setSpaDatepicker('hcProxFechaWrap', '');
    document.getElementById('hcProxPlan').value = '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHistorial')).show();
}

function abrirEditarHistorial(h) {
    document.getElementById('formHistorial').action = HC_BASE_URL + '/' + h.id;
    document.getElementById('hcMethod').value = 'PUT';
    document.getElementById('hcModalTitle').innerHTML = '<i class="bi bi-pencil-square text-spa-primary"></i> Editar registro clínico';
    setSpaDatepicker('hcFechaWrap', h.fecha || HC_HOY_ISO);
    document.getElementById('hcCitaId').value = h.cita_id ? String(h.cita_id) : '';
    document.getElementById('hcMotivo').value = h.motivo_consulta || '';
    document.getElementById('hcDiag').value = h.diagnostico_observaciones || '';
    document.getElementById('hcTrat').value = h.tratamiento_realizado || '';
    document.getElementById('hcProdRec').value = h.productos_recomendados || '';
    setSpaDatepicker('hcProxFechaWrap', h.proximo_encuentro_fecha || '');
    document.getElementById('hcProxPlan').value = h.proximo_encuentro_plan || '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHistorial')).show();
}

if (HC_CITA_PRE) {
    document.addEventListener('DOMContentLoaded', () => abrirNuevoHistorial(HC_CITA_PRE));
}
</script>
@endpush
@endif
