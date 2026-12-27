<?php

namespace App\Http\Controllers;

use App\Models\Bono;
use App\Models\BonoConsumo;
use App\Models\Cabina;
use App\Models\Cita;
use App\Models\CitaReprogramacion;
use App\Models\CitaServicio;
use App\Models\Cliente;
use App\Models\ConfiguracionEmpresa;
use App\Models\Tratamiento;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CitaController extends Controller
{
    public function index(Request $request): View
    {
        $fechaInicio = $request->filled('inicio')
            ? Carbon::parse($request->input('inicio'))->startOfWeek()
            : Carbon::now()->startOfWeek();

        $fechaFin = $fechaInicio->copy()->addDays(6);

        $filtros = $this->extraerFiltros($request);
        $query = Cita::with(['cliente', 'profesional', 'cabina', 'bono', 'servicios'])
            ->whereBetween('fecha', [$fechaInicio->format('Y-m-d'), $fechaFin->format('Y-m-d')]);

        $this->aplicarFiltros($query, $filtros);

        $citas = $query->orderBy('hora_inicio')
            ->get()
            ->groupBy(fn ($c) => $c->fecha->format('Y-m-d'));

        $dias = collect();
        for ($i = 0; $i < 7; $i++) {
            $d = $fechaInicio->copy()->addDays($i);
            $dias->push([
                'fecha'     => $d->format('Y-m-d'),
                'dia'       => $d->locale('es')->isoFormat('dddd'),
                'numero'    => $d->format('d'),
                'mes'       => $d->locale('es')->isoFormat('MMM'),
                'es_hoy'    => $d->isToday(),
                'es_pasado' => $d->copy()->startOfDay()->lt(Carbon::today()),
                'citas'     => $citas[$d->format('Y-m-d')] ?? collect(),
            ]);
        }

        $queryBase = array_filter($filtros, fn ($v) => $v !== '' && $v !== null && $v !== false);

        return view('citas.index', array_merge([
            'dias'            => $dias,
            'inicio'          => $fechaInicio,
            'fin'             => $fechaFin,
            'semanaAnterior'  => $fechaInicio->copy()->subWeek()->format('Y-m-d'),
            'semanaSiguiente' => $fechaInicio->copy()->addWeek()->format('Y-m-d'),
            'hoyInicio'       => Carbon::now()->startOfWeek()->format('Y-m-d'),
            'filtros'         => $filtros,
            'queryBase'       => $queryBase,
            'hayFiltros'      => ! empty($queryBase),
        ], $this->catalogosFiltros()));
    }

    public function lista(Request $request): View
    {
        $filtros = $this->extraerFiltros($request);
        $query = Cita::with(['cliente', 'profesional', 'cabina', 'bono', 'servicios']);

        $this->aplicarFiltros($query, $filtros);

        $citas = $query->orderByDesc('fecha')
            ->orderByDesc('hora_inicio')
            ->paginate(20)->withQueryString();

        $estado = $filtros['estado'];
        $queryBase = array_filter($filtros, fn ($v) => $v !== '' && $v !== null && $v !== false);

        return view('citas.lista', array_merge([
            'citas'      => $citas,
            'estado'     => $estado,
            'filtros'    => $filtros,
            'queryBase'  => $queryBase,
            'hayFiltros' => ! empty($queryBase),
        ], $this->catalogosFiltros()));
    }

    public function create(Request $request): View
    {
        $cita = new Cita([
            'fecha'       => $request->get('fecha', now()->format('Y-m-d')),
            'hora_inicio' => $request->get('hora', '10:00'),
            'estado'      => 'pendiente',
        ]);
        return $this->vistaForm($cita);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $this->validarBonoSeleccionado($datos);

        $notaBono = DB::transaction(function () use ($datos) {
            $tratamiento = Tratamiento::find($datos['tratamiento_id']);
            $duracion = $tratamiento?->duracion_min ?? 30;

            $this->validarAgenda($datos, $duracion, null, true);

            $horaFin = Carbon::parse($datos['hora_inicio'])->addMinutes($duracion);

            $cita = Cita::create([
                'cliente_id'     => $datos['cliente_id'],
                'profesional_id' => $datos['estado'] === 'realizada' ? auth()->id() : null,
                'cabina_id'      => $datos['cabina_id'] ?? null,
                'bono_id'        => $datos['bono_id'] ?? null,
                'fecha'          => $datos['fecha'],
                'hora_inicio'    => $datos['hora_inicio'],
                'hora_fin'       => $horaFin->format('H:i:s'),
                'estado'         => $datos['estado'],
                'total'          => $tratamiento?->precio ?? 0,
                'notas'          => $datos['notas'] ?? null,
                'creado_por'     => auth()->id(),
            ]);

            CitaServicio::create([
                'cita_id'        => $cita->id,
                'tratamiento_id' => $datos['tratamiento_id'],
                'descripcion'    => $tratamiento?->nombre ?? 'Servicio',
                'duracion_min'   => $duracion,
                'precio'         => $tratamiento?->precio ?? 0,
            ]);

            return $this->consumirBonoSiAplica($cita);
        });

        $msg = 'Cita creada correctamente.' . ($notaBono ? ' ' . $notaBono : '');
        return redirect()->route('citas.index')->with('success', $msg);
    }

    public function show(Cita $cita): View
    {
        $this->autorizarAccesoCita($cita);

        $cita->load([
            'cliente',
            'profesional',
            'cabina',
            'bono',
            'bonoConsumo.bono',
            'servicios.tratamiento',
            'creadaPor',
            'ventaActiva',
            'reprogramaciones.profesionalAnterior',
            'reprogramaciones.profesionalNuevo',
            'reprogramaciones.cabinaAnterior',
            'reprogramaciones.cabinaNueva',
            'reprogramaciones.user',
        ]);

        $cfgAgenda = $this->obtenerConfigAgenda();

        return view('citas.show', [
            'cita'          => $cita,
            'configAgenda'  => $cfgAgenda,
            'profesionales' => User::where('rol', 'profesional')->where('activo', true)->orderBy('name')->get(['id', 'name']),
            'cabinas'       => Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']),
        ]);
    }

    public function edit(Cita $cita): View
    {
        return $this->vistaForm($cita);
    }

    public function update(Request $request, Cita $cita): RedirectResponse
    {
        $datos = $this->validar($request);
        $this->validarBonoSeleccionado($datos, $cita);

        $notas = DB::transaction(function () use ($datos, $cita) {
            $cita = Cita::whereKey($cita->id)->lockForUpdate()->firstOrFail();
            $tratamiento = Tratamiento::find($datos['tratamiento_id']);
            $duracion = $tratamiento?->duracion_min ?? 30;
            $horaFin = Carbon::parse($datos['hora_inicio'])->addMinutes($duracion);

            $fechaCambio = $cita->fecha->format('Y-m-d') !== Carbon::parse($datos['fecha'])->format('Y-m-d');
            $horaCambio = substr((string) $cita->hora_inicio, 0, 5) !== substr((string) $datos['hora_inicio'], 0, 5);
            $this->validarAgenda($datos, $duracion, $cita, $fechaCambio || $horaCambio);

            $nuevoBonoId = ! empty($datos['bono_id']) ? (int) $datos['bono_id'] : null;
            $nuevoEstado = $datos['estado'];
            $cambioCliente = (int) $cita->cliente_id !== (int) $datos['cliente_id'];

            // Revertir consumos previos si dejó de ser realizada, cambió de bono o cambió de cliente
            $mensajes = [];
            $consumoExistente = BonoConsumo::where('cita_id', $cita->id)->first();
            if ($consumoExistente && (
                $nuevoEstado !== 'realizada'
                || $cambioCliente
                || (int) $consumoExistente->bono_id !== $nuevoBonoId
            )) {
                $rev = $this->revertirConsumoBono($cita);
                if ($rev) {
                    $mensajes[] = $rev;
                }
            }

            $datosUpdate = [
                'cliente_id'     => $datos['cliente_id'],
                'cabina_id'      => $datos['cabina_id'] ?? null,
                'bono_id'        => $nuevoBonoId,
                'fecha'          => $datos['fecha'],
                'hora_inicio'    => $datos['hora_inicio'],
                'hora_fin'       => $horaFin->format('H:i:s'),
                'estado'         => $nuevoEstado,
                'total'          => $tratamiento?->precio ?? 0,
                'notas'          => $datos['notas'] ?? null,
            ];
            if ($nuevoEstado === 'realizada' && $cita->estado !== 'realizada') {
                $datosUpdate['profesional_id'] = auth()->id();
            } elseif ($nuevoEstado !== 'realizada' && $cita->estado === 'realizada') {
                $datosUpdate['profesional_id'] = null;
            }
            $cita->update($datosUpdate);

            $cita->servicios()->delete();
            CitaServicio::create([
                'cita_id'        => $cita->id,
                'tratamiento_id' => $datos['tratamiento_id'],
                'descripcion'    => $tratamiento?->nombre ?? 'Servicio',
                'duracion_min'   => $duracion,
                'precio'         => $tratamiento?->precio ?? 0,
            ]);

            $cons = $this->consumirBonoSiAplica($cita);
            if ($cons) {
                $mensajes[] = $cons;
            }

            return $mensajes;
        });

        $msg = 'Cita actualizada.' . (empty($notas) ? '' : ' ' . implode(' ', $notas));
        return redirect()->route('citas.show', $cita)->with('success', $msg);
    }

    public function reprogramar(Request $request, Cita $cita): RedirectResponse
    {
        if (in_array($cita->estado, ['cancelada', 'no_show', 'realizada'], true)) {
            return back()->with('error', 'No se puede reprogramar una cita en estado "' . $cita->estado_label . '".');
        }

        $datos = $request->validate([
            'fecha'       => 'required|date',
            'hora_inicio' => 'required|date_format:H:i',
            'cabina_id'   => 'nullable|exists:cabinas,id',
            'motivo'      => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($cita, $datos) {
            $cita = Cita::whereKey($cita->id)->lockForUpdate()->firstOrFail();
            $duracion = (int) ($cita->servicios()->sum('duracion_min') ?: 30);

            $datosValidacion = [
                'fecha'       => $datos['fecha'],
                'hora_inicio' => $datos['hora_inicio'],
                'cabina_id'   => $datos['cabina_id'] ?? null,
                'estado'      => $cita->estado,
            ];

            $this->validarAgenda($datosValidacion, $duracion, $cita, true);

            $horaFinNueva = Carbon::parse($datos['hora_inicio'])->addMinutes($duracion)->format('H:i:s');

            CitaReprogramacion::create([
                'cita_id'                 => $cita->id,
                'fecha_anterior'          => $cita->fecha->format('Y-m-d'),
                'hora_inicio_anterior'    => $cita->hora_inicio,
                'hora_fin_anterior'       => $cita->hora_fin,
                'fecha_nueva'             => $datos['fecha'],
                'hora_inicio_nueva'       => $datos['hora_inicio'] . ':00',
                'hora_fin_nueva'          => $horaFinNueva,
                'profesional_anterior_id' => $cita->profesional_id,
                'profesional_nuevo_id'    => $cita->profesional_id,
                'cabina_anterior_id'      => $cita->cabina_id,
                'cabina_nueva_id'         => $datos['cabina_id'] ?? null,
                'motivo'                  => trim((string) ($datos['motivo'] ?? '')) ?: null,
                'user_id'                 => auth()->id(),
            ]);

            $cita->update([
                'fecha'       => $datos['fecha'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin'    => $horaFinNueva,
                'cabina_id'   => $datos['cabina_id'] ?? null,
            ]);
        });

        return redirect()->route('citas.show', $cita)->with('success', 'Cita reprogramada y registrada en el historial.');
    }

    public function cambiarEstado(Request $request, Cita $cita): RedirectResponse
    {
        $this->autorizarAccesoCita($cita);
        $request->validate(['estado' => 'required|in:pendiente,confirmada,realizada,cancelada,no_show']);
        $nuevoEstado = $request->input('estado');

        try {
            $nota = DB::transaction(function () use ($cita, $nuevoEstado) {
                $cita = Cita::whereKey($cita->id)->lockForUpdate()->firstOrFail();
                $estadoAnterior = $cita->estado;

                if ($estadoAnterior === $nuevoEstado) {
                    return null;
                }

                $updateEstado = ['estado' => $nuevoEstado];
                if ($nuevoEstado === 'realizada') {
                    $updateEstado['profesional_id'] = auth()->id();
                } elseif ($estadoAnterior === 'realizada') {
                    $updateEstado['profesional_id'] = null;
                }
                $cita->update($updateEstado);

                if ($nuevoEstado === 'realizada') {
                    $notaBono = $this->consumirBonoSiAplica($cita);
                    $notaAtendida = 'Atendida por ' . auth()->user()->name . '.';
                    return trim($notaAtendida . ($notaBono ? ' ' . $notaBono : ''));
                }

                if ($estadoAnterior === 'realizada') {
                    return $this->revertirConsumoBono($cita);
                }

                return null;
            });
        } catch (ValidationException $e) {
            $primerError = collect($e->errors())->flatten()->first() ?? 'No se pudo actualizar el estado.';
            return back()->with('error', $primerError);
        }

        $msg = 'Estado actualizado.' . ($nota ? ' ' . $nota : '');
        return back()->with('success', $msg);
    }

    public function destroy(Cita $cita): RedirectResponse
    {
        $nota = DB::transaction(function () use ($cita) {
            $cita = Cita::whereKey($cita->id)->lockForUpdate()->firstOrFail();
            $rev = $this->revertirConsumoBono($cita);
            $cita->delete();
            return $rev;
        });

        $msg = 'Cita eliminada.' . ($nota ? ' ' . $nota : '');
        return redirect()->route('citas.index')->with('success', $msg);
    }

    protected function obtenerConfigAgenda(): array
    {
        $cfg = ConfiguracionEmpresa::obtener();

        $sinHorario = empty($cfg->hora_apertura) || empty($cfg->hora_cierre);
        $apertura = $sinHorario ? null : substr((string) $cfg->hora_apertura, 0, 5);
        $cierre = $sinHorario ? null : substr((string) $cfg->hora_cierre, 0, 5);
        $dias = is_array($cfg->dias_laborales) ? $cfg->dias_laborales : ['lun', 'mar', 'mie', 'jue', 'vie', 'sab'];

        return [
            'sin_horario'    => $sinHorario,
            'hora_apertura'  => $apertura,
            'hora_cierre'    => $cierre,
            'dias_laborales' => $dias,
        ];
    }

    protected function generarSlotsHora(array $cfg, ?string $incluirHora = null): array
    {
        $inicio = Carbon::createFromFormat('H:i', $cfg['hora_apertura']);
        $fin = Carbon::createFromFormat('H:i', $cfg['hora_cierre']);
        $intervalo = $cfg['intervalo_citas_min'];

        $slots = [];
        $actual = $inicio->copy();
        while ($actual->lt($fin)) {
            $slots[] = $actual->format('H:i');
            $actual->addMinutes($intervalo);
        }

        if ($incluirHora && ! in_array($incluirHora, $slots, true)) {
            $slots[] = $incluirHora;
            sort($slots);
        }

        return $slots;
    }

    protected function validarAgenda(array $datos, int $duracionMin, ?Cita $cita = null, bool $validarFechaHora = true): void
    {
        $estado = $datos['estado'] ?? 'pendiente';
        $cfg = $this->obtenerConfigAgenda();

        $fechaCarbon = Carbon::parse($datos['fecha'])->startOfDay();
        $horaInicioStr = substr((string) $datos['hora_inicio'], 0, 5);
        $inicioCita = Carbon::parse($fechaCarbon->format('Y-m-d') . ' ' . $horaInicioStr);
        $finCita = $inicioCita->copy()->addMinutes($duracionMin);

        if ($validarFechaHora) {
            // 1. Impedir citas en el pasado
            if ($inicioCita->lt(Carbon::now())) {
                throw ValidationException::withMessages([
                    'fecha' => 'No se pueden agendar ni reprogramar citas en una fecha u hora pasada.',
                ]);
            }

            // 2. Respetar días laborales
            $mapaDias = [
                1 => 'lun',
                2 => 'mar',
                3 => 'mie',
                4 => 'jue',
                5 => 'vie',
                6 => 'sab',
                7 => 'dom',
            ];
            $claveDia = $mapaDias[$fechaCarbon->dayOfWeekIso] ?? '';
            if (! empty($cfg['dias_laborales']) && ! in_array($claveDia, $cfg['dias_laborales'], true)) {
                $nombreDia = ucfirst($fechaCarbon->locale('es')->isoFormat('dddd'));
                throw ValidationException::withMessages([
                    'fecha' => 'El centro no labora los días ' . $nombreDia . '.',
                ]);
            }

            // 3. Respetar horario de apertura y cierre (solo si está configurado)
            if (! $cfg['sin_horario']) {
                $apertura = Carbon::parse($fechaCarbon->format('Y-m-d') . ' ' . $cfg['hora_apertura']);
                $cierre = Carbon::parse($fechaCarbon->format('Y-m-d') . ' ' . $cfg['hora_cierre']);
                if ($inicioCita->lt($apertura) || $finCita->gt($cierre)) {
                    throw ValidationException::withMessages([
                        'hora_inicio' => 'El horario de la cita (' . $inicioCita->format('H:i') . '–' . $finCita->format('H:i') . ') debe estar dentro del horario laboral (' . $cfg['hora_apertura'] . '–' . $cfg['hora_cierre'] . ').',
                    ]);
                }
            }
        }

        // 4. Evitar cruces de sucursal (solo para estados activos)
        if (in_array($estado, ['cancelada', 'no_show'], true)) {
            return;
        }

        $inicioSql = $inicioCita->format('H:i:s');
        $finSql = $finCita->format('H:i:s');
        $fechaSql = $fechaCarbon->format('Y-m-d');

        if (! empty($datos['cabina_id'])) {
            $cruceCab = Cita::with('cliente')
                ->whereDate('fecha', $fechaSql)
                ->where('cabina_id', $datos['cabina_id'])
                ->whereNotIn('estado', ['cancelada', 'no_show'])
                ->when($cita, fn ($q) => $q->where('id', '!=', $cita->id))
                ->where('hora_inicio', '<', $finSql)
                ->where('hora_fin', '>', $inicioSql)
                ->first();

            if ($cruceCab) {
                $rango = substr((string) $cruceCab->hora_inicio, 0, 5) . '–' . substr((string) $cruceCab->hora_fin, 0, 5);
                throw ValidationException::withMessages([
                    'cabina_id' => 'La sucursal ya está ocupada (' . ($cruceCab->cliente?->nombre_completo ?? '#' . $cruceCab->id) . ') de ' . $rango . '.',
                ]);
            }
        }
    }

    protected function validar(Request $request): array
    {
        return $request->validate([
            'cliente_id'     => 'required|exists:clientes,id',
            'profesional_id' => 'nullable|exists:users,id',
            'cabina_id'      => 'nullable|exists:cabinas,id',
            'bono_id'        => 'nullable|exists:bonos,id',
            'tratamiento_id' => 'required|exists:tratamientos,id',
            'fecha'          => 'required|date',
            'hora_inicio'    => 'required|date_format:H:i',
            'estado'         => 'required|in:pendiente,confirmada,realizada,cancelada,no_show',
            'notas'          => 'nullable|string',
        ]);
    }

    protected function validarBonoSeleccionado(array $datos, ?Cita $cita = null): void
    {
        if (empty($datos['bono_id'])) {
            return;
        }

        $bono = Bono::find($datos['bono_id']);
        if (! $bono) {
            throw ValidationException::withMessages(['bono_id' => 'El bono seleccionado no existe.']);
        }

        if ((int) $bono->cliente_id !== (int) $datos['cliente_id']) {
            throw ValidationException::withMessages(['bono_id' => 'El bono seleccionado no pertenece a este cliente.']);
        }

        // Si esta cita ya tiene consumida una sesión de este mismo bono, permitir conservarlo al editar
        $yaConsumidoAqui = $cita && BonoConsumo::where('cita_id', $cita->id)
            ->where('bono_id', $bono->id)
            ->exists();

        if ($yaConsumidoAqui) {
            return;
        }

        if ($bono->estado === 'cancelado') {
            throw ValidationException::withMessages(['bono_id' => 'El bono seleccionado está cancelado.']);
        }

        if ($bono->esta_vencido) {
            $bono->actualizarEstado();
            throw ValidationException::withMessages([
                'bono_id' => 'El bono ' . $bono->codigo . ' venció el ' . $bono->fecha_vencimiento->format('d/m/Y') . '.',
            ]);
        }

        if ($bono->estado !== 'activo' || $bono->sesiones_restantes <= 0) {
            throw ValidationException::withMessages(['bono_id' => 'El bono seleccionado ya no tiene sesiones disponibles.']);
        }
    }

    protected function consumirBonoSiAplica(Cita $cita): ?string
    {
        if (! $cita->bono_id || $cita->estado !== 'realizada') {
            return null;
        }

        // Idempotente: si ya existe consumo para esta cita, no descontar otra vez
        if (BonoConsumo::where('cita_id', $cita->id)->exists()) {
            return null;
        }

        $bono = Bono::whereKey($cita->bono_id)->lockForUpdate()->first();
        if (! $bono) {
            return null;
        }

        if ((int) $bono->cliente_id !== (int) $cita->cliente_id) {
            throw ValidationException::withMessages(['bono_id' => 'El bono vinculado no pertenece al cliente de la cita.']);
        }

        if ($bono->estado === 'cancelado') {
            throw ValidationException::withMessages(['bono_id' => 'No se pudo descontar sesión: el bono ' . $bono->codigo . ' está cancelado.']);
        }

        if ($bono->esta_vencido) {
            $bono->actualizarEstado();
            throw ValidationException::withMessages([
                'bono_id' => 'No se pudo descontar sesión: el bono ' . $bono->codigo . ' venció el ' . $bono->fecha_vencimiento->format('d/m/Y') . '.',
            ]);
        }

        if ($bono->estado !== 'activo' || $bono->sesiones_restantes <= 0) {
            throw ValidationException::withMessages([
                'bono_id' => 'No se pudo descontar sesión: el bono ' . $bono->codigo . ' no tiene sesiones disponibles.',
            ]);
        }

        $serviciosDesc = $cita->servicios()->pluck('descripcion')->join(', ');
        BonoConsumo::create([
            'bono_id'     => $bono->id,
            'cita_id'     => $cita->id,
            'user_id'     => auth()->id(),
            'fecha'       => $cita->fecha->toDateString(),
            'descripcion' => 'Cita #' . $cita->id . ($serviciosDesc ? ' · ' . $serviciosDesc : ''),
        ]);

        $bono->increment('sesiones_usadas');
        $bono->refresh();
        $bono->actualizarEstado();

        return 'Se descontó 1 sesión del bono ' . $bono->codigo . ' (' . $bono->sesiones_restantes . ' restante(s)).';
    }

    protected function revertirConsumoBono(Cita $cita): ?string
    {
        $consumos = BonoConsumo::where('cita_id', $cita->id)->get();
        if ($consumos->isEmpty()) {
            return null;
        }

        $codigos = [];
        foreach ($consumos as $consumo) {
            $bono = Bono::whereKey($consumo->bono_id)->lockForUpdate()->first();
            $consumo->delete();

            if ($bono) {
                $nuevoUso = max(0, (int) $bono->sesiones_usadas - 1);
                $bono->update(['sesiones_usadas' => $nuevoUso]);
                $bono->actualizarEstado();
                $codigos[] = $bono->codigo;
            }
        }

        return empty($codigos)
            ? null
            : 'Se devolvió la sesión al bono ' . implode(', ', array_unique($codigos)) . '.';
    }

    protected function extraerFiltros(Request $request): array
    {
        return [
            'q'         => trim((string) $request->input('q', '')),
            'estado'    => (string) $request->input('estado', ''),
            'cabina_id' => (string) $request->input('cabina_id', ''),
        ];
    }

    protected function aplicarFiltros($query, array $filtros): void
    {
        $query
            ->when($filtros['cabina_id'] !== '', fn ($q) => $q->where('cabina_id', $filtros['cabina_id']))
            ->when($filtros['estado'] !== '', fn ($q) => $q->where('estado', $filtros['estado']))
            ->when($filtros['q'] !== '', function ($q) use ($filtros) {
                $termino = '%' . $filtros['q'] . '%';
                $q->whereHas('cliente', function ($qc) use ($termino) {
                    $qc->where('nombre', 'like', $termino)
                        ->orWhere('apellido', 'like', $termino)
                        ->orWhere('telefono', 'like', $termino);
                });
            });
    }

    protected function catalogosFiltros(): array
    {
        return [
            'profesionales' => User::where('rol', 'profesional')->where('activo', true)->orderBy('name')->get(['id', 'name']),
            'cabinas'       => Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']),
        ];
    }

    protected function autorizarAccesoCita(Cita $cita): void
    {
        // Las citas ya no se restringen por profesional asignado: todos los roles pueden consultarlas.
    }

    protected function vistaForm(Cita $cita): View
    {
        $bonos = Bono::where(function ($q) use ($cita) {
            $q->where('estado', 'activo')
                ->whereRaw('sesiones_usadas < sesiones_total')
                ->where(function ($qv) {
                    $qv->whereNull('fecha_vencimiento')
                        ->orWhereDate('fecha_vencimiento', '>=', Carbon::today());
                });

            if ($cita->bono_id) {
                $q->orWhere('id', $cita->bono_id);
            }
        })
            ->orderBy('fecha_vencimiento')
            ->get()
            ->map(fn (Bono $b) => [
                'id'                 => $b->id,
                'cliente_id'         => $b->cliente_id,
                'codigo'             => $b->codigo,
                'nombre'             => $b->nombre,
                'sesiones_restantes' => $b->sesiones_restantes,
                'sesiones_total'     => $b->sesiones_total,
                'vence'              => $b->fecha_vencimiento?->format('d/m/Y'),
            ])
            ->values();

        $cfgAgenda = $this->obtenerConfigAgenda();

        return view('citas.form', [
            'cita'             => $cita,
            'clientes'         => Cliente::where('activo', true)->orderBy('nombre')->get(),
            'profesionales'    => User::where('rol', 'profesional')->where('activo', true)->orderBy('name')->get(),
            'cabinas'          => Cabina::where('activo', true)->orderBy('nombre')->get(),
            'tratamientos'     => Tratamiento::with('categoria')->where('activo', true)->orderBy('nombre')->get(),
            'bonosDisponibles' => $bonos,
            'configAgenda'     => $cfgAgenda,
        ]);
    }
}
