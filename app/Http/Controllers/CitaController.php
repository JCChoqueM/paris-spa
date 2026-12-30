<?php

namespace App\Http\Controllers;

use App\Models\Cabina;
use App\Models\Cita;
use App\Models\CitaProducto;
use App\Models\CitaReprogramacion;
use App\Models\CitaServicio;
use App\Models\Cliente;
use App\Models\ConfiguracionEmpresa;
use App\Models\MovimientoStock;
use App\Models\Producto;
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
        $query = Cita::with(['cliente', 'profesional', 'cabina', 'servicios', 'ventaActiva'])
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
        $query = Cita::with(['cliente', 'profesional', 'cabina', 'servicios', 'ventaActiva']);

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

    public function create(Request $request): View|RedirectResponse
    {
        if (auth()->user()->rol === 'cajero' && ! $request->boolean('sin_cita')) {
            return redirect()->route('citas.create', ['sin_cita' => 1]);
        }
        $cita = new Cita([
            'cliente_id'  => $request->filled('cliente_id') ? $request->integer('cliente_id') : null,
            'cabina_id'   => $request->filled('cabina_id') ? $request->integer('cabina_id') : null,
            'fecha'       => $request->get('fecha', now()->format('Y-m-d')),
            'hora_inicio' => $request->get('hora', $request->boolean('sin_cita') ? now()->format('H:i') : null),
            'estado'      => 'pendiente',
        ]);
        return $this->vistaForm($cita);
    }

    public function store(Request $request): RedirectResponse
    {
        $sinCita = $request->boolean('sin_cita');
        abort_if(auth()->user()->rol === 'cajero' && ! $sinCita, 403);
        if ($sinCita) {
            $request->merge(['fecha' => now()->format('Y-m-d'), 'hora_inicio' => now()->format('H:i'), 'estado' => 'confirmada']);
        }
        $datos = $this->validar($request, Cabina::where('activo', true)->exists());
        $profesional = $sinCita ? (auth()->user()->rol === 'profesional' ? auth()->id() : $request->input('profesional_id')) : null;

        if (! $request->boolean('confirmar_duplicado')) {
            $minutos = max(1, (int) $this->resolverTratamientos($datos['tratamiento_ids'])->sum('duracion_min'));
            $inicio = Carbon::parse($datos['hora_inicio']);
            $previa = Cita::where('cliente_id', $datos['cliente_id'])->whereDate('fecha', $datos['fecha'])
                ->whereNotIn('estado', ['cancelada', 'no_show'])
                ->where('hora_inicio', '<', $inicio->copy()->addMinutes($minutos)->format('H:i:s'))
                ->where('hora_fin', '>', $inicio->format('H:i:s'))
                ->first();
            if ($previa) {
                throw ValidationException::withMessages([
                    'duplicado' => 'Este cliente ya tiene una cita a las ' . substr($previa->hora_inicio, 0, 5) . '. Marca "Guardar de todas formas" si quieres otra.',
                ]);
            }
        }

        $cita = DB::transaction(function () use ($datos, $sinCita, $profesional) {
            $tratamientosSel = $this->resolverTratamientos($datos['tratamiento_ids']);
            $duracion = max(1, (int) $tratamientosSel->sum('duracion_min'));
            $totalCita = round((float) $tratamientosSel->sum('precio'), 2);

            if (! $sinCita) {
                $this->validarAgenda($datos, $duracion, null, true);
            }

            $horaFin = Carbon::parse($datos['hora_inicio'])->addMinutes($duracion);

            $cita = Cita::create([
                'cliente_id'     => $datos['cliente_id'],
                'profesional_id' => $datos['estado'] === 'realizada' ? auth()->id() : $profesional,
                'sin_cita'       => $sinCita,
                'cabina_id'      => $datos['cabina_id'] ?? null,
                'fecha'          => $datos['fecha'],
                'hora_inicio'    => $datos['hora_inicio'],
                'hora_fin'       => $horaFin->format('H:i:s'),
                'estado'         => $datos['estado'],
                'total'          => $totalCita,
                'notas'          => $datos['notas'] ?? null,
                'creado_por'     => auth()->id(),
            ]);

            foreach ($tratamientosSel as $tratamiento) {
                CitaServicio::create([
                    'cita_id'        => $cita->id,
                    'tratamiento_id' => $tratamiento->id,
                    'descripcion'    => $tratamiento->nombre,
                    'duracion_min'   => $tratamiento->duracion_min,
                    'precio'         => $tratamiento->precio,
                ]);
            }

            return $cita;
        });

        if ($request->boolean('cobrar')) {
            return redirect()->route('ventas.tpv', ['cita_id' => $cita->id]);
        }

        return redirect()->route('citas.index')->with('success', 'Cita creada correctamente.');
    }

    public function show(Cita $cita): View
    {
        $this->autorizarAccesoCita($cita);

        $cita->load([
            'cliente',
            'profesional',
            'cabina',
            'servicios.tratamiento',
            'productosUsados.producto',
            'productosUsados.cabina',
            'productosUsados.user',
            'historiales.user',
            'creadaPor',
            'ventaActiva',
            'reprogramaciones.profesionalAnterior',
            'reprogramaciones.profesionalNuevo',
            'reprogramaciones.cabinaAnterior',
            'reprogramaciones.cabinaNueva',
            'reprogramaciones.user',
        ]);

        $cfgAgenda = $this->obtenerConfigAgenda();

        $planesActivos = $cita->cliente_id
            ? \App\Models\PlanSesion::where('cliente_id', $cita->cliente_id)
                ->where('estado', 'activo')
                ->with(['registros', 'pagos.venta:id,estado'])
                ->orderByDesc('id')
                ->get()
            : collect();

        $cita->loadMissing('planSesionesRegistros');

        return view('citas.show', [
            'cita'              => $cita,
            'configAgenda'      => $cfgAgenda,
            'profesionales'     => User::where('rol', 'profesional')->where('activo', true)->orderBy('name')->get(['id', 'name']),
            'cabinas'           => Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']),
            'productosInternos' => Producto::activos()->paraUsoInterno()->with('stocks')->orderBy('nombre')->get(),
            'planesActivos'     => $planesActivos,
        ]);
    }

    public function edit(Cita $cita): View
    {
        return $this->vistaForm($cita);
    }

    public function update(Request $request, Cita $cita): RedirectResponse
    {
        $cita->loadMissing(['ventaActiva', 'servicios']);
        $ventaActiva = $cita->ventaActiva;

        if ($ventaActiva) {
            // Cita ya cobrada: solo permitir actualizar fecha, hora, sucursal, notas y estado operativo
            $datos = $request->validate([
                'cabina_id'   => 'nullable|exists:cabinas,id',
                'fecha'       => 'required|date',
                'hora_inicio' => 'required|date_format:H:i',
                'estado'      => 'required|in:pendiente,confirmada,realizada',
                'notas'       => 'nullable|string',
            ], [
                'estado.in' => 'No se puede cancelar ni marcar como "No asistió" una cita ya cobrada (' . $ventaActiva->numero . '). Anula primero la venta.',
            ]);

            DB::transaction(function () use ($datos, $cita) {
                $cita = Cita::whereKey($cita->id)->lockForUpdate()->firstOrFail();
                $duracion = max(1, (int) ($cita->servicios()->sum('duracion_min') ?: 30));
                $horaFin = Carbon::parse($datos['hora_inicio'])->addMinutes($duracion);

                $fechaCambio = $cita->fecha->format('Y-m-d') !== Carbon::parse($datos['fecha'])->format('Y-m-d');
                $horaCambio = substr((string) $cita->hora_inicio, 0, 5) !== substr((string) $datos['hora_inicio'], 0, 5);
                $this->validarAgenda($datos, $duracion, $cita, $fechaCambio || $horaCambio);

                $datosUpdate = [
                    'cabina_id'   => $datos['cabina_id'] ?? null,
                    'fecha'       => $datos['fecha'],
                    'hora_inicio' => $datos['hora_inicio'],
                    'hora_fin'    => $horaFin->format('H:i:s'),
                    'estado'      => $datos['estado'],
                    'notas'       => $datos['notas'] ?? null,
                ];
                if ($datos['estado'] === 'realizada' && $cita->estado !== 'realizada') {
                    $datosUpdate['profesional_id'] = auth()->id();
                } elseif ($datos['estado'] !== 'realizada' && $cita->estado === 'realizada') {
                    $datosUpdate['profesional_id'] = null;
                }
                $cita->update($datosUpdate);
            });

            return redirect()->route('citas.show', $cita)
                ->with('success', 'Cita actualizada. Cliente y tratamientos se mantuvieron porque la venta ' . $ventaActiva->numero . ' ya está registrada.');
        }

        $datos = $this->validar($request, Cabina::where('activo', true)->exists());

        DB::transaction(function () use ($datos, $cita) {
            $cita = Cita::whereKey($cita->id)->lockForUpdate()->firstOrFail();
            $tratamientosSel = $this->resolverTratamientos($datos['tratamiento_ids']);
            $duracion = max(1, (int) $tratamientosSel->sum('duracion_min'));
            $totalCita = round((float) $tratamientosSel->sum('precio'), 2);
            $horaFin = Carbon::parse($datos['hora_inicio'])->addMinutes($duracion);

            $fechaCambio = $cita->fecha->format('Y-m-d') !== Carbon::parse($datos['fecha'])->format('Y-m-d');
            $horaCambio = substr((string) $cita->hora_inicio, 0, 5) !== substr((string) $datos['hora_inicio'], 0, 5);
            $this->validarAgenda($datos, $duracion, $cita, $fechaCambio || $horaCambio);

            $nuevoEstado = $datos['estado'];

            $datosUpdate = [
                'cliente_id'  => $datos['cliente_id'],
                'cabina_id'   => $datos['cabina_id'] ?? null,
                'fecha'       => $datos['fecha'],
                'hora_inicio' => $datos['hora_inicio'],
                'hora_fin'    => $horaFin->format('H:i:s'),
                'estado'      => $nuevoEstado,
                'total'       => $totalCita,
                'notas'       => $datos['notas'] ?? null,
            ];
            if ($nuevoEstado === 'realizada' && $cita->estado !== 'realizada') {
                $datosUpdate['profesional_id'] = auth()->id();
            } elseif ($nuevoEstado !== 'realizada' && $cita->estado === 'realizada') {
                $datosUpdate['profesional_id'] = null;
            }
            $cita->update($datosUpdate);

            $cita->servicios()->delete();
            foreach ($tratamientosSel as $tratamiento) {
                CitaServicio::create([
                    'cita_id'        => $cita->id,
                    'tratamiento_id' => $tratamiento->id,
                    'descripcion'    => $tratamiento->nombre,
                    'duracion_min'   => $tratamiento->duracion_min,
                    'precio'         => $tratamiento->precio,
                ]);
            }
        });

        return redirect()->route('citas.show', $cita)->with('success', 'Cita actualizada.');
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

                $ventaActiva = $cita->ventaActiva;
                if ($ventaActiva && in_array($nuevoEstado, ['cancelada', 'no_show'], true)) {
                    throw ValidationException::withMessages([
                        'estado' => 'No se puede cambiar a "' . ucfirst(str_replace('_', ' ', $nuevoEstado)) . '" una cita ya cobrada (venta ' . $ventaActiva->numero . '). Anula primero el recibo desde Ventas.',
                    ]);
                }

                $updateEstado = ['estado' => $nuevoEstado];
                if ($nuevoEstado === 'realizada') {
                    $updateEstado['profesional_id'] = auth()->id();
                } elseif ($estadoAnterior === 'realizada') {
                    $updateEstado['profesional_id'] = null;
                }
                $cita->update($updateEstado);

                if ($nuevoEstado === 'realizada') {
                    $msg = 'Atendida por ' . auth()->user()->name . '.';
                    if ($cita->cliente_id) {
                        $yaDescontados = $cita->planSesionesRegistros()->pluck('plan_sesion_id');
                        $planesPend = \App\Models\PlanSesion::where('cliente_id', $cita->cliente_id)
                            ->where('estado', 'activo')
                            ->when($yaDescontados->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $yaDescontados))
                            ->with(['registros'])
                            ->get()
                            ->filter(fn ($p) => $p->sesiones_restantes > 0)
                            ->count();
                        if ($planesPend > 0) {
                            $txt = $planesPend === 1 ? '1 plan de sesiones activo' : "{$planesPend} planes de sesiones activos";
                            $msg .= " Este cliente tiene {$txt}: si corresponde al paquete, pulsa «Descontar sesión» y no la cobres de nuevo en el TPV.";
                        }
                    }
                    return $msg;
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

    public function agregarProducto(Request $request, Cita $cita): RedirectResponse
    {
        $this->autorizarAccesoCita($cita);
        $haySucursales = Cabina::where('activo', true)->exists();
        $datos = $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'cabina_id'   => [$haySucursales ? 'required' : 'nullable', 'exists:cabinas,id'],
            'cantidad'    => 'required|integer|min:1',
            'nota'        => 'nullable|string|max:255',
        ], [
            'cabina_id.required' => 'Selecciona la sucursal desde la cual se descontará el producto.',
        ]);

        $res = DB::transaction(function () use ($cita, $datos) {
            $producto = Producto::whereKey($datos['producto_id'])->lockForUpdate()->firstOrFail();
            if (! $producto->activo || ! $producto->para_uso_interno) {
                throw ValidationException::withMessages([
                    'producto_id' => 'Solo se pueden descontar productos activos marcados como "Uso interno".',
                ]);
            }

            $cantidad = (int) $datos['cantidad'];
            $cabinaId = ! empty($datos['cabina_id']) ? (int) $datos['cabina_id'] : null;

            if ($cabinaId) {
                $cabina = Cabina::findOrFail($cabinaId);
                $stockRow = $producto->obtenerOCrearStock($cabinaId, true);
                $anterior = (int) $stockRow->stock_actual;
                if ($cantidad > $anterior) {
                    throw ValidationException::withMessages([
                        'cantidad' => "Stock insuficiente de \"{$producto->nombre}\" en {$cabina->nombre} (disponible: {$anterior}).",
                    ]);
                }
                $nuevo = $anterior - $cantidad;
                $stockRow->update(['stock_actual' => $nuevo]);
                $producto->sincronizarStockTotal();

                MovimientoStock::create([
                    'producto_id'    => $producto->id,
                    'cabina_id'      => $cabinaId,
                    'cita_id'        => $cita->id,
                    'tipo'           => 'salida',
                    'cantidad'       => $cantidad,
                    'stock_anterior' => $anterior,
                    'stock_nuevo'    => $nuevo,
                    'motivo'         => 'Uso interno cita #' . $cita->id,
                    'referencia'     => 'cita:' . $cita->id,
                    'user_id'        => auth()->id(),
                ]);
            } else {
                $anterior = (int) $producto->stock_actual;
                if ($cantidad > $anterior) {
                    throw ValidationException::withMessages([
                        'cantidad' => "Stock insuficiente de \"{$producto->nombre}\" (disponible: {$anterior}).",
                    ]);
                }
                $nuevo = $anterior - $cantidad;
                $producto->update(['stock_actual' => $nuevo]);

                MovimientoStock::create([
                    'producto_id'    => $producto->id,
                    'cita_id'        => $cita->id,
                    'tipo'           => 'salida',
                    'cantidad'       => $cantidad,
                    'stock_anterior' => $anterior,
                    'stock_nuevo'    => $nuevo,
                    'motivo'         => 'Uso interno cita #' . $cita->id,
                    'referencia'     => 'cita:' . $cita->id,
                    'user_id'        => auth()->id(),
                ]);
            }

            CitaProducto::create([
                'cita_id'     => $cita->id,
                'producto_id' => $producto->id,
                'cabina_id'   => $cabinaId,
                'cantidad'    => $cantidad,
                'nota'        => trim((string) ($datos['nota'] ?? '')) ?: null,
                'user_id'     => auth()->id(),
            ]);

            return [$producto->nombre, $cantidad, $producto->unidad];
        });

        return back()->with('success', "Descontado de uso interno: {$res[1]} {$res[2]} de {$res[0]}.");
    }

    public function quitarProducto(Cita $cita, CitaProducto $citaProducto): RedirectResponse
    {
        $this->autorizarAccesoCita($cita);
        if ((int) $citaProducto->cita_id !== (int) $cita->id) {
            abort(404);
        }

        $res = DB::transaction(function () use ($cita, $citaProducto) {
            $cp = CitaProducto::whereKey($citaProducto->id)->lockForUpdate()->firstOrFail();
            $producto = Producto::whereKey($cp->producto_id)->lockForUpdate()->first();
            $nombre = $producto?->nombre ?? 'Producto';
            $unidad = $producto?->unidad ?? 'u';
            $cantidad = (int) $cp->cantidad;

            if ($producto && $cantidad > 0) {
                $cabinaId = $cp->cabina_id ?: Cabina::where('activo', true)->orderBy('nombre')->value('id');
                if ($cabinaId) {
                    $stockRow = $producto->obtenerOCrearStock((int) $cabinaId, true);
                    $anterior = (int) $stockRow->stock_actual;
                    $nuevo = $anterior + $cantidad;
                    $stockRow->update(['stock_actual' => $nuevo]);
                    $producto->sincronizarStockTotal();

                    MovimientoStock::create([
                        'producto_id'    => $producto->id,
                        'cabina_id'      => (int) $cabinaId,
                        'cita_id'        => $cita->id,
                        'tipo'           => 'entrada',
                        'cantidad'       => $cantidad,
                        'stock_anterior' => $anterior,
                        'stock_nuevo'    => $nuevo,
                        'motivo'         => 'Reversión uso interno cita #' . $cita->id,
                        'referencia'     => 'cita_rev:' . $cita->id,
                        'user_id'        => auth()->id(),
                    ]);
                } else {
                    $anterior = (int) $producto->stock_actual;
                    $nuevo = $anterior + $cantidad;
                    $producto->update(['stock_actual' => $nuevo]);

                    MovimientoStock::create([
                        'producto_id'    => $producto->id,
                        'cita_id'        => $cita->id,
                        'tipo'           => 'entrada',
                        'cantidad'       => $cantidad,
                        'stock_anterior' => $anterior,
                        'stock_nuevo'    => $nuevo,
                        'motivo'         => 'Reversión uso interno cita #' . $cita->id,
                        'referencia'     => 'cita_rev:' . $cita->id,
                        'user_id'        => auth()->id(),
                    ]);
                }
            }

            $cp->delete();
            return [$nombre, $cantidad, $unidad];
        });

        return back()->with('success', "Producto quitado y {$res[1]} {$res[2]} de {$res[0]} devueltos al stock.");
    }

    public function destroy(Cita $cita): RedirectResponse
    {
        $cita->loadMissing('ventaActiva');
        if ($cita->ventaActiva) {
            return back()->with('error', 'No se puede eliminar una cita ya cobrada (venta ' . $cita->ventaActiva->numero . '). Anula primero el recibo desde Ventas.');
        }

        DB::transaction(function () use ($cita) {
            $cita = Cita::whereKey($cita->id)->lockForUpdate()->firstOrFail();

            // Devolver al stock cualquier producto de uso interno descontado en esta cita
            $usados = CitaProducto::where('cita_id', $cita->id)->get();
            $fallbackCabinaId = Cabina::where('activo', true)->orderBy('nombre')->value('id');
            foreach ($usados as $cp) {
                $producto = Producto::whereKey($cp->producto_id)->lockForUpdate()->first();
                if (! $producto || $cp->cantidad <= 0) {
                    continue;
                }
                $cabinaId = $cp->cabina_id ?: $fallbackCabinaId;
                if ($cabinaId) {
                    $stockRow = $producto->obtenerOCrearStock((int) $cabinaId, true);
                    $anterior = (int) $stockRow->stock_actual;
                    $nuevo = $anterior + (int) $cp->cantidad;
                    $stockRow->update(['stock_actual' => $nuevo]);
                    $producto->sincronizarStockTotal();

                    MovimientoStock::create([
                        'producto_id'    => $producto->id,
                        'cabina_id'      => (int) $cabinaId,
                        'tipo'           => 'entrada',
                        'cantidad'       => (int) $cp->cantidad,
                        'stock_anterior' => $anterior,
                        'stock_nuevo'    => $nuevo,
                        'motivo'         => 'Eliminación cita #' . $cita->id,
                        'referencia'     => 'cita_del:' . $cita->id,
                        'user_id'        => auth()->id(),
                    ]);
                } else {
                    $anterior = (int) $producto->stock_actual;
                    $nuevo = $anterior + (int) $cp->cantidad;
                    $producto->update(['stock_actual' => $nuevo]);
                }
            }

            $cita->delete();
        });

        return redirect()->route('citas.index')->with('success', 'Cita eliminada.');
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

        // Se permiten varias citas a la misma hora en una sucursal.
    }

    protected function resolverTratamientos(array $ids)
    {
        $modelos = Tratamiento::whereIn('id', array_unique($ids))->get()->keyBy('id');
        return collect($ids)
            ->map(fn ($id) => $modelos->get((int) $id))
            ->filter()
            ->values();
    }

    protected function validar(Request $request, bool $requerirSucursal = false): array
    {
        $datos = $request->validate([
            'cliente_id'        => 'required|exists:clientes,id',
            'profesional_id'    => 'nullable|exists:users,id',
            'cabina_id'         => [$requerirSucursal ? 'required' : 'nullable', 'exists:cabinas,id'],
            'tratamiento_ids'   => 'required_without:tratamiento_id|array|min:1',
            'tratamiento_ids.*' => 'integer|exists:tratamientos,id',
            'tratamiento_id'    => 'nullable|exists:tratamientos,id',
            'fecha'             => 'required|date',
            'hora_inicio'       => 'required|date_format:H:i',
            'estado'            => 'required|in:pendiente,confirmada,realizada,cancelada,no_show',
            'notas'             => 'nullable|string',
        ], [
            'cabina_id.required'               => 'Debes seleccionar una sucursal.',
            'tratamiento_ids.required_without' => 'Debes seleccionar al menos un tratamiento.',
            'tratamiento_ids.min'              => 'Debes seleccionar al menos un tratamiento.',
        ]);

        $ids = ! empty($datos['tratamiento_ids'])
            ? array_values(array_map('intval', $datos['tratamiento_ids']))
            : [(int) $datos['tratamiento_id']];

        $datos['tratamiento_ids'] = $ids;
        $datos['tratamiento_id'] = $ids[0];

        return $datos;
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
            ->when($filtros['estado'] === '' && ! request()->boolean('canceladas'), fn ($q) => $q->where('estado', '!=', 'cancelada'))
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
        if ($cita->exists) {
            $cita->loadMissing(['servicios', 'ventaActiva']);
        }

        $cfgAgenda = $this->obtenerConfigAgenda();

        return view('citas.form', [
            'cita'          => $cita,
            'citaYaCobrada' => $cita->exists ? $cita->ventaActiva : null,
            'clientes'      => Cliente::where('activo', true)->orderBy('nombre')->get(),
            'profesionales' => User::where('rol', 'profesional')->where('activo', true)->orderBy('name')->get(),
            'cabinas'       => Cabina::where('activo', true)->orderBy('nombre')->get(),
            'tratamientos'  => Tratamiento::with('categoria')->where('activo', true)->orderBy('nombre')->get(),
            'configAgenda'  => $cfgAgenda,
        ]);
    }
}
