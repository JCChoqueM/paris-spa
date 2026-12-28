@extends('layouts.app')
@section('titulo', $cita->exists ? 'Editar cita' : 'Nueva cita')

@push('styles')
<style>
    .cita-form-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: .84rem;
        font-weight: 600;
        color: var(--spa-muted);
        text-decoration: none;
        margin-bottom: .75rem;
    }
    .cita-form-back:hover { color: var(--spa-primary-dark); }
    .cita-form-section {
        background: #fff;
        border: 1px solid var(--spa-border-soft);
        border-radius: var(--spa-radius);
        padding: 1rem 1.15rem;
        margin-bottom: .9rem;
        box-shadow: 0 2px 10px rgba(46, 28, 51, .04);
    }
    .cita-form-sec-head {
        display: flex;
        align-items: center;
        gap: .55rem;
        margin-bottom: .85rem;
        padding-bottom: .5rem;
        border-bottom: 1px solid var(--spa-border-soft);
    }
    .cita-step-num {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--spa-primary-dark), var(--spa-secondary));
        color: #fff;
        font-size: .75rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .cita-form-sec-head h5 {
        margin: 0;
        font-size: .96rem;
        font-weight: 700;
        color: var(--spa-secondary);
    }
    .cita-resumen-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .65rem 1.2rem;
        background: linear-gradient(135deg, var(--spa-surface-tint), #fff);
        border: 1.5px solid var(--spa-border);
        border-left: 5px solid var(--spa-primary-dark);
        border-radius: 12px;
        padding: .72rem 1rem;
        margin-bottom: .9rem;
    }
    .cita-resumen-items {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .4rem 1rem;
        font-size: .85rem;
        color: var(--spa-secondary);
    }
    .cita-resumen-items i { color: var(--spa-primary); }
    .cita-resumen-price-wrap {
        text-align: right;
    }
    .cita-resumen-price {
        font-size: 1.15rem;
        font-weight: 800;
        color: var(--spa-primary-darker);
        font-variant-numeric: tabular-nums;
        line-height: 1.15;
    }
    .cita-resumen-sub {
        font-size: .74rem;
        color: var(--spa-muted);
        font-variant-numeric: tabular-nums;
    }
    .cita-resumen-sub s { opacity: .75; }
    .cita-form-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: .55rem;
        margin-top: .25rem;
    }
    .trat-list {
        display: flex;
        flex-direction: column;
        gap: .4rem;
        margin-top: .55rem;
    }
    .trat-empty {
        border: 1px dashed var(--spa-border);
        border-radius: 10px;
        padding: .55rem .75rem;
        font-size: .78rem;
        color: var(--spa-muted);
        background: var(--spa-bg-light);
    }
    .trat-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .6rem;
        padding: .48rem .7rem;
        border-radius: 10px;
        border: 1px solid var(--spa-border-soft);
        background: #fff;
        box-shadow: 0 1px 4px rgba(46, 28, 51, .04);
    }
    .trat-item-main {
        min-width: 0;
        flex: 1;
    }
    .trat-item-name {
        font-size: .84rem;
        font-weight: 700;
        color: var(--spa-secondary-dark);
        line-height: 1.25;
    }
    .trat-item-meta {
        font-size: .73rem;
        color: var(--spa-muted);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .35rem;
    }
    .trat-item-right {
        display: flex;
        align-items: center;
        gap: .45rem;
        flex-shrink: 0;
    }
    .trat-item-price {
        font-size: .85rem;
        font-weight: 800;
        color: var(--spa-primary-darker);
        font-variant-numeric: tabular-nums;
        text-align: right;
    }
    .trat-item-price s {
        display: block;
        font-size: .7rem;
        font-weight: 500;
        color: var(--spa-muted);
    }
    .trat-remove-btn {
        width: 26px;
        height: 26px;
        border-radius: 7px;
        border: 1px solid var(--spa-border-soft);
        background: #fff;
        color: var(--spa-danger);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
    }
    .trat-remove-btn:hover {
        background: #fdecec;
        border-color: var(--spa-danger);
    }
    @media (max-width: 576px) {
        .cita-form-section { padding: .88rem .9rem; }
        .cita-form-actions .btn { flex: 1 1 auto; }
        .cita-resumen-price-wrap { text-align: left; }
    }
</style>
@endpush

