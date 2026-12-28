<?php

namespace App\Http\Controllers;

use App\Models\Cabina;
use App\Models\CategoriaProducto;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\ProductoStock;
use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductoController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->get('q'));
        $categoria = $request->get('categoria_id');
        $uso = (string) $request->get('uso', '');
        $sucursalId = $request->filled('sucursal_id') ? $request->integer('sucursal_id') : null;
        $stockBajo = $request->boolean('stock_bajo');

        $sucursales = Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']);
        $sucursalExiste = $sucursalId ? $sucursales->contains('id', $sucursalId) : false;
        if (! $sucursalExiste) {
            $sucursalId = null;
        }

        $productos = Producto::with(['categoria', 'proveedor', 'stocks.cabina'])
            ->when($q, fn ($qb) => $qb->where(fn ($w) =>
                $w->where('nombre', 'like', "%{$q}%")->orWhere('codigo', 'like', "%{$q}%")))
            ->when($categoria, fn ($qb) => $qb->where('categoria_id', $categoria))
            ->when($uso === 'venta', fn ($qb) => $qb->where('para_venta', true))
            ->when($uso === 'interno', fn ($qb) => $qb->where('para_uso_interno', true))
            ->when($uso === 'ambos', fn ($qb) => $qb->where('para_venta', true)->where('para_uso_interno', true))
            ->when($stockBajo && $sucursalId, function ($qb) use ($sucursalId) {
                $qb->where(function ($w) use ($sucursalId) {
                    $w->whereHas('stocks', function ($s) use ($sucursalId) {
                        $s->where('cabina_id', $sucursalId)
                          ->whereRaw('producto_stocks.stock_actual <= COALESCE(producto_stocks.stock_minimo, productos.stock_minimo)');
                    })->orWhereDoesntHave('stocks', fn ($s) => $s->where('cabina_id', $sucursalId));
                });
            })
            ->when($stockBajo && ! $sucursalId, fn ($qb) => $qb->whereColumn('stock_actual', '<=', 'stock_minimo'))
            ->orderBy('nombre')
            ->paginate(20)
            ->withQueryString();

        $categorias = CategoriaProducto::orderBy('nombre')->get();

        // KPIs globales de inventario (sin depender de los filtros activos)
        $kpis = [
            'total'       => Producto::count(),
            'activos'     => Producto::where('activo', true)->count(),
            'stock_bajo'  => Producto::where('activo', true)->whereColumn('stock_actual', '<=', 'stock_minimo')->count(),
            'sin_stock'   => Producto::where('activo', true)->where('stock_actual', '<=', 0)->count(),
            'para_venta'  => Producto::where('activo', true)->where('para_venta', true)->count(),
            'uso_interno' => Producto::where('activo', true)->where('para_uso_interno', true)->count(),
        ];

        $todosActivosIds = Producto::where('activo', true)->get(['id', 'stock_minimo']);
        $stocksPorCabina = ProductoStock::whereIn('producto_id', $todosActivosIds->pluck('id'))
            ->get(['producto_id', 'cabina_id', 'stock_actual', 'stock_minimo'])
            ->groupBy('cabina_id');

        $resumenSucursales = $sucursales->map(function ($s) use ($todosActivosIds, $stocksPorCabina) {
            $rows = ($stocksPorCabina->get($s->id) ?? collect())->keyBy('producto_id');
            $unidades = 0;
            $bajos = 0;
            $sinStock = 0;
            foreach ($todosActivosIds as $prod) {
                $row = $rows->get($prod->id);
                $qty = (int) ($row?->stock_actual ?? 0);
                $min = ($row && $row->stock_minimo !== null) ? (int) $row->stock_minimo : (int) $prod->stock_minimo;
                $unidades += $qty;
                if ($qty <= 0) {
                    $sinStock++;
                }
                if ($qty <= $min) {
                    $bajos++;
                }
            }
            return [
                'id'        => $s->id,
                'nombre'    => $s->nombre,
                'color'     => $s->color ?: '#7a3d5e',
                'unidades'  => $unidades,
                'bajos'     => $bajos,
                'sin_stock' => $sinStock,
            ];
        });

        return view('productos.index', compact(
            'productos',
            'categorias',
            'sucursales',
            'kpis',
            'resumenSucursales',
            'q',
            'categoria',
            'uso',
            'sucursalId',
            'stockBajo'
        ));
    }

    public function create(): View
    {
        return view('productos.form', [
            'producto'    => new Producto(['stock_actual' => 0, 'stock_minimo' => 0, 'unidad' => 'unidad', 'para_venta' => true, 'activo' => true]),
            'categorias'  => CategoriaProducto::orderBy('nombre')->get(),
            'proveedores' => Proveedor::orderBy('nombre')->get(),
            'sucursales'  => Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $cabinaInicialId = $request->filled('cabina_inicial_id') ? $request->integer('cabina_inicial_id') : null;
        $sucursales = Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']);

        if ($cabinaInicialId && ! $sucursales->contains('id', $cabinaInicialId)) {
            throw ValidationException::withMessages(['cabina_inicial_id' => 'La sucursal seleccionada no es válida.']);
        }
        if (! $cabinaInicialId && $sucursales->isNotEmpty()) {
            $cabinaInicialId = $sucursales->first()->id;
        }

        DB::transaction(function () use ($datos, $sucursales, $cabinaInicialId) {
            $stockInicial = (int) ($datos['stock_actual'] ?? 0);
            $producto = Producto::create($datos);

            foreach ($sucursales as $suc) {
                $qty = ((int) $suc->id === (int) $cabinaInicialId) ? $stockInicial : 0;
                ProductoStock::create([
                    'producto_id'  => $producto->id,
                    'cabina_id'    => $suc->id,
                    'stock_actual' => $qty,
                    'stock_minimo' => null,
                ]);
            }

            if ($stockInicial > 0) {
                MovimientoStock::create([
                    'producto_id'    => $producto->id,
                    'cabina_id'      => $cabinaInicialId,
                    'tipo'           => 'entrada',
                    'cantidad'       => $stockInicial,
                    'stock_anterior' => 0,
                    'stock_nuevo'    => $stockInicial,
                    'motivo'         => 'Stock inicial',
                    'user_id'        => auth()->id(),
                ]);
            }
        });

        return redirect()->route('productos.index')->with('success', 'Producto creado.');
    }

    public function edit(Producto $producto): View
    {
        return view('productos.form', [
            'producto'    => $producto->load('stocks.cabina'),
            'categorias'  => CategoriaProducto::orderBy('nombre')->get(),
            'proveedores' => Proveedor::orderBy('nombre')->get(),
            'sucursales'  => Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']),
        ]);
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $datos = $this->validar($request, $producto->id);
        // No permitir modificar stock desde aquí (sólo desde movimientos/traspasos)
        unset($datos['stock_actual']);
        $producto->update($datos);
        return redirect()->route('productos.index')->with('success', 'Producto actualizado.');
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        try {
            $producto->delete();
            return redirect()->route('productos.index')->with('success', 'Producto eliminado.');
        } catch (\Throwable $e) {
            return redirect()->route('productos.index')->with('error', 'No se puede eliminar: tiene movimientos o usos registrados.');
        }
    }

    public function moverStock(Request $request, Producto $producto): RedirectResponse
    {
        $haySucursales = Cabina::where('activo', true)->exists();
        $datos = $request->validate([
            'cabina_id' => [$haySucursales ? 'required' : 'nullable', 'exists:cabinas,id'],
            'tipo'      => 'required|in:entrada,salida,ajuste',
            'cantidad'  => 'required|integer|min:1',
            'motivo'    => 'nullable|string|max:100',
        ], [
            'cabina_id.required' => 'Selecciona la sucursal donde se moverá el stock.',
        ]);

        DB::transaction(function () use ($datos, $producto) {
            $producto = Producto::whereKey($producto->id)->lockForUpdate()->firstOrFail();

            if (! empty($datos['cabina_id'])) {
                $cabina = Cabina::findOrFail($datos['cabina_id']);
                $stockRow = $producto->obtenerOCrearStock($cabina->id, true);
                $anterior = (int) $stockRow->stock_actual;
                $cantidad = (int) $datos['cantidad'];

                if ($datos['tipo'] === 'salida' && $cantidad > $anterior) {
                    throw ValidationException::withMessages([
                        'cantidad' => 'Stock insuficiente en ' . $cabina->nombre . ' (disponible: ' . $anterior . ').',
                    ]);
                }

                $nuevo = match ($datos['tipo']) {
                    'entrada' => $anterior + $cantidad,
                    'salida'  => $anterior - $cantidad,
                    'ajuste'  => $cantidad,
                };

                $stockRow->update(['stock_actual' => $nuevo]);
                $producto->sincronizarStockTotal();

                MovimientoStock::create([
                    'producto_id'    => $producto->id,
                    'cabina_id'      => $cabina->id,
                    'tipo'           => $datos['tipo'],
                    'cantidad'       => $cantidad,
                    'stock_anterior' => $anterior,
                    'stock_nuevo'    => $nuevo,
                    'motivo'         => trim((string) ($datos['motivo'] ?? '')) ?: null,
                    'user_id'        => auth()->id(),
                ]);
                return;
            }

            $anterior = (int) $producto->stock_actual;
            $cantidad = (int) $datos['cantidad'];
            if ($datos['tipo'] === 'salida' && $cantidad > $anterior) {
                throw ValidationException::withMessages([
                    'cantidad' => 'Stock insuficiente (disponible: ' . $anterior . ').',
                ]);
            }
            $nuevo = match ($datos['tipo']) {
                'entrada' => $anterior + $cantidad,
                'salida'  => $anterior - $cantidad,
                'ajuste'  => $cantidad,
            };
            $producto->update(['stock_actual' => $nuevo]);
            MovimientoStock::create([
                'producto_id'    => $producto->id,
                'tipo'           => $datos['tipo'],
                'cantidad'       => $cantidad,
                'stock_anterior' => $anterior,
                'stock_nuevo'    => $nuevo,
                'motivo'         => trim((string) ($datos['motivo'] ?? '')) ?: null,
                'user_id'        => auth()->id(),
            ]);
        });

        return redirect()->route('productos.index')->with('success', 'Movimiento de stock registrado.');
    }

    public function traspasar(Request $request, Producto $producto): RedirectResponse
    {
        $datos = $request->validate([
            'cabina_origen_id'  => 'required|exists:cabinas,id',
            'cabina_destino_id' => 'required|exists:cabinas,id|different:cabina_origen_id',
            'cantidad'          => 'required|integer|min:1',
            'motivo'            => 'nullable|string|max:100',
        ], [
            'cabina_destino_id.different' => 'La sucursal de destino debe ser diferente a la de origen.',
        ]);

        $res = DB::transaction(function () use ($datos, $producto) {
            $producto = Producto::whereKey($producto->id)->lockForUpdate()->firstOrFail();
            $origenId = (int) $datos['cabina_origen_id'];
            $destinoId = (int) $datos['cabina_destino_id'];
            $cantidad = (int) $datos['cantidad'];

            $origen = Cabina::findOrFail($origenId);
            $destino = Cabina::findOrFail($destinoId);

            // Asegurar filas existentes y bloquearlas en orden ascendente de ID para evitar deadlocks
            $producto->obtenerOCrearStock($origenId, false);
            $producto->obtenerOCrearStock($destinoId, false);

            $idsOrdenados = [$origenId, $destinoId];
            sort($idsOrdenados);
            $rows = ProductoStock::where('producto_id', $producto->id)
                ->whereIn('cabina_id', $idsOrdenados)
                ->orderBy('cabina_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('cabina_id');

            $stockOrigen = $rows->get($origenId);
            $stockDestino = $rows->get($destinoId);

            $anteriorOrigen = (int) $stockOrigen->stock_actual;
            if ($cantidad > $anteriorOrigen) {
                throw ValidationException::withMessages([
                    'cantidad' => 'Stock insuficiente en ' . $origen->nombre . ' para traspasar (disponible: ' . $anteriorOrigen . ').',
                ]);
            }

            $nuevoOrigen = $anteriorOrigen - $cantidad;
            $nuevoDestino = (int) $stockDestino->stock_actual + $cantidad;

            $stockOrigen->update(['stock_actual' => $nuevoOrigen]);
            $stockDestino->update(['stock_actual' => $nuevoDestino]);
            $producto->sincronizarStockTotal();

            $nota = trim((string) ($datos['motivo'] ?? ''));
            $motivo = 'Traspaso ' . $origen->nombre . ' → ' . $destino->nombre . ($nota !== '' ? ' · ' . $nota : '');

            MovimientoStock::create([
                'producto_id'       => $producto->id,
                'cabina_id'         => $origenId,
                'cabina_destino_id' => $destinoId,
                'tipo'              => 'traspaso',
                'cantidad'          => $cantidad,
                'stock_anterior'    => $anteriorOrigen,
                'stock_nuevo'       => $nuevoOrigen,
                'motivo'            => mb_substr($motivo, 0, 100),
                'user_id'           => auth()->id(),
            ]);

            return [$origen->nombre, $destino->nombre, $cantidad];
        });

        return back()->with('success', "Traspaso registrado: {$res[2]} {$producto->unidad} de {$res[0]} a {$res[1]}.");
    }

    public function movimientos(Request $request, Producto $producto): View
    {
        $producto->load('stocks.cabina');
        $tipo = (string) $request->get('tipo', '');
        if (! in_array($tipo, ['entrada', 'salida', 'ajuste', 'traspaso'], true)) {
            $tipo = '';
        }

        $sucursales = Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']);
        $movimientos = $producto->movimientos()
            ->with(['user', 'cabina', 'cabinaDestino', 'cita'])
            ->when($tipo !== '', fn ($qb) => $qb->where('tipo', $tipo))
            ->paginate(20)
            ->withQueryString();

        $conteos = $producto->movimientos()
            ->reorder()
            ->selectRaw('tipo, COUNT(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        $resumenTipos = [
            'entrada'  => (int) ($conteos['entrada'] ?? 0),
            'salida'   => (int) ($conteos['salida'] ?? 0),
            'ajuste'   => (int) ($conteos['ajuste'] ?? 0),
            'traspaso' => (int) ($conteos['traspaso'] ?? 0),
        ];

        return view('productos.movimientos', compact('producto', 'movimientos', 'sucursales', 'tipo', 'resumenTipos'));
    }

    protected function validar(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'categoria_id'    => 'nullable|exists:categorias_productos,id',
            'proveedor_id'    => 'nullable|exists:proveedores,id',
            'codigo'          => ['nullable', 'string', 'max:50', Rule::unique('productos')->ignore($id)],
            'nombre'          => 'required|string|max:191',
            'descripcion'     => 'nullable|string',
            'precio_compra'   => 'required|numeric|min:0',
            'precio_venta'    => 'required|numeric|min:0',
            'stock_actual'    => 'nullable|integer|min:0',
            'stock_minimo'    => 'nullable|integer|min:0',
            'unidad'          => 'nullable|string|max:20',
            'para_venta'      => 'nullable|boolean',
            'para_uso_interno'=> 'nullable|boolean',
            'activo'          => 'nullable|boolean',
        ]) + [
            'para_venta'       => $request->boolean('para_venta'),
            'para_uso_interno' => $request->boolean('para_uso_interno'),
            'activo'           => $request->boolean('activo', true),
        ];
    }
}
