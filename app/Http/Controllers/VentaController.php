<?php

namespace App\Http\Controllers;

use App\Models\Cabina;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\ConfiguracionEmpresa;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\ProductoStock;
use App\Models\Tratamiento;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaItem;
use App\Models\VentaPago;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VentaController extends Controller
{
    public function index(Request $request): View
    {
        abort_if(auth()->user()->rol === 'profesional', 403);
        $desde = $request->get('desde', now()->subDays(30)->format('Y-m-d'));
        $hasta = $request->get('hasta', now()->format('Y-m-d'));

        $ventas = Venta::with(['cliente', 'user', 'cabina', 'pagos'])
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
        $config = ConfiguracionEmpresa::obtener();
        $metodosActivos = array_values($config->metodosPagoCatalogoActivos());
        $permiteMixto = $config->permitePagoMixto();
        $citaCobro = null;
        $itemsIniciales = [];

        if ($request->filled('cita_id')) {
            $citaCobro = Cita::with([
                'cliente',
                'profesional',
                'servicios',
                'ventaActiva',
            ])->findOrFail($request->integer('cita_id'));

            if ($citaCobro->ventaActiva) {
                return redirect()->route('ventas.show', $citaCobro->ventaActiva)
                    ->with('error', 'Esta cita ya fue cobrada en la venta ' . $citaCobro->ventaActiva->numero . '.');
            }

            if (in_array($citaCobro->estado, ['cancelada', 'no_show'], true)) {
                return redirect()->route('citas.show', $citaCobro)
                    ->with('error', 'No se puede cobrar una cita en estado "' . $citaCobro->estado_label . '".');
            }

            foreach ($citaCobro->servicios as $srv) {
                $itemsIniciales[] = [
                    'tipo'           => 'servicio',
                    'id'             => $srv->tratamiento_id ?: 0,
                    'profesional_id' => $citaCobro->profesional_id,
                    'descripcion'    => $srv->descripcion,
                    'precio'         => (float) $srv->precio,
                    'cantidad'       => 1,
                ];
            }
        }

        $sucursales = Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']);
        $sucursalDefaultId = old('cabina_id', $citaCobro?->cabina_id ?: $sucursales->first()?->id);
        if ($sucursalDefaultId && ! $sucursales->contains('id', (int) $sucursalDefaultId)) {
            $sucursalDefaultId = $sucursales->first()?->id;
        }

        $planesActivosPorCliente = \App\Models\PlanSesion::where('estado', 'activo')
            ->with(['registros', 'pagos.venta:id,estado'])
            ->orderByDesc('id')
            ->get()
            ->filter(fn ($p) => $p->sesiones_restantes > 0 || $p->saldo_pendiente > 0.009)
            ->groupBy('cliente_id')
            ->map(fn ($grupo) => $grupo->map(fn ($p) => [
                'id'         => (int) $p->id,
                'titulo'     => $p->titulo,
                'realizadas' => $p->sesiones_realizadas,
                'total'      => (int) $p->sesiones_total,
                'restantes'  => $p->sesiones_restantes,
                'saldo'      => $p->saldo_pendiente,
                'url'        => route('planes.show', $p),
            ])->values())
            ->all();

        return view('ventas.tpv', [
            'tratamientos'            => $citaCobro ? Tratamiento::activos()->orderBy('nombre')->get() : collect(),
            'citasHoy'                => $citaCobro ? collect() : Cita::with('cliente')->whereDate('fecha', today())->whereNotIn('estado', ['cancelada', 'no_show'])->whereDoesntHave('ventaActiva')->orderBy('hora_inicio')->get(),
            'productos'               => Producto::activos()->paraVenta()->with('stocks')->orderBy('nombre')->get(),
            'sucursales'              => $sucursales,
            'sucursalDefaultId'       => $sucursalDefaultId ? (int) $sucursalDefaultId : null,
            'clientes'                => Cliente::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'apellido', 'telefono', 'email', 'alergias']),
            'planesActivosPorCliente' => $planesActivosPorCliente,
            'profesionales'           => User::where('rol', 'profesional')->where('activo', true)->orderBy('name')->get(['id', 'name']),
            'citaCobro'               => $citaCobro,
            'itemsIniciales'          => $itemsIniciales,
            'metodosActivos'          => $metodosActivos,
            'permiteMixto'            => $permiteMixto,
            'configImpuesto'          => [
                'incluido'   => $config ? (bool) $config->impuesto_incluido : true,
                'porcentaje' => $config ? (float) $config->impuesto_porcentaje : 13.0,
                'nombre'     => $config?->nombre_impuesto ?? 'IVA',
                'simbolo'    => $config?->simbolo_moneda ?? 'Bs',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $config = ConfiguracionEmpresa::obtener();
        $metodosActivos = $config->metodosPagoActivos();
        $permiteMixto = $config->permitePagoMixto();
        $metodosPermitidos = $permiteMixto
            ? array_merge($metodosActivos, ['mixto'])
            : $metodosActivos;
        $labelsPermitidos = implode(', ', array_map(fn ($m) => Venta::metodoLabel($m), $metodosPermitidos));

        $datos = $request->validate([
            'cliente_id'              => 'nullable|exists:clientes,id',
            'cita_id'                 => 'nullable|exists:citas,id',
            'cabina_id'               => 'nullable|exists:cabinas,id',
            'metodo_pago'             => ['required', 'in:' . implode(',', $metodosPermitidos)],
            'descuento'               => 'nullable|numeric|min:0',
            'notas'                   => 'nullable|string',
            'items'                   => 'required|array|min:1',
            'items.*.tipo'            => 'required|in:servicio,producto,otro',
            'items.*.referencia_id'   => 'nullable|integer',
            'items.*.profesional_id'  => 'nullable|exists:users,id',
            'items.*.descripcion'     => 'required|string|max:191',
            'items.*.cantidad'        => 'required|numeric|min:0.01',
            'items.*.precio_unitario' => 'required|numeric|min:0',
            'pagos'                   => 'required_if:metodo_pago,mixto|array|min:2',
            'pagos.*.metodo'          => ['required_with:pagos', 'in:' . implode(',', $metodosActivos)],
            'pagos.*.monto'           => 'required_with:pagos|numeric|gt:0',
            'pagos.*.referencia'      => 'nullable|string|max:191',
        ], [
            'pagos.required_if' => 'Debes ingresar al menos dos métodos de pago para el pago mixto.',
            'pagos.min'         => 'Debes ingresar al menos dos métodos de pago para el pago mixto.',
            'metodo_pago.in'    => 'Método de pago no válido. Activos: ' . $labelsPermitidos . '.',
            'pagos.*.metodo.in' => 'Método de pago no válido en el desglose mixto.',
        ]);

        // Resolver cita previa (si existe) para fijar cliente antes de validar precios
        $citaPrevia = null;
        if (! empty($datos['cita_id'])) {
            $citaPrevia = Cita::with(['servicios'])->findOrFail($datos['cita_id']);
            $datos['cliente_id'] = $citaPrevia->cliente_id;
        }

        $tieneProductos = collect($datos['items'])->contains(fn ($it) => $it['tipo'] === 'producto' && ! empty($it['referencia_id']));
        $haySucursales = Cabina::where('activo', true)->exists();
        if (empty($datos['cita_id']) && collect($datos['items'])->contains('tipo', 'servicio')) {
            throw ValidationException::withMessages(['items' => 'Los servicios se cobran desde su cita. Usa "Sin cita" si no agendó.']);
        }
        $cabinaVentaId = ! empty($datos['cabina_id']) ? (int) $datos['cabina_id'] : ($citaPrevia?->cabina_id ? (int) $citaPrevia->cabina_id : null);
        if ($tieneProductos && $haySucursales && ! $cabinaVentaId) {
            throw ValidationException::withMessages([
                'cabina_id' => 'Debes seleccionar la sucursal desde la cual se descontará el stock de los productos.',
            ]);
        }

        // Sanear precios reales desde BD
        foreach ($datos['items'] as $idx => &$it) {
            if ($it['tipo'] === 'producto' && ! empty($it['referencia_id'])) {
                $cantidadProd = (float) $it['cantidad'];
                if ($cantidadProd < 1 || floor($cantidadProd) !== $cantidadProd) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.cantidad" => 'La cantidad de productos debe ser un número entero mayor o igual a 1.',
                    ]);
                }
                $prod = Producto::find($it['referencia_id']);
                if (! $prod) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.referencia_id" => 'Uno de los productos seleccionados ya no existe.',
                    ]);
                }
                $it['precio_unitario'] = (float) $prod->precio_venta;
                $it['descripcion'] = $prod->nombre;
            } elseif ($it['tipo'] === 'servicio' && ! empty($it['referencia_id'])) {
                $srvCita = $citaPrevia?->servicios->first(fn ($s) => (int) $s->tratamiento_id === (int) $it['referencia_id']);
                if ($srvCita) {
                    $it['precio_unitario'] = (float) $srvCita->precio;
                } else {
                    $trat = Tratamiento::find($it['referencia_id']);
                    if ($trat) {
                        $it['precio_unitario'] = (float) $trat->precio;
                    }
                }
            }
        }
        unset($it);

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

        $venta = DB::transaction(function () use ($datos, $subtotal, $descuento, $impuesto, $total, $cabinaVentaId) {
            $citaVinculada = null;
            if (! empty($datos['cita_id'])) {
                $citaVinculada = Cita::with('servicios')->whereKey($datos['cita_id'])->lockForUpdate()->firstOrFail();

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
                'cliente_id'  => $citaVinculada?->cliente_id ?? ($datos['cliente_id'] ?? null),
                'user_id'     => auth()->id(),
                'cita_id'     => $citaVinculada?->id,
                'cabina_id'   => $cabinaVentaId,
                'fecha'       => now(),
                'subtotal'    => round($subtotal, 2),
                'descuento'   => round($descuento, 2),
                'impuesto'    => $impuesto,
                'total'       => $total,
                'metodo_pago' => $datos['metodo_pago'],
                'estado'      => 'pagada',
                'notas'       => $datos['notas'] ?? null,
            ]);

            // Al cobrar cualquier cita que aún no esté realizada, marcarla realizada y registrar quién la atendió
            if ($citaVinculada && $citaVinculada->estado !== 'realizada') {
                \DB::table('ventas')->where('id', $venta->id)->update([
                    'estado_cita_previo'      => $citaVinculada->estado,
                    'profesional_cita_previo' => $citaVinculada->profesional_id,
                ]);
                $citaVinculada->update([
                    'estado'         => 'realizada',
                    'profesional_id' => $citaVinculada->profesional_id ?: auth()->id(),
                ]);
            }

            // Validar stock total requerido por producto antes de crear items o descontar
            $cantidadesPorProducto = [];
            foreach ($datos['items'] as $it) {
                if ($it['tipo'] === 'producto' && ! empty($it['referencia_id'])) {
                    $pid = (int) $it['referencia_id'];
                    $cantidadesPorProducto[$pid] = ($cantidadesPorProducto[$pid] ?? 0) + (int) round((float) $it['cantidad']);
                }
            }

            if (! empty($cantidadesPorProducto)) {
                ksort($cantidadesPorProducto);
                $cabinaVenta = $cabinaVentaId ? Cabina::find($cabinaVentaId) : null;

                foreach ($cantidadesPorProducto as $pid => $cantReq) {
                    $producto = Producto::whereKey($pid)->lockForUpdate()->first();
                    if (! $producto) {
                        throw ValidationException::withMessages([
                            'items' => 'Uno de los productos del carrito ya no existe.',
                        ]);
                    }

                    if ($cabinaVenta) {
                        $stockRow = $producto->obtenerOCrearStock($cabinaVenta->id, true);
                        $disponible = (int) $stockRow->stock_actual;
                        if ($cantReq > $disponible) {
                            throw ValidationException::withMessages([
                                'items' => "Stock insuficiente de \"{$producto->nombre}\" en {$cabinaVenta->nombre}: disponible {$disponible}, solicitado {$cantReq}.",
                            ]);
                        }
                        $nuevo = $disponible - $cantReq;
                        $stockRow->update(['stock_actual' => $nuevo]);
                        $producto->sincronizarStockTotal();

                        MovimientoStock::create([
                            'producto_id'    => $producto->id,
                            'cabina_id'      => $cabinaVenta->id,
                            'tipo'           => 'salida',
                            'cantidad'       => $cantReq,
                            'stock_anterior' => $disponible,
                            'stock_nuevo'    => $nuevo,
                            'motivo'         => 'Venta ' . $venta->numero,
                            'referencia'     => 'venta:' . $venta->id,
                            'user_id'        => auth()->id(),
                        ]);
                    } else {
                        $disponible = (int) $producto->stock_actual;
                        if ($cantReq > $disponible) {
                            throw ValidationException::withMessages([
                                'items' => "Stock insuficiente de \"{$producto->nombre}\": disponible {$disponible}, solicitado {$cantReq}.",
                            ]);
                        }
                        $nuevo = $disponible - $cantReq;
                        $producto->update(['stock_actual' => $nuevo]);

                        MovimientoStock::create([
                            'producto_id'    => $producto->id,
                            'tipo'           => 'salida',
                            'cantidad'       => $cantReq,
                            'stock_anterior' => $disponible,
                            'stock_nuevo'    => $nuevo,
                            'motivo'         => 'Venta ' . $venta->numero,
                            'referencia'     => 'venta:' . $venta->id,
                            'user_id'        => auth()->id(),
                        ]);
                    }
                }
            }

            foreach ($datos['items'] as $it) {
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
            }

            if ($datos['metodo_pago'] === 'mixto') {
                foreach ($datos['pagos'] as $pago) {
                    $ref = trim((string) ($pago['referencia'] ?? ''));
                    VentaPago::create([
                        'venta_id'   => $venta->id,
                        'metodo'     => $pago['metodo'],
                        'monto'      => round((float) $pago['monto'], 2),
                        'referencia' => $ref !== '' ? $ref : null,
                    ]);
                }
            } else {
                VentaPago::create([
                    'venta_id'   => $venta->id,
                    'metodo'     => $datos['metodo_pago'],
                    'monto'      => $total,
                    'referencia' => null,
                ]);
            }

            return $venta;
        });

        return redirect()->route('ventas.show', $venta)->with('success', 'Venta registrada correctamente.');
    }

    public function show(Venta $venta): View
    {
        abort_if(auth()->user()->rol === 'profesional' && $venta->user_id !== auth()->id(), 403);
        $venta->load(['cliente', 'user', 'cabina', 'items', 'pagos', 'cita']);

        return view('ventas.show', compact('venta'));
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
            $fallbackCabinaId = Cabina::where('activo', true)->orderBy('nombre')->value('id');
            foreach ($salidas as $salida) {
                $producto = Producto::whereKey($salida->producto_id)->lockForUpdate()->first();
                if (! $producto) {
                    continue;
                }
                $cant = (int) $salida->cantidad;
                if ($cant <= 0) {
                    continue;
                }

                $cabinaRestaurarId = $salida->cabina_id ?: $venta->cabina_id ?: $fallbackCabinaId;
                if ($cabinaRestaurarId) {
                    $stockRow = $producto->obtenerOCrearStock((int) $cabinaRestaurarId, true);
                    $anterior = (int) $stockRow->stock_actual;
                    $nuevo = $anterior + $cant;
                    $stockRow->update(['stock_actual' => $nuevo]);
                    $producto->sincronizarStockTotal();

                    MovimientoStock::create([
                        'producto_id'    => $producto->id,
                        'cabina_id'      => (int) $cabinaRestaurarId,
                        'tipo'           => 'entrada',
                        'cantidad'       => $cant,
                        'stock_anterior' => $anterior,
                        'stock_nuevo'    => $nuevo,
                        'motivo'         => 'Anulación venta ' . $venta->numero,
                        'referencia'     => 'anulacion_venta:' . $venta->id,
                        'user_id'        => auth()->id(),
                    ]);
                } else {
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
                }

                $unidadesRepuestas += $cant;
            }

            // Si esta venta estuvo vinculada a una cita, dejarla disponible para cobro nuevamente
            $citaLiberada = (bool) $venta->cita_id;
            if ($venta->cita_id && $venta->estado_cita_previo) {
                Cita::whereKey($venta->cita_id)->where('estado', 'realizada')->update([
                    'estado'         => $venta->estado_cita_previo,
                    'profesional_id' => $venta->profesional_cita_previo,
                ]);
            }

            // Si esta venta era un abono de plan de sesiones, recalcular estado/saldo del plan
            $planAfectado = \App\Models\PlanSesionPago::where('venta_id', $venta->id)->with('plan')->first()?->plan;
            if ($planAfectado) {
                $planAfectado->unsetRelation('pagos');
                $planAfectado->sincronizarEstado();
            }

            return [
                'unidades'     => $unidadesRepuestas,
                'citaLiberada' => $citaLiberada,
                'planTitulo'   => $planAfectado?->titulo,
            ];
        });

        if (isset($resultado['error'])) {
            return back()->with('error', $resultado['error']);
        }

        $detalles = [];
        if ($resultado['unidades'] > 0) {
            $detalles[] = $resultado['unidades'] . ' unidad(es) repuestas al stock';
        }
        if (! empty($resultado['citaLiberada'])) {
            $detalles[] = 'la cita quedó disponible para cobro nuevamente';
        }
        if (! empty($resultado['planTitulo'])) {
            $detalles[] = 'se actualizó el saldo del plan «' . $resultado['planTitulo'] . '»';
        }

        $msg = 'Venta anulada.' . (empty($detalles) ? '' : ' ' . implode('; ', $detalles) . '.');

        return back()->with('success', $msg);
    }
}