@section('contenido')
@php
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $estaCobrada = !empty($citaYaCobrada);

    $tratamientosCatalogo = $tratamientos->map(fn ($t) => [
        'id'           => (int) $t->id,
        'nombre'       => $t->nombre,
        'duracion_min' => (int) $t->duracion_min,
        'precio'       => (float) $t->precio,
    ])->values();

    $tratamientosIniciales = old('tratamiento_ids');
    if ($tratamientosIniciales === null) {
        $tratamientosIniciales = old('tratamiento_id')
            ? [(int) old('tratamiento_id')]
            : ($cita->exists ? $cita->servicios->pluck('tratamiento_id')->filter()->map(fn ($id) => (int) $id)->values()->all() : []);
    } else {
        $tratamientosIniciales = collect($tratamientosIniciales)->map(fn ($id) => (int) $id)->filter()->values()->all();
    }
@endphp

<a href="{{ $cita->exists ? route('citas.show', $cita) : route('citas.index') }}" class="cita-form-back">
    <i class="bi bi-arrow-left"></i> {{ $cita->exists ? 'Volver a la cita #' . $cita->id : 'Volver a la agenda' }}
</a>

@include('layouts.partials.errors')

@if($estaCobrada)
    <div class="alert alert-info mb-3">
        <i class="bi bi-lock-fill"></i>
        <div>
            Esta cita ya fue cobrada en la venta
            <a href="{{ route('ventas.show', $citaYaCobrada) }}" class="fw-bold">{{ $citaYaCobrada->numero }}</a>.
            Para proteger el recibo, cliente y tratamientos están bloqueados. Si necesitas cambiarlos, anula primero la venta.
        </div>
    </div>
@endif

