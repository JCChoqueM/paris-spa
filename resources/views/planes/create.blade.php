@extends('layouts.app')
@section('titulo', 'Nuevo plan de sesiones')

@section('contenido')
@php
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $tratPreObj = $tratamientoPre ? $tratamientos->firstWhere('id', $tratamientoPre) : null;
    $metodosKeys = array_keys($metodosCatalogo);
    $primerMetodo = $metodosKeys[0] ?? 'efectivo';
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <a href="{{ route('planes.index') }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-arrow-left"></i> Volver a planes</a>
    <small class="text-spa-muted">Define el paquete, el descuento, sesiones ya probadas y si hoy deja un abono.</small>
</div>

<form method="POST" action="{{ route('planes.store') }}" id="form-plan">
    @csrf
    <div class="row g-3 align-items-start">
        <div class="col-12 col-lg-8">
            {{-- 1. Cliente --}}
            <div class="spa-card mb-3" id="pl-sec-cliente">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="mb-0" style="color:var(--spa-secondary)"><i class="bi bi-person-heart text-spa-primary"></i> 1. Cliente *</h5>
                    <a href="{{ route('clientes.create', ['volver_a' => 'citas.index']) }}" class="btn btn-sm btn-spa-secondary py-0 px-2" style="font-size:.76rem">
                        <i class="bi bi-person-plus"></i> Nuevo cliente
                    </a>
                </div>
                <div id="pl-client-picker" class="spa-client-picker">
                    <input type="hidden" name="cliente_id" data-cp-input value="{{ old('cliente_id', $clientePre) }}">
                    <div data-cp-search-area>
                        <div class="spa-search-box">
                            <i class="bi bi-search spa-search-ico"></i>
                            <input type="text" class="form-control" data-cp-search placeholder="Escribe para buscar cliente por nombre, teléfono o correo..." autocomplete="off">
                            <button type="button" class="spa-search-clear d-none" data-cp-clear aria-label="Limpiar"><i class="bi bi-x-lg"></i></button>
                        </div>
                        <div class="spa-client-dd d-none" data-cp-dropdown>
                            <div class="spa-client-dd-head"><span data-cp-count>0 clientes</span></div>
                            <div class="spa-client-dd-list" data-cp-list role="listbox"></div>
                        </div>
                    </div>
                    <div class="spa-client-selected d-none" data-cp-selected>
                        <span class="spa-client-avatar" data-cp-avatar>—</span>
                        <div class="spa-client-selected-main">
                            <div class="spa-client-selected-name" data-cp-name>—</div>
                            <div class="spa-client-selected-meta" data-cp-meta></div>
                        </div>
                        <button type="button" class="btn btn-sm btn-spa-secondary" data-cp-change>Cambiar</button>
                    </div>
                    <div class="spa-allergy-note d-none" data-cp-allergy>
                        <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0"></i>
                        <div><strong>Alergias / contraindicaciones:</strong> <span data-cp-allergy-text></span></div>
                    </div>
                </div>
                @error('cliente_id')<small class="text-danger d-block mt-1">{{ $message }}</small>@enderror
            </div>

            {{-- 2. Tratamiento, sesiones y descuento --}}
            <div class="spa-card mb-3" id="pl-sec-plan">
                <h5 class="mb-3" style="color:var(--spa-secondary)"><i class="bi bi-layers text-spa-primary"></i> 2. Tratamiento, sesiones y descuento</h5>
                <div class="row g-3">
                    <div class="col-12 col-md-7">
                        <label class="form-label">Tratamiento base (opcional)</label>
                        <select name="tratamiento_id" id="pl-trat" class="form-select">
                            <option value="">— Personalizado / sin vincular —</option>
                            @foreach($tratamientos as $t)
                                <option value="{{ $t->id }}"
                                        data-nombre="{{ $t->nombre }}"
                                        data-precio="{{ (float) $t->precio }}"
                                        {{ (string) old('tratamiento_id', $tratamientoPre) === (string) $t->id ? 'selected' : '' }}>
                                    {{ $t->nombre }} ({{ $sim }} {{ number_format((float) $t->precio, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-5">
                        <label class="form-label">Nombre del plan</label>
                        <input type="text" name="titulo" id="pl-titulo" class="form-control" maxlength="150"
                               value="{{ old('titulo', $tratPreObj ? $tratPreObj->nombre . ' · 6 sesiones' : '') }}"
                               placeholder="Ej. Reductor abdominal · 10 sesiones">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label d-block">Cantidad total de sesiones *</label>
                        <div class="spa-pill-group mb-2">
                            @foreach([4, 6, 8, 10, 12] as $n)
                                <button type="button" class="btn btn-sm btn-spa-secondary py-0 px-2 pl-ses-preset" data-val="{{ $n }}">{{ $n }}</button>
                            @endforeach
                        </div>
                        <input type="number" name="sesiones_total" id="pl-ses-total" class="form-control" min="1" max="200" required value="{{ old('sesiones_total', 6) }}">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Precio regular por sesión ({{ $sim }}) *</label>
                        <input type="number" step="0.10" min="0" name="precio_unitario_ref" id="pl-precio-ref" class="form-control" required
                               value="{{ old('precio_unitario_ref', $tratPreObj ? number_format((float) $tratPreObj->precio, 2, '.', '') : '0.00') }}">
                        <small class="text-spa-muted">Se usa para calcular el total sin descuento y mostrar el ahorro.</small>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label d-block">Descuento por paquete</label>
                        <div class="input-group">
                            <select name="descuento_tipo" id="pl-desc-tipo" class="form-select" style="max-width:110px">
                                <option value="monto" {{ old('descuento_tipo', 'monto') === 'monto' ? 'selected' : '' }}>{{ $sim }}</option>
                                <option value="porcentaje" {{ old('descuento_tipo') === 'porcentaje' ? 'selected' : '' }}>%</option>
                            </select>
                            <input type="number" step="0.10" min="0" name="descuento_valor" id="pl-desc-val" class="form-control" value="{{ old('descuento_valor', '0') }}">
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Sesiones de prueba ya hechas</label>
                        <input type="number" name="sesiones_previas" id="pl-ses-prev" class="form-control" min="0" max="200" value="{{ old('sesiones_previas', 0) }}">
                        <small class="text-spa-muted">Ej. si ya vino a probar 1 o 2 sesiones y ahora completa un plan.</small>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label">Ya pagado en sesiones previas ({{ $sim }})</label>
                        <input type="number" step="0.10" min="0" name="credito_previo" id="pl-credito-prev" class="form-control" value="{{ old('credito_previo', '0') }}">
                        <small class="text-spa-muted">Se descuenta del saldo sin duplicar ingresos ya registrados en Caja.</small>
                    </div>

                    @if($sucursales->isNotEmpty())
                    <div class="col-12 col-md-6">
                        <label class="form-label d-block">Sucursal del plan / caja</label>
                        <div class="spa-pill-group">
                            @foreach($sucursales as $s)
                                @php $sc = $s->color ?: '#7a3d5e'; @endphp
                                <label class="spa-radio-pill" style="--pill-color: {{ $sc }}">
                                    <input type="radio" name="cabina_id" value="{{ $s->id }}" {{ (string) old('cabina_id', $sucursales->first()?->id) === (string) $s->id ? 'checked' : '' }}>
                                    <span><span class="spa-branch-dot" style="--branch-color: {{ $sc }}"></span>{{ $s->nombre }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <div class="col-12">
                        <label class="form-label">Notas / acuerdo</label>
                        <textarea name="notas" class="form-control" rows="2" maxlength="2000" placeholder="Condiciones acordadas, frecuencia recomendada...">{{ old('notas') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- 3. Abono inicial opcional --}}
            <div class="spa-card" id="pl-sec-abono">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <h5 class="mb-0" style="color:var(--spa-secondary)"><i class="bi bi-cash-stack text-spa-primary"></i> 3. Abono inicial hoy (opcional)</h5>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-spa-secondary py-0 px-2" id="pl-abono-todo" style="font-size:.74rem">Todo el saldo</button>
                        <button type="button" class="btn btn-sm btn-spa-secondary py-0 px-2" id="pl-abono-mitad" style="font-size:.74rem">Mitad</button>
                        <button type="button" class="btn btn-sm btn-spa-secondary py-0 px-2" id="pl-abono-cero" style="font-size:.74rem">Bs 0</button>
                    </div>
                </div>
                <p class="text-spa-muted mb-3" style="font-size:.82rem">Si deja un pago hoy, se registrará automáticamente como venta del día en <strong>Ventas</strong> y <strong>Cierre de caja</strong>.</p>
                <div class="row g-3">
                    <div class="col-12 col-sm-5">
                        <label class="form-label">Monto a abonar hoy ({{ $sim }})</label>
                        <input type="number" step="0.10" min="0" name="abono_inicial" id="pl-abono" class="form-control" value="{{ old('abono_inicial', '0') }}">
                    </div>
                    <div class="col-12 col-sm-7">
                        <label class="form-label d-block">Método de pago</label>
                        <div class="spa-pill-group">
                            @foreach($metodosCatalogo as $k => $meta)
                                <label class="spa-radio-pill" style="--pill-color: {{ $meta['color'] }}">
                                    <input type="radio" name="metodo_pago" value="{{ $k }}" class="pl-metodo-radio" {{ old('metodo_pago', $primerMetodo) === $k ? 'checked' : '' }}>
                                    <span><i class="bi {{ $meta['ico'] }}"></i> {{ $meta['label'] }}</span>
                                </label>
                            @endforeach
                            @if($permiteMixto)
                                <label class="spa-radio-pill" style="--pill-color: var(--spa-primary-dark)">
                                    <input type="radio" name="metodo_pago" value="mixto" class="pl-metodo-radio" {{ old('metodo_pago') === 'mixto' ? 'checked' : '' }}>
                                    <span><i class="bi bi-intersect"></i> Mixto</span>
                                </label>
                            @endif
                        </div>
                    </div>
                    @if($permiteMixto)
                    <div class="col-12 d-none" id="pl-mixto-box">
                        <div class="p-2 px-3 rounded border" style="background:var(--spa-surface-tint)">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <small class="fw-bold" style="color:var(--spa-secondary)">Desglose pago mixto</small>
                                <small id="pl-mixto-suma" class="tabular-nums text-spa-muted"></small>
                            </div>
                            <div class="row g-2">
                                @foreach(array_slice($metodosKeys, 0, 2) as $idx => $mk)
                                    <div class="col-6">
                                        <input type="hidden" name="pagos[{{ $idx }}][metodo]" value="{{ $mk }}" class="pl-mixto-input" disabled>
                                        <label class="form-label mb-1" style="font-size:.76rem">{{ $metodosCatalogo[$mk]['label'] }}</label>
                                        <input type="number" step="0.10" min="0" name="pagos[{{ $idx }}][monto]" class="form-control form-control-sm pl-mixto-monto pl-mixto-input" data-idx="{{ $idx }}" disabled value="0.00">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif
                    <div class="col-12">
                        <input type="text" name="nota_abono" class="form-control form-control-sm" maxlength="255" placeholder="Nota opcional del abono inicial (ej. Seña / 1ra cuota)">
                    </div>
                </div>
            </div>
        </div>

        {{-- Resumen sticky --}}
        <div class="col-12 col-lg-4">
            <div class="spa-card" style="position:sticky;top:calc(var(--spa-topbar-h) + 14px)" id="pl-sec-resumen">
                <h5 class="mb-3" style="color:var(--spa-secondary)"><i class="bi bi-receipt text-spa-primary"></i> Resumen del plan</h5>
                <div class="d-flex justify-content-between mb-2" style="font-size:.88rem">
                    <span class="text-spa-muted">Sesiones:</span>
                    <strong class="tabular-nums" id="sum-ses">6 (0 previas)</strong>
                </div>
                <div class="d-flex justify-content-between mb-2" style="font-size:.88rem">
                    <span class="text-spa-muted">Total regular:</span>
                    <span class="tabular-nums" id="sum-sub">{{ $sim }} 0.00</span>
                </div>
                <div class="d-flex justify-content-between mb-2" style="font-size:.88rem">
                    <span class="text-spa-muted">Descuento:</span>
                    <span class="tabular-nums text-success" id="sum-desc">- {{ $sim }} 0.00</span>
                </div>
                <hr style="border-color:var(--spa-border-soft)">
                <div class="d-flex justify-content-between mb-2" style="font-size:1.05rem">
                    <strong>Total acordado:</strong>
                    <strong class="tabular-nums" style="color:var(--spa-primary-dark)" id="sum-total">{{ $sim }} 0.00</strong>
                </div>
                <div class="d-flex justify-content-between mb-1" style="font-size:.84rem">
                    <span class="text-spa-muted">Ya pagado (pruebas):</span>
                    <span class="tabular-nums" id="sum-cred">{{ $sim }} 0.00</span>
                </div>
                <div class="d-flex justify-content-between mb-2" style="font-size:.84rem">
                    <span class="text-spa-muted">Abono hoy (Caja):</span>
                    <span class="tabular-nums text-success fw-semibold" id="sum-abono">{{ $sim }} 0.00</span>
                </div>
                <div class="p-2 px-3 rounded d-flex justify-content-between align-items-center mb-3" style="background:var(--spa-surface-tint);border:1px solid var(--spa-border-soft)">
                    <span class="fw-bold" style="font-size:.86rem">Saldo pendiente:</span>
                    <strong class="tabular-nums text-danger" style="font-size:1.05rem" id="sum-saldo">{{ $sim }} 0.00</strong>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-spa-primary"><i class="bi bi-check2-circle"></i> Crear plan de sesiones</button>
                    <a href="{{ route('planes.index') }}" class="btn btn-spa-secondary">Cancelar</a>
                </div>
            </div>
        </div>
    </div>
</form>

<nav class="spa-float-nav d-lg-none" data-spa-float-nav>
    <button type="button" class="spa-float-step is-active" data-spa-jump="#pl-sec-cliente"><span class="num">1</span> Cliente</button>
    <button type="button" class="spa-float-step" data-spa-jump="#pl-sec-plan"><span class="num">2</span> Plan</button>
    <button type="button" class="spa-float-step" data-spa-jump="#pl-sec-abono"><span class="num">3</span> Abono</button>
    <button type="button" class="spa-float-step" data-spa-jump="#pl-sec-resumen"><span class="num">4</span> Resumen</button>
</nav>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const SIM = @json($sim);
    const clientes = @json($clientes);
    window.SpaUI?.initClientPicker({ root: '#pl-client-picker', clientes, allowEmpty: false });

    const selTrat = document.getElementById('pl-trat');
    const inpTitulo = document.getElementById('pl-titulo');
    const inpSes = document.getElementById('pl-ses-total');
    const inpPrev = document.getElementById('pl-ses-prev');
    const inpPrecio = document.getElementById('pl-precio-ref');
    const selDescTipo = document.getElementById('pl-desc-tipo');
    const inpDescVal = document.getElementById('pl-desc-val');
    const inpCred = document.getElementById('pl-credito-prev');
    const inpAbono = document.getElementById('pl-abono');
    const mixtoBox = document.getElementById('pl-mixto-box');
    const mixtoInputs = Array.from(document.querySelectorAll('.pl-mixto-input'));
    const mixtoMontos = Array.from(document.querySelectorAll('.pl-mixto-monto'));
    const mixtoSuma = document.getElementById('pl-mixto-suma');

    const fmt = (n) => `${SIM} ${(Number(n) || 0).toFixed(2)}`;

    function calc() {
        const ses = Math.max(1, parseInt(inpSes.value || '1', 10));
        const prev = Math.min(ses, Math.max(0, parseInt(inpPrev.value || '0', 10)));
        const precio = Math.max(0, parseFloat(inpPrecio.value || '0'));
        const sub = ses * precio;
        const dVal = Math.max(0, parseFloat(inpDescVal.value || '0'));
        const desc = selDescTipo.value === 'porcentaje' ? Math.min(sub, sub * (Math.min(100, dVal) / 100)) : Math.min(sub, dVal);
        const total = Math.max(0, sub - desc);
        const cred = Math.min(total, Math.max(0, parseFloat(inpCred.value || '0')));
        const saldoBase = Math.max(0, total - cred);
        const abono = Math.min(saldoBase, Math.max(0, parseFloat(inpAbono.value || '0')));
        const saldo = Math.max(0, saldoBase - abono);

        document.getElementById('sum-ses').textContent = `${ses} (${prev} previas)`;
        document.getElementById('sum-sub').textContent = fmt(sub);
        document.getElementById('sum-desc').textContent = `- ${fmt(desc)}`;
        document.getElementById('sum-total').textContent = fmt(total);
        document.getElementById('sum-cred').textContent = fmt(cred);
        document.getElementById('sum-abono').textContent = fmt(abono);
        document.getElementById('sum-saldo').textContent = fmt(saldo);
        syncMixto(abono);
        return { saldoBase, abono };
    }

    function syncMixto(abono) {
        if (!mixtoBox) return;
        const isMixto = document.querySelector('.pl-metodo-radio:checked')?.value === 'mixto' && abono > 0;
        mixtoBox.classList.toggle('d-none', !isMixto);
        mixtoInputs.forEach((el) => { el.disabled = !isMixto; });
        if (isMixto && mixtoMontos.length >= 2 && mixtoSuma) {
            const s = mixtoMontos.reduce((a, el) => a + (parseFloat(el.value || '0') || 0), 0);
            const ok = Math.abs(s - abono) < 0.01;
            mixtoSuma.textContent = `Suma: ${fmt(s)} / ${fmt(abono)}`;
            mixtoSuma.className = 'tabular-nums ' + (ok ? 'text-success fw-bold' : 'text-danger fw-bold');
        }
    }

    function splitMixto(abono) {
        const n = mixtoMontos.length;
        if (n < 2) return;
        const steps = Math.floor(Math.round(abono * 100) / 10);
        const base = Math.floor(steps / n);
        let usado = 0;
        mixtoMontos.forEach((el, i) => {
            const parte = i < n - 1 ? base / 10 : Math.round((abono - usado) * 100) / 100;
            el.value = Math.max(0, parte).toFixed(2);
            usado += Math.max(0, parte);
        });
        syncMixto(abono);
    }

    selTrat?.addEventListener('change', () => {
        const opt = selTrat.options[selTrat.selectedIndex];
        if (opt && opt.value) {
            inpPrecio.value = (parseFloat(opt.dataset.precio || '0')).toFixed(2);
            if (!inpTitulo.value.trim() || inpTitulo.dataset.auto === '1') {
                inpTitulo.value = `${opt.dataset.nombre} · ${inpSes.value || 6} sesiones`;
                inpTitulo.dataset.auto = '1';
            }
        }
        calc();
    });
    inpTitulo?.addEventListener('input', () => { inpTitulo.dataset.auto = '0'; });

    document.querySelectorAll('.pl-ses-preset').forEach((btn) => {
        btn.addEventListener('click', () => {
            inpSes.value = btn.dataset.val;
            const opt = selTrat?.options[selTrat.selectedIndex];
            if (opt && opt.value && (!inpTitulo.value.trim() || inpTitulo.dataset.auto === '1')) {
                inpTitulo.value = `${opt.dataset.nombre} · ${btn.dataset.val} sesiones`;
                inpTitulo.dataset.auto = '1';
            }
            calc();
        });
    });

    [inpSes, inpPrev, inpPrecio, selDescTipo, inpDescVal, inpCred, inpAbono].forEach((el) => {
        el?.addEventListener('input', calc);
        el?.addEventListener('change', calc);
    });
    document.querySelectorAll('.pl-metodo-radio').forEach((r) => {
        r.addEventListener('change', () => {
            const { abono } = calc();
            if (r.value === 'mixto' && r.checked) splitMixto(abono);
        });
    });
    mixtoMontos.forEach((el, idx) => {
        el.addEventListener('input', () => {
            const abono = Math.max(0, parseFloat(inpAbono.value || '0'));
            if (mixtoMontos.length === 2) {
                const other = mixtoMontos[idx === 0 ? 1 : 0];
                const val = Math.max(0, parseFloat(el.value || '0'));
                other.value = Math.max(0, Math.round((abono - val) * 100) / 100).toFixed(2);
            }
            syncMixto(abono);
        });
    });

    document.getElementById('pl-abono-todo')?.addEventListener('click', () => {
        const { saldoBase } = calc();
        inpAbono.value = saldoBase.toFixed(2);
        const { abono } = calc();
        if (document.querySelector('.pl-metodo-radio:checked')?.value === 'mixto') splitMixto(abono);
    });
    document.getElementById('pl-abono-mitad')?.addEventListener('click', () => {
        const { saldoBase } = calc();
        inpAbono.value = (Math.round((saldoBase / 2) * 10) / 10).toFixed(2);
        const { abono } = calc();
        if (document.querySelector('.pl-metodo-radio:checked')?.value === 'mixto') splitMixto(abono);
    });
    document.getElementById('pl-abono-cero')?.addEventListener('click', () => {
        inpAbono.value = '0';
        calc();
    });

    calc();
});
</script>
@endpush
