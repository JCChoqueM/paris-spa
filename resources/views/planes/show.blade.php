@extends('layouts.app')
@section('titulo', $plan->titulo)

@section('contenido')
@php
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $user = auth()->user();
    $puedeRegistrarSesion = $user?->tieneRol(['admin', 'recepcionista', 'profesional']) ?? false;
    $puedeCobrar = $user?->tieneRol(['admin', 'recepcionista', 'cajero', 'profesional']) ?? false;
    $esAdmin = $user?->esAdmin() ?? false;
    $metodosKeys = array_keys($metodosCatalogo);
    $primerMetodo = $metodosKeys[0] ?? 'efectivo';
    $saldo = $plan->saldo_pendiente;
    $restantes = $plan->sesiones_restantes;
    $cuotaSug = ($restantes > 0 && $saldo > 0) ? round($saldo / $restantes, 1) : $saldo;
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="{{ route('planes.index') }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-arrow-left"></i> Volver</a>
        @if($plan->cliente)
            <a href="{{ route('clientes.show', $plan->cliente) }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-person"></i> Ver cliente</a>
            <a href="{{ route('citas.create', ['cliente_id' => $plan->cliente_id]) }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-calendar-plus"></i> Agendar próxima cita</a>
        @endif
    </div>
    @if($esAdmin)
        <form method="POST" action="{{ route('planes.estado', $plan) }}" onsubmit="return confirm('{{ $plan->estado === 'cancelado' ? '¿Reactivar este plan?' : '¿Cancelar este plan? Los abonos ya cobrados siguen en Ventas.' }}')">
            @csrf
            <input type="hidden" name="estado" value="{{ $plan->estado === 'cancelado' ? 'activo' : 'cancelado' }}">
            <button class="btn btn-sm {{ $plan->estado === 'cancelado' ? 'btn-spa-primary' : 'btn-outline-danger' }}">
                <i class="bi {{ $plan->estado === 'cancelado' ? 'bi-arrow-counterclockwise' : 'bi-x-circle' }}"></i>
                {{ $plan->estado === 'cancelado' ? 'Reactivar plan' : 'Cancelar plan' }}
            </button>
        </form>
    @endif
</div>

{{-- Resumen superior --}}
<div class="spa-card mb-3" id="pl-show-resumen">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h3 class="mb-0"><i class="bi bi-layers text-spa-primary"></i> {{ $plan->titulo }}</h3>
                <span class="spa-badge {{ $plan->estado_badge }}">{{ $plan->estado_label }}</span>
                <span class="spa-badge {{ $plan->estado_pago_badge }}">{{ $plan->estado_pago_label }}</span>
            </div>
            <div class="text-spa-muted mt-1" style="font-size:.86rem">
                <strong>{{ $plan->cliente?->nombre_completo ?? '—' }}</strong>
                @if($plan->tratamiento) · {{ $plan->tratamiento->nombre }}@endif
                @if($plan->cabina)
                    · <span class="spa-branch-pill ms-1" style="--branch-color: {{ $plan->cabina->color ?: '#7a3d5e' }}; font-size:.72rem"><span class="spa-branch-dot"></span>{{ $plan->cabina->nombre }}</span>
                @endif
            </div>
        </div>
        @if($plan->descuento_monto > 0)
            <span class="spa-badge success tabular-nums"><i class="bi bi-tag-fill"></i> Ahorro: {{ $sim }} {{ number_format($plan->descuento_monto, 2) }}</span>
        @endif
    </div>

    <div class="row g-3">
        <div class="col-12 col-md-6">
            <div class="p-3 rounded border h-100" style="background:var(--spa-surface-tint)">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold" style="color:var(--spa-secondary);font-size:.86rem"><i class="bi bi-calendar2-check"></i> Progreso de sesiones</span>
                    <strong class="tabular-nums" style="color:var(--spa-primary-dark);font-size:1.1rem">{{ $plan->sesiones_realizadas }} / {{ $plan->sesiones_total }}</strong>
                </div>
                <div style="height:10px;border-radius:999px;background:var(--spa-border-soft);overflow:hidden">
                    <div style="height:100%;width:{{ $plan->progreso_sesiones }}%;border-radius:999px;background:linear-gradient(90deg, var(--spa-primary), var(--spa-primary-dark))"></div>
                </div>
                <small class="text-spa-muted d-block mt-2">
                    @if($plan->sesiones_previas > 0)
                        Incluye <strong>{{ $plan->sesiones_previas }}</strong> sesión(es) de prueba previas ·
                    @endif
                    Restan <strong>{{ $restantes }}</strong> sesión(es) por realizar.
                </small>
            </div>
        </div>
        <div class="col-12 col-md-6">
            <div class="p-3 rounded border h-100" style="background:var(--spa-surface-tint)">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold" style="color:var(--spa-secondary);font-size:.86rem"><i class="bi bi-cash-coin"></i> Progreso de pagos</span>
                    <strong class="tabular-nums {{ $saldo > 0.009 ? 'text-danger' : 'text-success' }}" style="font-size:1.1rem">
                        {{ $saldo > 0.009 ? 'Saldo: ' . $sim . ' ' . number_format($saldo, 2) : 'Pagado 100%' }}
                    </strong>
                </div>
                <div style="height:10px;border-radius:999px;background:var(--spa-border-soft);overflow:hidden">
                    <div style="height:100%;width:{{ $plan->progreso_pago }}%;border-radius:999px;background:var(--spa-success)"></div>
                </div>
                <small class="text-spa-muted d-block mt-2 tabular-nums">
                    Acordado: <strong>{{ $sim }} {{ number_format($plan->total_acordado, 2) }}</strong>
                    · Pagado: <strong>{{ $sim }} {{ number_format($plan->total_pagado, 2) }}</strong>
                    @if($plan->credito_previo > 0)
                        (incl. {{ $sim }} {{ number_format($plan->credito_previo, 2) }} previos)
                    @endif
                </small>
            </div>
        </div>
    </div>

    @if($plan->notas)
        <div class="mt-3 pt-2 border-top text-spa-muted" style="font-size:.85rem">
            <i class="bi bi-journal-text"></i> <strong>Notas:</strong> {{ $plan->notas }}
        </div>
    @endif
