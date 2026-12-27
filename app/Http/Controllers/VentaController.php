<?php

namespace App\Http\Controllers;

use App\Models\Bono;
use App\Models\BonoConsumo;
use App\Models\BonoPlantilla;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\ConfiguracionEmpresa;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Tratamiento;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaItem;
use App\Models\VentaPago;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VentaController extends Controller
{
    public function index(Request $request): View
    {
        $desde = $request->get('desde', now()->subDays(30)->format('Y-m-d'));
        $hasta = $request->get('hasta', now()->format('Y-m-d'));

        $ventas = Venta::with(['cliente', 'user'])
            ->whereBetween('fecha', [$desde . ' 00:00:00', $hasta . ' 23:59:59'])
            ->orderByDesc('fecha')
            ->paginate(20)->withQueryString();

        $totales = [
            'count'  => Venta::whereBetween('fecha', [$desde . ' 00:00:00', $hasta . ' 23:59:59'])->where('estado', 'pagada')->count(),
            'total'  => Venta::whereBetween('fecha', [$desde . ' 00:00:00', $hasta . ' 23:59:59'])->where('estado', 'pagada')->sum('total'),
        ];

        return view('ventas.index', compact('ventas', 'desde', 'hasta', 'totales'));
    }

    public function tpv(Request $request): View|RedirectResponse
    {
        $config = ConfiguracionEmpresa::first();
        $citaCobro = null;
        $bonoCita = null;
        $itemsIniciales = [];

        if ($request->filled('cita_id')) {
            $citaCobro = Cita::with(['cliente', 'profesional', 'servicios', 'bono', 'bonoConsumo.bono', 'ventaActiva'])
                ->findOrFail($request->integer('cita_id'));

            if ($citaCobro->ventaActiva) {
                return redirect()->route('ventas.show', $citaCobro->ventaActiva)
                    ->with('error', 'Esta cita ya fue cobrada en la venta ' . $citaCobro->ventaActiva->numero . '.');
            }

            if (in_array($citaCobro->estado, ['cancelada', 'no_show'], true)) {
                return redirect()->route('citas.show', $citaCobro)
                    ->with('error', 'No se puede cobrar una cita en estado "' . $citaCobro->estado_label . '".');
            }

            $bonoCita = $citaCobro->bonoConsumo?->bono ?? $citaCobro->bono;

            foreach ($citaCobro->servicios as $srv) {
                $desc = $srv->descripcion;
                $precio = (float) $srv->precio;
                if ($bonoCita) {
                    $desc .= ' (Bono ' . $bonoCita->codigo . ')';
                    $precio = 0.0;
                }
                $itemsIniciales[] = [
                    'tipo'           => 'servicio',
                    'id'             => $srv->tratamiento_id ?: 0,
                    'profesional_id' => $citaCobro->profesional_id,
                    'descripcion'    => $desc,
                    'precio'         => $precio,
                    'cantidad'       => 1,
                ];
            }
        }

        return view('ventas.tpv', [
            'tratamientos'    => Tratamiento::activos()->orderBy('nombre')->get(),
            'productos'       => Producto::activos()->paraVenta()->orderBy('nombre')->get(),
            'bonosPlantillas' => BonoPlantilla::activas()->orderBy('nombre')->get(),
            'clientes'        => Cliente::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'apellido', 'telefono']),
            'profesionales'   => User::where('rol', 'profesional')->where('activo', true)->orderBy('name')->get(['id', 'name']),
            'citaCobro'       => $citaCobro,
            'bonoCita'        => $bonoCita,
            'itemsIniciales'  => $itemsIniciales,
            'configImpuesto'  => [
                'incluido'   => $config ? (bool) $config->impuesto_incluido : true,
                'porcentaje' => $config ? (float) $config->impuesto_porcentaje : 13.0,
                'nombre'     => $config?->nombre_impuesto ?? 'IVA',
                'simbolo'    => $config?->simbolo_moneda ?? 'Bs',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'cliente_id'              => 'nullable|exists:clientes,id',
            'cita_id'                 => 'nullable|exists:citas,id',
            'metodo_pago'             => 'required|in:efectivo,tarjeta,transferencia,mixto,otro',
            'descuento'               => 'nullable|numeric|min:0',
            'notas'                   => 'nullable|string',
            'items'                   => 'required|array|min:1',
            'items.*.tipo'            => 'required|in:servicio,producto,bono,otro',
            'items.*.referencia_id'   => 'nullable|integer',
            'items.*.profesional_id'  => 'nullable|exists:users,id',
            'items.*.descripcion'     => 'required|string|max:191',
            'items.*.cantidad'        => 'required|numeric|min:0.01',
            'items.*.precio_unitario' => 'required|numeric|min:0',
            'pagos'                   => 'required_if:metodo_pago,mixto|array|min:2',
            'pagos.*.metodo'          => 'required_with:pagos|in:efectivo,tarjeta,transferencia,otro',
            'pagos.*.monto'           => 'required_with:pagos|numeric|gt:0',
            'pagos.*.referencia'      => 'nullable|string|max:191',
        ], [
            'pagos.required_if' => 'Debes ingresar al menos dos métodos de pago para el pago mixto.',
            'pagos.min'         => 'Debes ingresar al menos dos métodos de pago para el pago mixto.',
        ]);

        // Validar reglas de negocio para bonos antes de abrir la transacción
        $plantillasBono = [];
        foreach ($datos['items'] as $idx => $it) {
            if ($it['tipo'] === 'bono') {
                if (empty($datos['cliente_id'])) {
                    throw ValidationException::withMessages([
                        'cliente_id' => 'Debes seleccionar un cliente para vender un bono.',
                    ]);
                }

                $cantidad = (float) $it['cantidad'];
                if ($cantidad < 1 || floor($cantidad) !== $cantidad) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.cantidad" => 'La cantidad de bonos debe ser un número entero mayor o igual a 1.',
                    ]);
                }

                $plantilla = ! empty($it['referencia_id'])
                    ? BonoPlantilla::find($it['referencia_id'])
                    : null;

                if (! $plantilla) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.referencia_id" => 'La plantilla de bono seleccionada no es válida.',
                    ]);
                }

                $plantillasBono[$idx] = $plantilla;
            }
        }

        // Leer configuración real desde BD (no $GLOBALS)
        $config = ConfiguracionEmpresa::first();
        $impIncluido = $config ? (bool) $config->impuesto_incluido : true;
        $impPct = $config ? (float) $config->impuesto_porcentaje : 13.0;

        $subtotal = 0.0;
        foreach ($datos['items'] as $it) {
            $subtotal += (float) $it['cantidad'] * (float) $it['precio_unitario'];
        }
        $descuento = (float) ($datos['descuento'] ?? 0);
        $base = max(0.0, $subtotal - $descuento);
        $impuesto = $impIncluido ? 0.0 : round($base * ($impPct / 100), 2);
        $total = round($base + $impuesto, 2);

        // Validar desglose de pago mixto contra el total exacto
        if ($datos['metodo_pago'] === 'mixto') {
            $sumaPagos = round(array_sum(array_map(fn ($p) => (float) $p['monto'], $datos['pagos'])), 2);
            if (abs($sumaPagos - $total) >= 0.01) {
                throw ValidationException::withMessages([
                    'pagos' => 'La suma de los pagos mixtos (' . number_format($sumaPagos, 2) . ') debe coincidir con el total (' . number_format($total, 2) . ').',
                ]);
            }
        }

        $venta = DB::transaction(function () use ($datos, $subtotal, $descuento, $impuesto, $total, $plantillasBono) {
            $citaVinculada = null;
            if (! empty($datos['cita_id'])) {
                $citaVinculada = Cita::whereKey($datos['cita_id'])->lockForUpdate()->firstOrFail();

                $ventaExistente = Venta::where('cita_id', $citaVinculada->id)
                    ->where('estado', '!=', 'anulada')
                    ->first();

                if ($ventaExistente) {
                    throw ValidationException::withMessages([
                        'cita_id' => 'Esta cita ya fue cobrada en la venta ' . $ventaExistente->numero . '.',
                    ]);
                }

                if (in_array($citaVinculada->estado, ['cancelada', 'no_show'], true)) {
                    throw ValidationException::withMessages([
                        'cita_id' => 'No se puede cobrar una cita en estado "' . $citaVinculada->estado_label . '".',
                    ]);
                }
            }

            $venta = Venta::create([
                'numero'      => Venta::generarNumero(),
                'cliente_id'  => $datos['cliente_id'] ?? $citaVinculada?->cliente_id,
                'user_id'     => auth()->id(),
                'cita_id'     => $citaVinculada?->id,
                'fecha'       => now(),
                'subtotal'    => round($subtotal, 2),
                'descuento'   => round($descuento, 2),
                'impuesto'    => $impuesto,
                'total'       => $total,
                'metodo_pago' => $datos['metodo_pago'],
                'estado'      => 'pagada',
                'notas'       => $datos['notas'] ?? null,
            ]);

            // Si la cita tiene bono vinculado y aún no se descontó la sesión, descontar ahora y marcar realizada
            if ($citaVinculada && $citaVinculada->bono_id && ! BonoConsumo::where('cita_id', $citaVinculada->id)->exists()) {
                $bono = Bono::whereKey($citaVinculada->bono_id)->lockForUpdate()->first();
                if ($bono) {
                    if ($bono->estado === 'cancelado') {
                        throw ValidationException::withMessages(['cita_id' => 'El bono vinculado a la cita está cancelado.']);
                    }
                    if ($bono->esta_vencido) {
                        $bono->actualizarEstado();
                        throw ValidationException::withMessages(['cita_id' => 'El bono ' . $bono->codigo . ' venció el ' . $bono->fecha_vencimiento->format('d/m/Y') . '.']);
                    }
                    if ($bono->estado !== 'activo' || $bono->sesiones_restantes <= 0) {
                        throw ValidationException::withMessages(['cita_id' => 'El bono ' . $bono->codigo . ' no tiene sesiones disponibles.']);
                    }

                    $serviciosDesc = $citaVinculada->servicios()->pluck('descripcion')->join(', ');
                    BonoConsumo::create([
                        'bono_id'     => $bono->id,
                        'cita_id'     => $citaVinculada->id,
                        'user_id'     => auth()->id(),
                        'fecha'       => $citaVinculada->fecha->toDateString(),
                        'descripcion' => 'Cita #' . $citaVinculada->id . ($serviciosDesc ? ' · ' . $serviciosDesc : '') . ' (cobro ' . $venta->numero . ')',
                    ]);
                    $bono->increment('sesiones_usadas');
                    $bono->refresh();
                    $bono->actualizarEstado();
                }

                if ($citaVinculada->estado !== 'realizada') {
                    $citaVinculada->update(['estado' => 'realizada']);
                }
            }

            foreach ($datos['items'] as $idx => $it) {
                $sub = round((float) $it['cantidad'] * (float) $it['precio_unitario'], 2);
                VentaItem::create([
                    'venta_id'        => $venta->id,
                    'tipo'            => $it['tipo'],
                    'referencia_id'   => $it['referencia_id'] ?? null,
                    'profesional_id'  => $it['profesional_id'] ?? null,
                    'descripcion'     => $it['descripcion'],
                    'cantidad'        => $it['cantidad'],
                    'precio_unitario' => $it['precio_unitario'],
                    'subtotal'        => $sub,
                ]);

                // Descontar stock si es producto
                if ($it['tipo'] === 'producto' && ! empty($it['referencia_id'])) {
                    $producto = Producto::whereKey($it['referencia_id'])->lockForUpdate()->first();
                    if ($producto && $producto->stock_actual > 0) {
                        $cant = max(1, (int) round((float) $it['cantidad']));
                        $anterior = (int) $producto->stock_actual;
                        $nuevo = max(0, $anterior - $cant);
                        $descontado = $anterior - $nuevo;

                        if ($descontado > 0) {
                            $producto->update(['stock_actual' => $nuevo]);
                            MovimientoStock::create([
                                'producto_id'    => $producto->id,
                                'tipo'           => 'salida',
                                'cantidad'       => $descontado,
                                'stock_anterior' => $anterior,
                                'stock_nuevo'    => $nuevo,
                                'motivo'         => 'Venta ' . $venta->numero,
                                'referencia'     => 'venta:' . $venta->id,
                                'user_id'        => auth()->id(),
                            ]);
                        }
                    }
                }

                // Emitir bono(s) reales si es ítem tipo bono
                if ($it['tipo'] === 'bono' && isset($plantillasBono[$idx])) {
                    $plantilla = $plantillasBono[$idx];
                    $cantidadBonos = (int) round((float) $it['cantidad']);
                    for ($i = 0; $i < $cantidadBonos; $i++) {
                        do {
                            $codigo = 'BNO-' . strtoupper(Str::random(6));
                        } while (Bono::where('codigo', $codigo)->exists());

                        Bono::create([
                            'codigo'            => $codigo,
                            'cliente_id'        => $datos['cliente_id'],
                            'plantilla_id'      => $plantilla->id,
                            'nombre'            => $plantilla->nombre,
                            'sesiones_total'    => $plantilla->sesiones_total,
                            'sesiones_usadas'   => 0,
                            'fecha_compra'      => now()->toDateString(),
                            'fecha_vencimiento' => now()->addDays($plantilla->validez_dias)->toDateString(),
                            'precio_pagado'     => $it['precio_unitario'],
                            'estado'            => 'activo',
                            'notas'             => 'Emitido desde TPV [venta:' . $venta->id . '] ' . $venta->numero,
                        ]);
                    }
                }
            }

            if ($datos['metodo_pago'] === 'mixto') {
                foreach ($datos['pagos'] as $pago) {
                    VentaPago::create([
                        'venta_id'   => $venta->id,
                        'metodo'     => $pago['metodo'],
                        'monto'      => round((float) $pago['monto'], 2),
                        'referencia' => $pago['referencia'] ?? null,
                    ]);
                }
            } else {
                VentaPago::create([
                    'venta_id' => $venta->id,
                    'metodo'   => $datos['metodo_pago'],
                    'monto'    => $total,
                ]);
            }

            return $venta;
        });

        return redirect()->route('ventas.show', $venta)->with('success', 'Venta registrada correctamente.');
    }

    public function show(Venta $venta): View
    {
        $venta->load(['cliente', 'user', 'items', 'pagos', 'cita.bono', 'cita.bonoConsumo.bono']);
        $bonosEmitidos = Bono::where('notas', 'like', '%[venta:' . $venta->id . ']%')
            ->orderBy('id')
            ->get(['id', 'codigo', 'nombre', 'sesiones_total', 'sesiones_usadas', 'estado']);

        return view('ventas.show', compact('venta', 'bonosEmitidos'));
    }

    public function anular(Venta $venta): RedirectResponse
    {
        $resultado = DB::transaction(function () use ($venta) {
            $venta = Venta::whereKey($venta->id)->lockForUpdate()->firstOrFail();

            if ($venta->estado === 'anulada') {
                return ['error' => 'Esta venta ya está anulada.'];
            }

            $venta->update(['estado' => 'anulada']);

            // Reponer stock exactamente por las salidas registradas para esta venta
            $salidas = MovimientoStock::where('referencia', 'venta:' . $venta->id)
                ->where('tipo', 'salida')
                ->get();

            $unidadesRepuestas = 0;
            foreach ($salidas as $salida) {
                $producto = Producto::whereKey($salida->producto_id)->lockForUpdate()->first();
                if (! $producto) {
                    continue;
                }
                $cant = (int) $salida->cantidad;
                if ($cant <= 0) {
                    continue;
                }
                $anterior = (int) $producto->stock_actual;
                $nuevo = $anterior + $cant;
                $producto->update(['stock_actual' => $nuevo]);

                MovimientoStock::create([
                    'producto_id'    => $producto->id,
                    'tipo'           => 'entrada',
                    'cantidad'       => $cant,
                    'stock_anterior' => $anterior,
                    'stock_nuevo'    => $nuevo,
                    'motivo'         => 'Anulación venta ' . $venta->numero,
                    'referencia'     => 'anulacion_venta:' . $venta->id,
                    'user_id'        => auth()->id(),
                ]);

                $unidadesRepuestas += $cant;
            }

            // Cancelar bonos emitidos desde esta venta que aún no hayan tenido consumos
            $bonos = Bono::where('notas', 'like', '%[venta:' . $venta->id . ']%')->get();
            $bonosCancelados = 0;
            $bonosConUso = 0;
            foreach ($bonos as $bono) {
                if ($bono->estado === 'activo' && $bono->sesiones_usadas === 0) {
                    $bono->update(['estado' => 'cancelado']);
                    $bonosCancelados++;
                } elseif ($bono->sesiones_usadas > 0) {
                    $bonosConUso++;
                }
            }

            return [
                'unidades'        => $unidadesRepuestas,
                'bonosCancelados' => $bonosCancelados,
                'bonosConUso'     => $bonosConUso,
            ];
        });

        if (isset($resultado['error'])) {
            return back()->with('error', $resultado['error']);
        }

        $detalles = [];
        if ($resultado['unidades'] > 0) {
            $detalles[] = $resultado['unidades'] . ' unidad(es) repuestas al stock';
        }
        if ($resultado['bonosCancelados'] > 0) {
            $detalles[] = $resultado['bonosCancelados'] . ' bono(s) cancelado(s)';
        }
        if ($resultado['bonosConUso'] > 0) {
            $detalles[] = $resultado['bonosConUso'] . ' bono(s) ya tenían sesiones consumidas y no se cancelaron';
        }

        $msg = 'Venta anulada.' . (empty($detalles) ? '' : ' ' . implode('; ', $detalles) . '.');

        return back()->with('success', $msg);
    }
}