<form method="POST" action="{{ $cita->exists ? route('citas.update', $cita) : route('citas.store') }}" id="form-cita">
    @csrf @if($cita->exists) @method('PUT') @endif

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h3 style="margin:0;color:var(--spa-secondary-dark)">
                <i class="bi {{ $cita->exists ? 'bi-pencil-square' : 'bi-calendar-plus' }} text-spa-primary"></i>
                {{ $cita->exists ? 'Editar cita #' . $cita->id : 'Nueva cita' }}
            </h3>
            <small class="text-spa-muted">{{ $cita->exists ? 'Actualiza los datos, tratamientos, horario o estado de la cita.' : 'Completa los pasos para agendar uno o varios tratamientos en segundos.' }}</small>
        </div>
    </div>

    {{-- Sección 1: Cliente y tratamientos --}}
    <div class="cita-form-section">
        <div class="cita-form-sec-head">
            <span class="cita-step-num">1</span>
            <h5>Cliente y tratamientos</h5>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold" for="cliente_id">Cliente *</label>
                <select name="cliente_id" id="cliente_id" class="form-select" required {{ $estaCobrada ? 'disabled' : '' }}>
                    <option value="">— Selecciona cliente —</option>
                    @foreach($clientes as $cl)
                        <option value="{{ $cl->id }}" {{ (string) old('cliente_id', $cita->cliente_id) === (string) $cl->id ? 'selected' : '' }}>
                            {{ $cl->nombre_completo }}{{ $cl->telefono ? ' · ' . $cl->telefono : '' }}
                        </option>
                    @endforeach
                </select>
                @if($estaCobrada)
                    <input type="hidden" name="cliente_id" value="{{ $cita->cliente_id }}">
                @endif
            </div>

            <div class="col-md-6">
                <label class="form-label fw-semibold" for="tratamiento-picker">Tratamientos * <small class="text-spa-muted fw-normal">(puedes agregar varios)</small></label>
                @if(!$estaCobrada)
                    <div class="input-group">
                        <select id="tratamiento-picker" class="form-select">
                            <option value="">— Elegir tratamiento para agregar —</option>
                            @foreach($tratamientos as $t)
                                <option value="{{ $t->id }}">
                                    {{ $t->nombre }} · {{ $t->duracion_min }} min · {{ $sim }} {{ number_format($t->precio, 2) }}
                                </option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-spa-primary" id="btn-add-trat">
                            <i class="bi bi-plus-lg"></i> Agregar
                        </button>
                    </div>
                @endif

                <div id="tratamientos-lista" class="trat-list"></div>
                <div id="tratamientos-inputs"></div>
                <div id="aviso-tratamientos" class="text-danger mt-1 d-none" style="font-size:.77rem;font-weight:600"></div>
            </div>
        </div>
    </div>

    {{-- Sección 2: Fecha, hora, sucursal y estado --}}
    <div class="cita-form-section">
        <div class="cita-form-sec-head">
            <span class="cita-step-num">2</span>
            <h5>Fecha, hora y sucursal</h5>
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Fecha *</label>
                @php $fechaVal = old('fecha', $cita->fecha instanceof \Carbon\CarbonInterface ? $cita->fecha->format('Y-m-d') : ($cita->fecha ? \Carbon\Carbon::parse($cita->fecha)->format('Y-m-d') : '')); @endphp
                <div class="input-group spa-datepicker"
                     @if(!$cita->exists) data-min-date="today" @endif
                     @if(!empty($configAgenda['dias_laborales'])) data-dias-laborales="{{ implode(',', $configAgenda['dias_laborales']) }}" @endif>
                    <input type="text" class="form-control air-datepicker-input" required readonly placeholder="dd/mm/aaaa"
                           value="{{ $fechaVal ? \Carbon\Carbon::parse($fechaVal)->format('d/m/Y') : '' }}">
                    <input type="hidden" name="fecha" value="{{ $fechaVal }}">
                    <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                </div>
                <small class="text-spa-muted" style="font-size:.73rem">
                    Laborales: {{ implode(', ', array_map('ucfirst', $configAgenda['dias_laborales'] ?? [])) }}
                </small>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" for="hora_inicio">Hora inicio *</label>
                <div class="input-group clockpicker"
                     @if(empty($configAgenda['sin_horario']) && !empty($configAgenda['hora_apertura']) && !empty($configAgenda['hora_cierre']))
                         data-hora-apertura="{{ $configAgenda['hora_apertura'] }}"
                         data-hora-cierre="{{ $configAgenda['hora_cierre'] }}"
                     @endif>
                    <input type="text" name="hora_inicio" id="hora_inicio" class="form-control clockpicker-input" required readonly
                           pattern="([01]\d|2[0-3]):[0-5]\d" placeholder="HH:mm"
                           value="{{ old('hora_inicio', \Carbon\Carbon::parse($cita->hora_inicio ?? '10:00')->format('H:i')) }}">
                    <span class="input-group-text input-group-addon"><i class="bi bi-clock"></i></span>
                </div>
                <small class="text-spa-muted" style="font-size:.73rem">
                    @if(!empty($configAgenda['sin_horario']))
                        Sin límite de horario
                    @else
                        Horario: {{ $configAgenda['hora_apertura'] }}–{{ $configAgenda['hora_cierre'] }}
                    @endif
                </small>
                <div id="aviso-horario" class="text-danger mt-1 d-none" style="font-size:.78rem;font-weight:600"></div>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold" for="estado">Estado *</label>
                @php
                    $estadosPermitidos = $estaCobrada
                        ? ['pendiente' => 'Pendiente', 'confirmada' => 'Confirmada', 'realizada' => 'Realizada']
                        : ['pendiente' => 'Pendiente', 'confirmada' => 'Confirmada', 'realizada' => 'Realizada', 'cancelada' => 'Cancelada', 'no_show' => 'No asistió'];
                @endphp
                <select name="estado" id="estado" class="form-select" required>
                    @foreach($estadosPermitidos as $v => $l)
                        <option value="{{ $v }}" {{ old('estado', $cita->estado ?? 'pendiente') === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12">
                <label class="form-label fw-semibold" for="cabina_id"><i class="bi bi-building text-spa-primary"></i> Sucursal</label>
                <select name="cabina_id" id="cabina_id" class="form-select">
                    <option value="">— Sin asignar —</option>
                    @foreach($cabinas as $c)
                        <option value="{{ $c->id }}" {{ (string) old('cabina_id', $cita->cabina_id) === (string) $c->id ? 'selected' : '' }}>{{ $c->nombre }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- Sección 3: Notas --}}
    <div class="cita-form-section">
        <div class="cita-form-sec-head">
            <span class="cita-step-num">3</span>
            <h5>Notas (opcional)</h5>
        </div>
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label fw-semibold" for="notas">Notas</label>
                <textarea name="notas" id="notas" class="form-control" rows="2" placeholder="Preferencias del cliente, alergias o recordatorios...">{{ old('notas', $cita->notas) }}</textarea>
            </div>
        </div>
    </div>

    {{-- Resumen en vivo --}}
    <div id="cita-resumen-bar" class="cita-resumen-bar d-none">
        <div class="cita-resumen-items">
            <span><i class="bi bi-flower2"></i> <strong id="res-cant">—</strong></span>
            <span><i class="bi bi-clock"></i> <strong id="res-horario">—</strong></span>
            <span><i class="bi bi-hourglass-split"></i> <strong id="res-duracion">—</strong></span>
        </div>
        <div class="cita-resumen-price-wrap">
            <div class="cita-resumen-price" id="res-precio">{{ $sim }} 0.00</div>
            <div class="cita-resumen-sub d-none" id="res-precio-sub"></div>
        </div>
    </div>

    <div class="cita-form-actions">
        <a href="{{ $cita->exists ? route('citas.show', $cita) : route('citas.index') }}" class="btn btn-spa-secondary">Cancelar</a>
        <button type="submit" class="btn btn-spa-primary">
            <i class="bi bi-check2-circle"></i> {{ $cita->exists ? 'Guardar cambios' : 'Agendar cita' }}
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const TRATAMIENTOS_CATALOGO = @json($tratamientosCatalogo);
    const TRAT_MAP = new Map(TRATAMIENTOS_CATALOGO.map(t => [Number(t.id), t]));
    const CITA_COBRADA = @json($estaCobrada);
    const SIM_FORM = @json($sim);
    const CONFIG_AGENDA = @json($configAgenda);

    let tratamientosSeleccionados = @json($tratamientosIniciales).map(Number).filter(id => TRAT_MAP.has(id));

    function horaAMinutos(hhmm) {
        if (!hhmm || !/^\d{2}:\d{2}$/.test(hhmm)) return null;
        const [h, m] = hhmm.split(':').map(Number);
        return h * 60 + m;
    }

    function minutosAHora(min) {
        const mod = ((min % 1440) + 1440) % 1440;
        const h = String(Math.floor(mod / 60)).padStart(2, '0');
        const m = String(mod % 60).padStart(2, '0');
        return `${h}:${m}`;
    }

    function renderizarTratamientos() {
        const lista = document.getElementById('tratamientos-lista');
        const inputs = document.getElementById('tratamientos-inputs');
        if (!lista || !inputs) return;

        lista.innerHTML = '';
        inputs.innerHTML = '';

        if (tratamientosSeleccionados.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'trat-empty';
            empty.textContent = 'Aún no agregaste tratamientos. Elige uno arriba y pulsa "Agregar".';
            lista.appendChild(empty);
        } else {
            tratamientosSeleccionados.forEach((id, idx) => {
                const t = TRAT_MAP.get(Number(id));
                if (!t) return;

                if (!CITA_COBRADA) {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'tratamiento_ids[]';
                    inp.value = String(t.id);
                    inputs.appendChild(inp);
                }

                const row = document.createElement('div');
                row.className = 'trat-item';

                const main = document.createElement('div');
                main.className = 'trat-item-main';

                const name = document.createElement('div');
                name.className = 'trat-item-name';
                name.textContent = t.nombre;
                main.appendChild(name);

                const meta = document.createElement('div');
                meta.className = 'trat-item-meta';
                const dur = document.createElement('span');
                dur.innerHTML = `<i class="bi bi-clock"></i> ${t.duracion_min} min`;
                meta.appendChild(dur);
                main.appendChild(meta);

                const right = document.createElement('div');
                right.className = 'trat-item-right';

                const price = document.createElement('div');
                price.className = 'trat-item-price';
                price.textContent = `${SIM_FORM} ${t.precio.toFixed(2)}`;
                right.appendChild(price);

                if (!CITA_COBRADA) {
                    const btnDel = document.createElement('button');
                    btnDel.type = 'button';
                    btnDel.className = 'trat-remove-btn';
                    btnDel.title = 'Quitar tratamiento';
                    btnDel.setAttribute('aria-label', 'Quitar tratamiento');
                    btnDel.innerHTML = '<i class="bi bi-x-lg"></i>';
                    btnDel.addEventListener('click', () => {
                        tratamientosSeleccionados.splice(idx, 1);
                        renderizarTratamientos();
                        validarHorarioEnVivo();
                    });
                    right.appendChild(btnDel);
                }

                row.appendChild(main);
                row.appendChild(right);
                lista.appendChild(row);
            });
        }

        const avisoTrat = document.getElementById('aviso-tratamientos');
        if (avisoTrat && tratamientosSeleccionados.length > 0) {
            avisoTrat.classList.add('d-none');
            avisoTrat.textContent = '';
        }
    }

    function agregarTratamiento(tratId) {
        const idNum = Number(tratId);
        if (!idNum || !TRAT_MAP.has(idNum)) return false;
        tratamientosSeleccionados.push(idNum);
        renderizarTratamientos();
        validarHorarioEnVivo();
        return true;
    }

    function totalesTratamientos() {
        let duracion = 0;
        let total = 0;
        tratamientosSeleccionados.forEach(id => {
            const t = TRAT_MAP.get(Number(id));
            if (!t) return;
            duracion += Number(t.duracion_min || 0);
            total += Number(t.precio || 0);
        });
        return {
            cantidad: tratamientosSeleccionados.length,
            duracion: duracion || 0,
            total: Math.round(total * 100) / 100,
        };
    }

    function actualizarResumen() {
        const bar = document.getElementById('cita-resumen-bar');
        const inputHora = document.getElementById('hora_inicio');
        if (!bar) return;

        const info = totalesTratamientos();
        if (info.cantidad === 0) {
            bar.classList.add('d-none');
            return;
        }

        const iniMin = inputHora ? horaAMinutos(inputHora.value) : null;
        document.getElementById('res-cant').textContent = `${info.cantidad} tratamiento${info.cantidad === 1 ? '' : 's'}`;
        document.getElementById('res-horario').textContent = iniMin !== null
            ? `${minutosAHora(iniMin)} → ${minutosAHora(iniMin + info.duracion)}`
            : 'Selecciona hora';
        document.getElementById('res-duracion').textContent = `${info.duracion} min`;

        const precioEl = document.getElementById('res-precio');
        const subEl = document.getElementById('res-precio-sub');
        precioEl.textContent = `${SIM_FORM} ${info.total.toFixed(2)}`;
        subEl.classList.add('d-none');
        subEl.textContent = '';

        bar.classList.remove('d-none');
    }

    function validarHorarioEnVivo() {
        actualizarResumen();
        const aviso = document.getElementById('aviso-horario');
        const inputHora = document.getElementById('hora_inicio');
        if (!aviso || !inputHora) return;

        if (CONFIG_AGENDA.sin_horario || !CONFIG_AGENDA.hora_apertura || !CONFIG_AGENDA.hora_cierre) {
            aviso.classList.add('d-none');
            aviso.textContent = '';
            inputHora.classList.remove('is-invalid');
            return;
        }

        const inicioMin = horaAMinutos(inputHora.value);
        const aperturaMin = horaAMinutos(CONFIG_AGENDA.hora_apertura);
        const cierreMin = horaAMinutos(CONFIG_AGENDA.hora_cierre);
        const info = totalesTratamientos();
        const duracion = info.duracion || 30;

        if (inicioMin === null || aperturaMin === null || cierreMin === null) {
            aviso.classList.add('d-none');
            inputHora.classList.remove('is-invalid');
            return;
        }

        const finMin = inicioMin + duracion;
        if (inicioMin < aperturaMin || finMin > cierreMin) {
            aviso.textContent = `El horario de la cita (${minutosAHora(inicioMin)}–${minutosAHora(finMin)}) debe estar dentro del horario laboral (${CONFIG_AGENDA.hora_apertura}–${CONFIG_AGENDA.hora_cierre}).`;
            aviso.classList.remove('d-none');
            inputHora.classList.add('is-invalid');
        } else {
            aviso.classList.add('d-none');
            aviso.textContent = '';
            inputHora.classList.remove('is-invalid');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderizarTratamientos();
        validarHorarioEnVivo();

        const picker = document.getElementById('tratamiento-picker');
        const btnAdd = document.getElementById('btn-add-trat');
        if (btnAdd && picker) {
            btnAdd.addEventListener('click', () => {
                if (agregarTratamiento(picker.value)) {
                    picker.value = '';
                } else {
                    picker.focus();
                }
            });
            picker.addEventListener('keydown', e => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (agregarTratamiento(picker.value)) {
                        picker.value = '';
                    }
                }
            });
        }

        const inputHora = document.getElementById('hora_inicio');
        if (inputHora) {
            inputHora.addEventListener('change', validarHorarioEnVivo);
            inputHora.addEventListener('input', validarHorarioEnVivo);
            if (window.jQuery) {
                window.jQuery(inputHora).on('change input', validarHorarioEnVivo);
            }
        }

        const form = document.getElementById('form-cita');
        if (form && !CITA_COBRADA) {
            form.addEventListener('submit', e => {
                if (tratamientosSeleccionados.length === 0) {
                    e.preventDefault();
                    const avisoTrat = document.getElementById('aviso-tratamientos');
                    if (avisoTrat) {
                        avisoTrat.textContent = 'Debes agregar al menos un tratamiento.';
                        avisoTrat.classList.remove('d-none');
                    }
                    if (picker) picker.focus();
                }
            });
        }
    });
</script>
@endpush
