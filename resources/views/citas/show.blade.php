@extends('layouts.app')
@section('titulo', 'Cita #' . $cita->id)

@section('contenido')
@php
    $sim = $configEmpresa?->simbolo_moneda ?? 'Bs';
    $user = auth()->user();
    $puedeAgendar = $user?->tieneRol(['admin', 'recepcionista']) ?? false;
    $puedeCobrar = $user?->tieneRol(['admin', 'recepcionista', 'cajero']) ?? false;
    $puedeCambiarEstado = $user?->tieneRol(['admin', 'recepcionista', 'profesional']) ?? false;
@endphp

<div class="spa-card">
    <div class="spa-card-header">
        <div>
            <h3>
                <i class="bi bi-calendar-event text-spa-primary"></i> Cita del {{ $cita->fecha->locale('es')->isoFormat('D [de] MMMM YYYY') }}
            </h3>
            <small class="text-spa-muted">{{ \Carbon\Carbon::parse($cita->hora_inicio)->format('H:i') }} — {{ \Carbon\Carbon::parse($cita->hora_fin)->format('H:i') }}</small>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if($puedeCobrar)
                @if($cita->ventaActiva)
                    <a href="{{ route('ventas.show', $cita->ventaActiva) }}" class="btn btn-sm" style="background:var(--spa-success);color:#fff;align-self:center">
                        <i class="bi bi-receipt"></i> Cobrada ({{ $cita->ventaActiva->numero }})
                    </a>
                @elseif(!in_array($cita->estado, ['cancelada', 'no_show'], true))
                    <a href="{{ route('ventas.tpv', ['cita_id' => $cita->id]) }}" class="btn" style="background:var(--spa-success);color:#fff">
                        <i class="bi bi-cash-coin"></i> {{ $cita->bono || $cita->bonoConsumo ? 'Cobrar (con bono)' : 'Cobrar' }}
                    </a>
                @endif
            @endif
            @if($puedeAgendar && !in_array($cita->estado, ['cancelada', 'no_show', 'realizada'], true))
                <button type="button" class="btn btn-spa-secondary" data-bs-toggle="modal" data-bs-target="#modalReprogramar">
                    <i class="bi bi-calendar2-range"></i> Reprogramar
                </button>
            @endif
            @if($puedeAgendar)
                <a href="{{ route('citas.edit', $cita) }}" class="btn btn-spa-primary"><i class="bi bi-pencil"></i> Editar</a>
            @endif
            <a href="{{ route('citas.index') }}" class="btn btn-spa-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <h5 style="color:var(--spa-secondary)">Cliente</h5>
            <p>
                <strong style="font-size:1.05rem">{{ $cita->cliente?->nombre_completo }}</strong><br>
                @if($cita->cliente?->telefono)<i class="bi bi-telephone"></i> {{ $cita->cliente->telefono }}<br>@endif
                @if($cita->cliente?->email)<small class="text-spa-muted"><i class="bi bi-envelope"></i> {{ $cita->cliente->email }}</small>@endif
            </p>
            <a href="{{ route('clientes.show', $cita->cliente) }}" class="btn btn-spa-secondary btn-sm"><i class="bi bi-person"></i> Ver ficha completa</a>
        </div>

        <div class="col-md-6">
            <h5 style="color:var(--spa-secondary)">Detalles</h5>
            <div class="table-responsive">
                <table class="table" style="font-size:.92rem">
                <tr>
                    <td>Sucursal</td>
                    <td>
                        @if($cita->cabina)
                            @php
                                $sucCol = $cita->cabina->color ?: '#7a3d5e';
                                $h = ltrim($sucCol, '#');
                                $sucBg = strlen($h) === 6
                                    ? sprintf('#%02x%02x%02x', (int) round(hexdec(substr($h,0,2))*0.24 + 255*0.76), (int) round(hexdec(substr($h,2,2))*0.24 + 255*0.76), (int) round(hexdec(substr($h,4,2))*0.24 + 255*0.76))
                                    : '#f3e8ef';
                            @endphp
                            <span style="display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:999px;background:{{ $sucBg }};border:2px solid {{ $sucCol }};font-weight:700;font-size:.9rem;color:#1f1024;box-shadow:0 2px 5px rgba(0,0,0,.10)">
                                <i class="bi bi-building-fill" style="color:{{ $sucCol }}"></i>
                                {{ $cita->cabina->nombre }}
                            </span>
                        @else
                            <strong>—</strong>
                        @endif
                    </td>
                </tr>
                @php
                    $descEstados = [
                        'pendiente'  => 'Pendiente de confirmación.',
                        'confirmada' => 'Confirmada por el cliente.',
                        'realizada'  => 'Servicio atendido y completado.',
                        'cancelada'  => 'Cita cancelada con anticipación.',
                        'no_show'    => 'El cliente no se presentó a la cita.',
                    ];
                @endphp
                <tr>
                    <td>Estado</td>
                    <td>
                        <span class="spa-badge {{ $cita->estado_badge }}">{{ $cita->estado_label }}</span>
                        <div style="font-size:.76rem;color:var(--spa-muted);margin-top:2px">
                            {{ $descEstados[$cita->estado] ?? '' }}
                        </div>
                    </td>
                </tr>
                @if($cita->estado === 'realizada' && $cita->profesional)
                    <tr>
                        <td>Atendida por</td>
                        <td>
                            <span style="display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;background:var(--spa-success-bg);color:#155d2c;font-weight:700;font-size:.86rem">
                                <i class="bi bi-person-check-fill"></i>
                                {{ $cita->profesional->name }}
                                <span style="font-size:.7rem;font-weight:600;opacity:.8">({{ ucfirst($cita->profesional->rol) }})</span>
                            </span>
                        </td>
                    </tr>
                @endif
                <tr><td>Total</td><td><strong>{{ $sim }} {{ number_format($cita->total, 2) }}</strong></td></tr>
                @php
                    $bonoMostrado = $cita->bonoConsumo?->bono ?? $cita->bono;
                @endphp
                @if($bonoMostrado)
                    <tr>
                        <td>Bono</td>
                        <td>
                            <a href="{{ route('bonos.show', $bonoMostrado) }}" style="font-weight:600">
                                <i class="bi bi-gift text-spa-primary"></i> <code>{{ $bonoMostrado->codigo }}</code>
                            </a>
                            <div style="font-size:.78rem;color:var(--spa-muted)">
                                {{ $bonoMostrado->nombre }} · {{ $bonoMostrado->sesiones_restantes }}/{{ $bonoMostrado->sesiones_total }} disp.
                            </div>
                            @if($cita->bonoConsumo)
                                <span class="spa-badge success" style="font-size:.68rem">Sesión descontada</span>
                            @else
                                <span class="spa-badge warning" style="font-size:.68rem">Se descontará al realizar</span>
                            @endif
                        </td>
                    </tr>
                @endif
                <tr><td>Creada por</td><td><small>{{ $cita->creadaPor?->name ?? '—' }} · {{ $cita->created_at->format('d/m/Y H:i') }}</small></td></tr>
                </table>
            </div>
        </div>

        <div class="col-12">
            <h5 style="color:var(--spa-secondary)">Servicios</h5>
            <div class="table-responsive">
                <table class="spa-table">
                    <thead><tr><th>Servicio</th><th>Duración</th><th>Precio</th></tr></thead>
                    <tbody>
                    @foreach($cita->servicios as $s)
                        <tr><td>{{ $s->descripcion }}</td><td>{{ $s->duracion_min }} min</td><td>{{ $sim }} {{ number_format($s->precio, 2) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($cita->reprogramaciones->isNotEmpty())
        <div class="col-12">
            <h5 style="color:var(--spa-secondary)"><i class="bi bi-clock-history"></i> Historial de reprogramaciones</h5>
            <div class="table-responsive">
                <table class="spa-table">
                    <thead>
                        <tr>
                            <th>Registrado</th>
                            <th>Horario anterior</th>
                            <th>Nuevo horario</th>
                            <th>Motivo</th>
                            <th>Por</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($cita->reprogramaciones as $rep)
                        <tr>
                            <td><small>{{ $rep->created_at->format('d/m/Y H:i') }}</small></td>
                            <td>
                                <span style="text-decoration:line-through;color:var(--spa-muted)">
                                    {{ $rep->fecha_anterior->format('d/m/Y') }}
                                    {{ substr((string) $rep->hora_inicio_anterior, 0, 5) }}–{{ substr((string) $rep->hora_fin_anterior, 0, 5) }}
                                </span>
                                @if($rep->cabinaAnterior && (int) $rep->cabina_anterior_id !== (int) $rep->cabina_nueva_id)
                                    <div style="font-size:.74rem;color:var(--spa-muted)">Suc.: {{ $rep->cabinaAnterior->nombre }}</div>
                                @endif
                            </td>
                            <td>
                                <strong>
                                    {{ $rep->fecha_nueva->format('d/m/Y') }}
                                    {{ substr((string) $rep->hora_inicio_nueva, 0, 5) }}–{{ substr((string) $rep->hora_fin_nueva, 0, 5) }}
                                </strong>
                                @if($rep->cabinaNueva && (int) $rep->cabina_anterior_id !== (int) $rep->cabina_nueva_id)
                                    <div style="font-size:.74rem;color:var(--spa-primary-dark)">Suc.: {{ $rep->cabinaNueva->nombre }}</div>
                                @endif
                            </td>
                            <td><small>{{ $rep->motivo ?? '—' }}</small></td>
                            <td><small>{{ $rep->user?->name ?? '—' }}</small></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @if($cita->notas)
        <div class="col-12">
            <div class="alert alert-info"><i class="bi bi-journal-text"></i><div><strong>Notas</strong><br>{{ $cita->notas }}</div></div>
        </div>
        @endif
    </div>

    @if($puedeCambiarEstado || $puedeAgendar)
    <hr style="border-color:var(--spa-border-soft)">

    {{-- Cambio rápido de estado --}}
    <div class="d-flex gap-2 flex-wrap align-items-center">
        @if($puedeCambiarEstado)
        <span style="font-weight:700;color:var(--spa-secondary);font-size:.86rem"><i class="bi bi-arrow-repeat"></i> Cambiar estado:</span>
        @foreach([
            'pendiente'  => ['col' => 'warning', 'icon' => 'bi-hourglass-split',   'lbl' => 'Pendiente',  'desc' => 'Ámbar · Pendiente de confirmación'],
            'confirmada' => ['col' => 'info',    'icon' => 'bi-check-circle',      'lbl' => 'Confirmada', 'desc' => 'Azul · Confirmada por el cliente'],
            'realizada'  => ['col' => 'success', 'icon' => 'bi-patch-check-fill',  'lbl' => 'Realizada',  'desc' => 'Verde · Atendida y completada'],
            'cancelada'  => ['col' => 'danger',  'icon' => 'bi-x-circle',          'lbl' => 'Cancelada',  'desc' => 'Rojo · Cancelada con anticipación'],
            'no_show'    => ['col' => 'noshow',  'icon' => 'bi-person-x-fill',     'lbl' => 'No asistió', 'desc' => 'Morado · El cliente no se presentó'],
        ] as $est => $meta)
            @if($cita->estado !== $est)
                <form action="{{ route('citas.estado', $cita) }}" method="POST" class="d-inline">
                    @csrf <input type="hidden" name="estado" value="{{ $est }}">
                    <button class="btn btn-sm btn-estado" title="{{ $meta['desc'] }}" style="background:var(--spa-{{ $meta['col'] }})">
                        <i class="bi {{ $meta['icon'] }}"></i> {{ $meta['lbl'] }}
                    </button>
                </form>
            @endif
        @endforeach
        @endif
        @if(auth()->user()?->esAdmin())
        <form action="{{ route('citas.destroy', $cita) }}" method="POST" class="ms-auto" onsubmit="return confirm('¿Eliminar esta cita?{{ $cita->bonoConsumo ? ' Se devolverá la sesión al bono vinculado.' : '' }}')">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-estado" style="background:var(--spa-danger)"><i class="bi bi-trash"></i> Eliminar</button>
        </form>
        @endif
    </div>
    @else
    <hr style="border-color:var(--spa-border-soft)">
    <div class="text-spa-muted" style="font-size:.85rem">
        <i class="bi bi-lock"></i>
        Vista de solo lectura según tu rol.
    </div>
    @endif
</div>

@if($puedeAgendar && !in_array($cita->estado, ['cancelada', 'no_show', 'realizada'], true))
<div class="modal fade" id="modalReprogramar" tabindex="-1" aria-labelledby="modalReprogramarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:var(--spa-radius)">
            <form method="POST" action="{{ route('citas.reprogramar', $cita) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalReprogramarLabel" style="color:var(--spa-secondary)">
                        <i class="bi bi-calendar2-range text-spa-primary"></i> Reprogramar cita #{{ $cita->id }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nueva fecha *</label>
                        @php $fechaRep = old('fecha', $cita->fecha->format('Y-m-d')); @endphp
                        <div class="input-group spa-datepicker"
                             data-min-date="today"
                             @if(!empty($configAgenda['dias_laborales'])) data-dias-laborales="{{ implode(',', $configAgenda['dias_laborales']) }}" @endif>
                            <input type="text" class="form-control air-datepicker-input" required readonly placeholder="dd/mm/aaaa"
                                   value="{{ \Carbon\Carbon::parse($fechaRep)->format('d/m/Y') }}">
                            <input type="hidden" name="fecha" value="{{ $fechaRep }}">
                            <span class="input-group-text input-group-addon"><i class="bi bi-calendar3"></i></span>
                        </div>
                        <small class="text-spa-muted" style="font-size:.73rem">
                            Laborales: {{ implode(', ', array_map('ucfirst', $configAgenda['dias_laborales'] ?? [])) }}
                        </small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nueva hora *</label>
                        @php $horaRep = old('hora_inicio', substr((string) $cita->hora_inicio, 0, 5)); @endphp
                        <div class="input-group clockpicker"
                             @if(empty($configAgenda['sin_horario']) && !empty($configAgenda['hora_apertura']) && !empty($configAgenda['hora_cierre']))
                                 data-hora-apertura="{{ $configAgenda['hora_apertura'] }}"
                                 data-hora-cierre="{{ $configAgenda['hora_cierre'] }}"
                             @endif>
                            <input type="text" name="hora_inicio" id="rep_hora_inicio" class="form-control clockpicker-input" required readonly
                                   pattern="([01]\d|2[0-3]):[0-5]\d" placeholder="HH:mm" value="{{ $horaRep }}">
                            <span class="input-group-text input-group-addon"><i class="bi bi-clock"></i></span>
                        </div>
                        <small class="text-spa-muted" style="font-size:.73rem">
                            @if(!empty($configAgenda['sin_horario']))
                                Sin límite de horario
                            @else
                                Horario: {{ $configAgenda['hora_apertura'] }}–{{ $configAgenda['hora_cierre'] }}
                            @endif
                        </small>
                        <div id="rep-aviso-horario" class="text-danger mt-1 d-none" style="font-size:.76rem;font-weight:600"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><i class="bi bi-building text-spa-primary"></i> Sucursal</label>
                        <select name="cabina_id" class="form-select">
                            <option value="">— Sin asignar —</option>
                            @foreach($cabinas as $cab)
                                <option value="{{ $cab->id }}" {{ (string) old('cabina_id', $cita->cabina_id) === (string) $cab->id ? 'selected' : '' }}>{{ $cab->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Motivo (opcional)</label>
                        <input type="text" name="motivo" class="form-control" maxlength="255" placeholder="Ej. Solicitud del cliente, cambio de horario..." value="{{ old('motivo') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-spa-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-spa-primary"><i class="bi bi-check2-circle"></i> Guardar reprogramación</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@if($puedeAgendar && !in_array($cita->estado, ['cancelada', 'no_show', 'realizada'], true))
@push('scripts')
<script>
    (function () {
        const cfg = @json($configAgenda);
        const duracion = {{ (int) ($cita->servicios->sum('duracion_min') ?: 30) }};

        function toMin(hhmm) {
            if (!hhmm || !/^\d{2}:\d{2}$/.test(hhmm)) return null;
            const [h, m] = hhmm.split(':').map(Number);
            return h * 60 + m;
        }
        function toHHMM(min) {
            const mod = ((min % 1440) + 1440) % 1440;
            return `${String(Math.floor(mod / 60)).padStart(2, '0')}:${String(mod % 60).padStart(2, '0')}`;
        }
        function validarRep() {
            const input = document.getElementById('rep_hora_inicio');
            const aviso = document.getElementById('rep-aviso-horario');
            if (!input || !aviso) return;

            if (cfg.sin_horario || !cfg.hora_apertura || !cfg.hora_cierre) {
                aviso.classList.add('d-none');
                input.classList.remove('is-invalid');
                return;
            }
            const ini = toMin(input.value);
            const ap = toMin(cfg.hora_apertura);
            const ci = toMin(cfg.hora_cierre);
            if (ini === null || ap === null || ci === null) {
                aviso.classList.add('d-none');
                input.classList.remove('is-invalid');
                return;
            }
            const fin = ini + duracion;
            if (ini < ap || fin > ci) {
                aviso.textContent = `El horario de la cita (${toHHMM(ini)}–${toHHMM(fin)}) debe estar dentro del horario laboral (${cfg.hora_apertura}–${cfg.hora_cierre}).`;
                aviso.classList.remove('d-none');
                input.classList.add('is-invalid');
            } else {
                aviso.classList.add('d-none');
                aviso.textContent = '';
                input.classList.remove('is-invalid');
            }
        }
        document.addEventListener('DOMContentLoaded', () => {
            const input = document.getElementById('rep_hora_inicio');
            if (!input) return;
            input.addEventListener('change', validarRep);
            input.addEventListener('input', validarRep);
            if (window.jQuery) window.jQuery(input).on('change input', validarRep);
            validarRep();
        });
    })();
</script>
@endpush
@endif