</div>

<div class="row g-3">
    {{-- Columna Sesiones --}}
    <div class="col-12 col-lg-6" id="pl-show-sesiones">
        <div class="spa-card h-100">
            <h5 class="mb-3" style="color:var(--spa-secondary)"><i class="bi bi-check2-square text-spa-primary"></i> Sesiones realizadas ({{ $plan->sesiones_realizadas }}/{{ $plan->sesiones_total }})</h5>

            @if($puedeRegistrarSesion && $plan->estado !== 'cancelado' && $restantes > 0)
                <form method="POST" action="{{ route('planes.sesiones.store', $plan) }}" class="p-3 rounded border mb-3" style="background:var(--spa-surface-tint)">
                    @csrf
                    <div class="fw-bold mb-2" style="font-size:.84rem;color:var(--spa-secondary)"><i class="bi bi-plus-circle"></i> Registrar sesión realizada</div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label mb-1" style="font-size:.76rem">Fecha *</label>
                            <div class="input-group input-group-sm spa-datepicker">
                                <input type="text" class="form-control air-datepicker-input" readonly required value="{{ now()->format('d/m/Y') }}">
                                <input type="hidden" name="fecha" value="{{ now()->format('Y-m-d') }}">
                                <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                            </div>
                        </div>
                        <div class="col-6">
                            <label class="form-label mb-1" style="font-size:.76rem">Profesional</label>
                            <select name="profesional_id" class="form-select form-select-sm">
                                <option value="">— Sin especificar —</option>
                                @foreach($profesionales as $pr)
                                    <option value="{{ $pr->id }}" {{ auth()->id() === $pr->id ? 'selected' : '' }}>{{ $pr->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if($sucursales->isNotEmpty())
                        <div class="col-12">
                            <label class="form-label mb-1 d-block" style="font-size:.76rem">Sucursal</label>
                            <div class="spa-pill-group">
                                @foreach($sucursales as $s)
                                    @php $sc = $s->color ?: '#7a3d5e'; @endphp
                                    <label class="spa-radio-pill" style="--pill-color: {{ $sc }}">
                                        <input type="radio" name="cabina_id" value="{{ $s->id }}" {{ (int) ($plan->cabina_id ?: $sucursales->first()?->id) === (int) $s->id ? 'checked' : '' }}>
                                        <span><span class="spa-branch-dot" style="--branch-color: {{ $sc }}"></span>{{ $s->nombre }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        @endif
                        @if($citasCliente->isNotEmpty())
                        <div class="col-12">
                            <label class="form-label mb-1" style="font-size:.76rem">Vincular cita (opcional)</label>
                            <select name="cita_id" class="form-select form-select-sm">
                                <option value="">— Sin vincular a cita —</option>
                                @foreach($citasCliente as $ci)
                                    <option value="{{ $ci->id }}">{{ $ci->fecha->format('d/m/Y') }} {{ \Carbon\Carbon::parse($ci->hora_inicio)->format('H:i') }} · {{ $ci->estado_label }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="col-12">
                            <input type="text" name="nota" class="form-control form-control-sm" maxlength="255" placeholder="Nota opcional (ej. medidas, zona trabajada, evolución...)">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-spa-primary btn-sm w-100"><i class="bi bi-check-lg"></i> Descontar sesión</button>
                        </div>
                    </div>
                </form>
            @endif

            @if($plan->sesiones_previas > 0)
                <div class="p-2 px-3 rounded border mb-2 d-flex justify-content-between align-items-center" style="background:#f5f2f7;font-size:.83rem">
                    <span><i class="bi bi-clock-history text-spa-muted"></i> <strong>{{ $plan->sesiones_previas }} sesión(es) de prueba previas</strong> incluidas al iniciar el plan.</span>
                </div>
            @endif

            @if($plan->registros->isEmpty())
                <p class="text-spa-muted mb-0" style="font-size:.86rem">Aún no se registraron sesiones nuevas dentro de este plan.</p>
            @else
                <div class="d-flex flex-column gap-2">
                    @foreach($plan->registros as $idx => $reg)
                        <div class="p-2 px-3 rounded border d-flex justify-content-between align-items-start gap-2" style="font-size:.84rem">
                            <div>
                                <div>
                                    <span class="spa-badge dark me-1">Sesión {{ $plan->sesiones_previas + $idx + 1 }}</span>
                                    <strong>{{ $reg->fecha->format('d/m/Y') }}</strong>
                                    @if($reg->cita)
                                        <a href="{{ route('citas.show', $reg->cita) }}" class="ms-1 text-decoration-none" style="font-size:.78rem"><i class="bi bi-link-45deg"></i> Cita #{{ $reg->cita_id }}</a>
                                    @endif
                                </div>
                                <div class="text-spa-muted mt-1" style="font-size:.78rem">
                                    @if($reg->profesional)<i class="bi bi-person"></i> {{ $reg->profesional->name }}@endif
                                    @if($reg->cabina) · {{ $reg->cabina->nombre }}@endif
                                    @if($reg->nota)<div class="text-dark mt-1">{{ $reg->nota }}</div>@endif
                                </div>
                            </div>
                            @if($puedeRegistrarSesion)
                                <form method="POST" action="{{ route('planes.sesiones.destroy', [$plan, $reg]) }}" onsubmit="return confirm('¿Quitar esta sesión del plan?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger py-0 px-1" title="Quitar sesión"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Columna Pagos / Abonos --}}
    <div class="col-12 col-lg-6" id="pl-show-pagos">
        <div class="spa-card h-100">
            <h5 class="mb-3" style="color:var(--spa-secondary)"><i class="bi bi-wallet2 text-spa-primary"></i> Pagos y abonos</h5>

            @if($puedeCobrar && $plan->estado !== 'cancelado' && $saldo > 0.009)
                <form method="POST" action="{{ route('planes.abonos.store', $plan) }}" class="p-3 rounded border mb-3" style="background:var(--spa-surface-tint)" id="form-abono">
                    @csrf
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-2">
                        <span class="fw-bold" style="font-size:.84rem;color:var(--spa-secondary)"><i class="bi bi-cash-stack"></i> Registrar abono en Ventas/Caja</span>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-spa-secondary py-0 px-2" style="font-size:.72rem" onclick="setAbonoMonto({{ number_format($saldo, 2, '.', '') }})">Todo</button>
                            @if($restantes > 1)
                                <button type="button" class="btn btn-sm btn-spa-secondary py-0 px-2" style="font-size:.72rem" onclick="setAbonoMonto({{ number_format(min($saldo, $cuotaSug), 2, '.', '') }})">1 cuota</button>
                            @endif
                            <button type="button" class="btn btn-sm btn-spa-secondary py-0 px-2" style="font-size:.72rem" onclick="setAbonoMonto({{ number_format(round(($saldo / 2) * 10) / 10, 2, '.', '') }})">Mitad</button>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-5">
                            <label class="form-label mb-1" style="font-size:.76rem">Monto ({{ $sim }}) *</label>
                            <input type="number" step="0.10" min="0.10" max="{{ number_format($saldo, 2, '.', '') }}" name="monto" id="ab-monto" class="form-control form-control-sm" required value="{{ number_format(min($saldo, $cuotaSug), 2, '.', '') }}">
                        </div>
                        <div class="col-12 col-sm-7">
                            <label class="form-label mb-1 d-block" style="font-size:.76rem">Método de pago *</label>
                            <div class="spa-pill-group">
                                @foreach($metodosCatalogo as $k => $meta)
                                    <label class="spa-radio-pill" style="--pill-color: {{ $meta['color'] }}">
                                        <input type="radio" name="metodo_pago" value="{{ $k }}" class="ab-metodo-radio" {{ $primerMetodo === $k ? 'checked' : '' }} required>
                                        <span><i class="bi {{ $meta['ico'] }}"></i> {{ $meta['label'] }}</span>
                                    </label>
                                @endforeach
                                @if($permiteMixto)
                                    <label class="spa-radio-pill" style="--pill-color: var(--spa-primary-dark)">
                                        <input type="radio" name="metodo_pago" value="mixto" class="ab-metodo-radio" required>
                                        <span><i class="bi bi-intersect"></i> Mixto</span>
                                    </label>
                                @endif
                            </div>
                        </div>
                        @if($permiteMixto)
                        <div class="col-12 d-none" id="ab-mixto-box">
                            <div class="p-2 rounded border bg-white">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="fw-bold">Desglose mixto</small>
                                    <small id="ab-mixto-suma" class="tabular-nums"></small>
                                </div>
                                <div class="row g-2">
                                    @foreach(array_slice($metodosKeys, 0, 2) as $idx => $mk)
                                        <div class="col-6">
                                            <input type="hidden" name="pagos[{{ $idx }}][metodo]" value="{{ $mk }}" class="ab-mixto-input" disabled>
                                            <label class="form-label mb-0" style="font-size:.72rem">{{ $metodosCatalogo[$mk]['label'] }}</label>
                                            <input type="number" step="0.10" min="0" name="pagos[{{ $idx }}][monto]" class="form-control form-control-sm ab-mixto-monto ab-mixto-input" disabled value="0.00">
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @endif
                        @if($sucursales->isNotEmpty())
                        <div class="col-12">
                            <label class="form-label mb-1 d-block" style="font-size:.76rem">Sucursal (Caja) *</label>
                            <div class="spa-pill-group">
                                @foreach($sucursales as $s)
                                    @php $sc = $s->color ?: '#7a3d5e'; @endphp
                                    <label class="spa-radio-pill" style="--pill-color: {{ $sc }}">
                                        <input type="radio" name="cabina_id" value="{{ $s->id }}" {{ (int) ($plan->cabina_id ?: $sucursales->first()?->id) === (int) $s->id ? 'checked' : '' }} required>
                                        <span><span class="spa-branch-dot" style="--branch-color: {{ $sc }}"></span>{{ $s->nombre }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        @endif
                        <div class="col-12">
                            <input type="text" name="nota" class="form-control form-control-sm" maxlength="255" placeholder="Nota opcional (ej. 2da cuota)">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-spa-primary btn-sm w-100"><i class="bi bi-cash-coin"></i> Cobrar abono</button>
                        </div>
                    </div>
                </form>
            @endif

            @if($plan->credito_previo > 0)
                <div class="p-2 px-3 rounded border mb-2 d-flex justify-content-between align-items-center" style="background:#f5f2f7;font-size:.83rem">
                    <span><i class="bi bi-clock-history text-spa-muted"></i> Pagado en pruebas previas</span>
                    <strong class="tabular-nums">{{ $sim }} {{ number_format($plan->credito_previo, 2) }}</strong>
                </div>
            @endif

            @if($plan->pagos->isEmpty())
                <p class="text-spa-muted mb-0" style="font-size:.86rem">Aún no se han registrado abonos en Ventas.</p>
            @else
                <div class="d-flex flex-column gap-2">
                    @foreach($plan->pagos as $pg)
                        @php $anulado = $pg->esta_anulado; @endphp
                        <div class="p-2 px-3 rounded border {{ $anulado ? 'opacity-75 bg-light' : '' }}" style="font-size:.84rem">
                            <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                <div>
                                    <strong class="tabular-nums {{ $anulado ? 'text-decoration-line-through text-muted' : 'text-success' }}">{{ $sim }} {{ number_format($pg->monto, 2) }}</strong>
                                    <span class="spa-badge {{ $anulado ? 'danger' : 'info' }} ms-1" style="font-size:.66rem">{{ $anulado ? 'Venta anulada' : $pg->metodo_label }}</span>
                                </div>
                                <small class="text-spa-muted tabular-nums">{{ $pg->fecha->format('d/m/Y H:i') }}</small>
                            </div>
                            <div class="text-spa-muted mt-1 d-flex justify-content-between align-items-center flex-wrap gap-1" style="font-size:.76rem">
                                <span>{{ $pg->nota ?: 'Abono al plan' }} · {{ $pg->user?->name ?? '—' }}</span>
                                @if($pg->venta)
                                    <a href="{{ route('ventas.show', $pg->venta) }}" class="text-decoration-none"><i class="bi bi-receipt"></i> {{ $pg->venta->numero }}</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<nav class="spa-float-nav d-lg-none" data-spa-float-nav>
    <button type="button" class="spa-float-step is-active" data-spa-jump="#pl-show-resumen"><span class="num">1</span> Resumen</button>
    <button type="button" class="spa-float-step" data-spa-jump="#pl-show-sesiones"><span class="num">2</span> Sesiones</button>
    <button type="button" class="spa-float-step" data-spa-jump="#pl-show-pagos"><span class="num">3</span> Pagos</button>
</nav>
@endsection

@push('scripts')
<script>
const abMonto = document.getElementById('ab-monto');
const abBox = document.getElementById('ab-mixto-box');
const abInputs = Array.from(document.querySelectorAll('.ab-mixto-input'));
const abMontos = Array.from(document.querySelectorAll('.ab-mixto-monto'));
const abSuma = document.getElementById('ab-mixto-suma');
const AB_SIM = @json($sim);

function syncAbonoMixto() {
    if (!abBox || !abMonto) return;
    const total = Math.max(0, parseFloat(abMonto.value || '0'));
    const isMixto = document.querySelector('.ab-metodo-radio:checked')?.value === 'mixto';
    abBox.classList.toggle('d-none', !isMixto);
    abInputs.forEach((el) => { el.disabled = !isMixto; });
    if (isMixto && abSuma) {
        const s = abMontos.reduce((a, el) => a + (parseFloat(el.value || '0') || 0), 0);
        const ok = Math.abs(s - total) < 0.01;
        abSuma.textContent = `${AB_SIM} ${s.toFixed(2)} / ${AB_SIM} ${total.toFixed(2)}`;
        abSuma.className = 'tabular-nums ' + (ok ? 'text-success fw-bold' : 'text-danger fw-bold');
    }
}
function splitAbonoMixto() {
    const n = abMontos.length;
    if (!abMonto || n < 2) return;
    const total = Math.max(0, parseFloat(abMonto.value || '0'));
    const steps = Math.floor(Math.round(total * 100) / 10);
    const base = Math.floor(steps / n);
    let usado = 0;
    abMontos.forEach((el, i) => {
        const parte = i < n - 1 ? base / 10 : Math.round((total - usado) * 100) / 100;
        el.value = Math.max(0, parte).toFixed(2);
        usado += Math.max(0, parte);
    });
    syncAbonoMixto();
}
function setAbonoMonto(val) {
    if (!abMonto) return;
    abMonto.value = Number(val).toFixed(2);
    if (document.querySelector('.ab-metodo-radio:checked')?.value === 'mixto') splitAbonoMixto();
    else syncAbonoMixto();
}
abMonto?.addEventListener('input', () => {
    if (document.querySelector('.ab-metodo-radio:checked')?.value === 'mixto') splitAbonoMixto();
    else syncAbonoMixto();
});
document.querySelectorAll('.ab-metodo-radio').forEach((r) => {
    r.addEventListener('change', () => {
        if (r.value === 'mixto' && r.checked) splitAbonoMixto();
        else syncAbonoMixto();
    });
});
abMontos.forEach((el, idx) => {
    el.addEventListener('input', () => {
        const total = Math.max(0, parseFloat(abMonto?.value || '0'));
        if (abMontos.length === 2) {
            const other = abMontos[idx === 0 ? 1 : 0];
            other.value = Math.max(0, Math.round((total - Math.max(0, parseFloat(el.value || '0'))) * 100) / 100).toFixed(2);
        }
        syncAbonoMixto();
    });
});
</script>
@endpush
