@extends('layouts.app')
@section('titulo', $cita->exists ? 'Editar cita' : 'Nueva cita')

@section('contenido')
@include('layouts.partials.errors')

<form method="POST" action="{{ $cita->exists ? route('citas.update', $cita) : route('citas.store') }}">
    @csrf @if($cita->exists) @method('PUT') @endif

    <div class="spa-card">
        <div class="spa-card-header">
            <h3><i class="bi bi-calendar-plus text-spa-primary"></i> {{ $cita->exists ? 'Editar cita' : 'Nueva cita' }}</h3>
            <a href="{{ route('citas.index') }}" class="btn btn-spa-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Cliente *</label>
                <select name="cliente_id" id="cliente_id" class="form-select" required onchange="actualizarBonosCliente()">
                    <option value="">— Selecciona cliente —</option>
                    @foreach($clientes as $cl)
                        <option value="{{ $cl->id }}" {{ (string) old('cliente_id', $cita->cliente_id) === (string) $cl->id ? 'selected' : '' }}>
                            {{ $cl->nombre_completo }} {{ $cl->telefono ? '· ' . $cl->telefono : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Tratamiento *</label>
                <select name="tratamiento_id" id="tratamiento_id" class="form-select" required>
                    <option value="" data-duracion="30">— Selecciona servicio —</option>
                    @php $serviciosCita = $cita->servicios()->first(); @endphp
                    @foreach($tratamientos as $t)
                        <option value="{{ $t->id }}" data-duracion="{{ (int) $t->duracion_min }}" {{ (string) old('tratamiento_id', $serviciosCita?->tratamiento_id) === (string) $t->id ? 'selected' : '' }}>
                            {{ $t->nombre }} · {{ $t->duracion_min }} min · {{ $configEmpresa?->simbolo_moneda ?? 'Bs' }} {{ number_format($t->precio, 2) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Fecha *</label>
                @php $fechaVal = old('fecha', $cita->fecha instanceof \Carbon\CarbonInterface ? $cita->fecha->format('Y-m-d') : ($cita->fecha ? \Carbon\Carbon::parse($cita->fecha)->format('Y-m-d') : '')); @endphp
                <div class="input-group spa-datepicker"
                     @if(!$cita->exists) data-min-date="today" @endif
                     @if(!empty($configAgenda['dias_laborales'])) data-dias-laborales="{{ implode(',', $configAgenda['dias_laborales']) }}" @endif>
                    <input type="text" class="form-control air-datepicker-input" required readonly placeholder="dd/mm/aaaa"
                           value="{{ $fechaVal ? \Carbon\Carbon::parse($fechaVal)->format('d/m/Y') : '' }}">
                    <input type="hidden" name="fecha" value="{{ $fechaVal }}">
                    <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                </div>
                <small class="text-spa-muted" style="font-size:.74rem">
                    Días laborales: {{ implode(', ', array_map('ucfirst', $configAgenda['dias_laborales'] ?? [])) }}
                </small>
            </div>
            <div class="col-md-4">
                <label class="form-label">Hora inicio *</label>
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
                <small class="text-spa-muted" style="font-size:.74rem">
                    @if(!empty($configAgenda['sin_horario']))
                        Sin límite de horario
                    @else
                        Horario: {{ $configAgenda['hora_apertura'] }}–{{ $configAgenda['hora_cierre'] }}
                    @endif
                </small>
                <div id="aviso-horario" class="text-danger mt-1 d-none" style="font-size:.78rem;font-weight:600"></div>
            </div>
            <div class="col-md-4">
                <label class="form-label">Estado *</label>
                <select name="estado" class="form-select" required>
                    @foreach(['pendiente'=>'Pendiente','confirmada'=>'Confirmada','realizada'=>'Realizada','cancelada'=>'Cancelada','no_show'=>'No asistió'] as $v=>$l)
                        <option value="{{ $v }}" {{ old('estado', $cita->estado ?? 'pendiente') === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12">
                <label class="form-label"><i class="bi bi-building text-spa-primary"></i> Sucursal</label>
                <select name="cabina_id" class="form-select">
                    <option value="">— Sin asignar —</option>
                    @foreach($cabinas as $c)
                        <option value="{{ $c->id }}" {{ (string) old('cabina_id', $cita->cabina_id) === (string) $c->id ? 'selected' : '' }}>{{ $c->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12">
                <label class="form-label"><i class="bi bi-gift text-spa-primary"></i> Pagar con bono (opcional)</label>
                <select name="bono_id" id="bono_id" class="form-select">
                    <option value="">— No usar bono —</option>
                </select>
                <small id="bono-help" class="text-spa-muted" style="font-size:.78rem">
                    La sesión no se descuenta al agendar: se descontará automáticamente al marcar la cita como <strong>Realizada</strong>.
                </small>
            </div>

            <div class="col-12">
                <label class="form-label">Notas</label>
                <textarea name="notas" class="form-control" rows="3">{{ old('notas', $cita->notas) }}</textarea>
            </div>
        </div>

        <hr style="border-color:var(--spa-border-soft)">
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('citas.index') }}" class="btn btn-spa-secondary">Cancelar</a>
            <button class="btn btn-spa-primary"><i class="bi bi-save"></i> Guardar cita</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    const BONOS_DISPONIBLES = @json($bonosDisponibles);
    const BONO_ACTUAL = @json(old('bono_id', $cita->bono_id));

    function actualizarBonosCliente(seleccionarInicial = false) {
        const clienteId = document.getElementById('cliente_id').value;
        const select = document.getElementById('bono_id');
        const help = document.getElementById('bono-help');
        const valorPrevio = seleccionarInicial ? String(BONO_ACTUAL || '') : select.value;

        select.innerHTML = '<option value="">— No usar bono —</option>';

        if (!clienteId) {
            select.disabled = true;
            help.textContent = 'Selecciona un cliente para ver sus bonos activos.';
            return;
        }

        const delCliente = BONOS_DISPONIBLES.filter(b => String(b.cliente_id) === String(clienteId));
        if (delCliente.length === 0) {
            select.disabled = true;
            help.textContent = 'Este cliente no tiene bonos activos con sesiones disponibles.';
            return;
        }

        select.disabled = false;
        delCliente.forEach(b => {
            const opt = document.createElement('option');
            opt.value = b.id;
            const venceTxt = b.vence ? ` · Vence ${b.vence}` : '';
            opt.textContent = `${b.codigo} · ${b.nombre} (${b.sesiones_restantes}/${b.sesiones_total} disp.${venceTxt})`;
            if (valorPrevio && String(b.id) === valorPrevio) {
                opt.selected = true;
            }
            select.appendChild(opt);
        });

        help.innerHTML = 'La sesión no se descuenta al agendar: se descontará automáticamente al marcar la cita como <strong>Realizada</strong>.';
    }

    const CONFIG_AGENDA = @json($configAgenda);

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

    function validarHorarioEnVivo() {
        const aviso = document.getElementById('aviso-horario');
        const inputHora = document.getElementById('hora_inicio');
        const selectTrat = document.getElementById('tratamiento_id');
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
        const opt = selectTrat ? selectTrat.options[selectTrat.selectedIndex] : null;
        const duracion = parseInt(opt?.dataset?.duracion || '30', 10) || 30;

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
        actualizarBonosCliente(true);
        validarHorarioEnVivo();

        const inputHora = document.getElementById('hora_inicio');
        const selectTrat = document.getElementById('tratamiento_id');
        if (inputHora) {
            inputHora.addEventListener('change', validarHorarioEnVivo);
            inputHora.addEventListener('input', validarHorarioEnVivo);
            if (window.jQuery) {
                window.jQuery(inputHora).on('change input', validarHorarioEnVivo);
            }
        }
        if (selectTrat) {
            selectTrat.addEventListener('change', validarHorarioEnVivo);
        }
    });
</script>
@endpush
