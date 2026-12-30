<?php

namespace App\Http\Controllers;

use App\Models\Cabina;
use App\Models\Cita;
use App\Models\CitaServicio;
use App\Models\Cliente;
use App\Models\ConfiguracionEmpresa;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $esAdmin = $user->esAdmin();
        $esProfesional = $user->rol === 'profesional';
        $puedeVender = $user->tieneRol(['admin', 'recepcionista', 'cajero']);
        $puedeAgendar = $user->tieneRol(['admin', 'recepcionista', 'profesional']);

        $permisos = [
            'verFinanzasAdmin' => $esAdmin,
            'verVentasDia'     => $puedeVender,
            'puedeAgendar'     => $puedeAgendar,
            'esProfesional'    => $esProfesional,
        ];

        $hoy = Carbon::today();
        $inicioSemana = Carbon::now()->startOfWeek();

        /* ============== KPIs ============== */
        $citasHoyQuery = Cita::whereDate('fecha', $hoy)->whereNotIn('estado', ['cancelada', 'no_show']);
        if ($esProfesional) {
            $citasHoyQuery->where('profesional_id', $user->id);
        }

        $sucursalesActivas = Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']);

        $citasPorCabina = (clone $citasHoyQuery)
            ->selectRaw('cabina_id, COUNT(*) as total')
            ->groupBy('cabina_id')
            ->pluck('total', 'cabina_id')
            ->all();

        $ventasConteos = [];
        $ventasMontos = [];
        if ($puedeVender) {
            $ventasPorCabina = Venta::leftJoin('citas', 'citas.id', '=', 'ventas.cita_id')
                ->whereDate('ventas.fecha', $hoy)
                ->where('ventas.estado', 'pagada')
                ->selectRaw('citas.cabina_id as cabina_id, COUNT(ventas.id) as cantidad, SUM(ventas.total) as monto')
                ->groupBy('citas.cabina_id')
                ->get();
            foreach ($ventasPorCabina as $row) {
                $key = $row->cabina_id ?? '';
                $ventasConteos[$key] = (int) $row->cantidad;
                $ventasMontos[$key] = (float) $row->monto;
            }
        }

        $clientesNuevosIds = Cliente::where('created_at', '>=', $inicioSemana)->pluck('id');
        $cabinaPorCliente = [];
        if ($clientesNuevosIds->isNotEmpty()) {
            $citasClientes = Cita::whereIn('cliente_id', $clientesNuevosIds)
                ->whereNotNull('cabina_id')
                ->orderByRaw("CASE WHEN estado != 'cancelada' THEN 0 ELSE 1 END")
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->get(['cliente_id', 'cabina_id']);
            foreach ($citasClientes as $c) {
                if (! isset($cabinaPorCliente[$c->cliente_id])) {
                    $cabinaPorCliente[$c->cliente_id] = $c->cabina_id;
                }
            }
        }
        $clientesPorCabina = [];
        foreach ($clientesNuevosIds as $cid) {
            $key = $cabinaPorCliente[$cid] ?? '';
            $clientesPorCabina[$key] = ($clientesPorCabina[$key] ?? 0) + 1;
        }

        $desgloseSucursales = [
            'citas_hoy'       => $this->armarDesgloseSucursales($sucursalesActivas, $citasPorCabina),
            'ventas_hoy'      => $puedeVender ? $this->armarDesgloseSucursales($sucursalesActivas, $ventasConteos, $ventasMontos) : [],
            'clientes_nuevos' => $this->armarDesgloseSucursales($sucursalesActivas, $clientesPorCabina),
        ];

        $stats = [
            'citas_hoy'       => $citasHoyQuery->count(),
            'ventas_hoy'      => $puedeVender
                                    ? (float) Venta::whereDate('fecha', $hoy)->where('estado', 'pagada')->sum('total')
                                    : 0.0,
            'clientes_nuevos' => $clientesNuevosIds->count(),
            'profesionales'   => User::where('rol', 'profesional')->where('activo', true)->count(),
            'usuarios_total'  => User::where('activo', true)->count(),
            'productos_bajo'  => Producto::whereColumn('stock_actual', '<=', 'stock_minimo')->where('activo', true)->count(),
            'ventas_mes'      => $esAdmin
                                    ? (float) Venta::where('estado', 'pagada')
                                        ->whereMonth('fecha', now()->month)
                                        ->whereYear('fecha', now()->year)
                                        ->sum('total')
                                    : 0.0,
            'mis_citas_mes'   => $esProfesional
                                    ? Cita::where('profesional_id', $user->id)
                                        ->where('estado', 'realizada')
                                        ->whereMonth('fecha', now()->month)
                                        ->whereYear('fecha', now()->year)
                                        ->count()
                                    : 0,
        ];

        /* ============== GRÁFICO 1: Ventas últimos 14 días (solo admin) ============== */
        $ventasPorDia = collect();
        if ($esAdmin) {
            for ($i = 13; $i >= 0; $i--) {
                $fecha = Carbon::today()->subDays($i);
                $total = (float) Venta::whereDate('fecha', $fecha)
                    ->where('estado', 'pagada')
                    ->sum('total');
                $ventasPorDia->push([
                    'fecha' => $fecha->format('Y-m-d'),
                    'label' => $fecha->locale('es')->isoFormat('D MMM'),
                    'total' => $total,
                ]);
            }
        }

        /* ============== GRÁFICO 2: Citas por estado ============== */
        $citasPorEstado = Cita::selectRaw('estado, COUNT(*) as total')
            ->when($esProfesional, fn ($q) => $q->where('profesional_id', $user->id))
            ->whereDate('fecha', '>=', Carbon::today()->subDays(30))
            ->whereDate('fecha', '<=', Carbon::today()->addDays(15))
            ->groupBy('estado')
            ->pluck('total', 'estado')
            ->toArray();

        $estadosLabel = [
            'pendiente'  => 'Pendientes',
            'confirmada' => 'Confirmadas',
            'realizada'  => 'Realizadas',
            'cancelada'  => 'Canceladas',
            'no_show'    => 'No asistieron',
        ];
        $estadosColor = [
            'pendiente'  => '#e08a1e',
            'confirmada' => '#2577c4',
            'realizada'  => '#26994d',
            'cancelada'  => '#d63638',
            'no_show'    => '#7c3aed',
        ];

        $donutData = [];
        $totalDonut = 0;
        foreach ($estadosLabel as $key => $label) {
            $totalDonut += (int) ($citasPorEstado[$key] ?? 0);
        }
        foreach ($estadosLabel as $key => $label) {
            $val = (int) ($citasPorEstado[$key] ?? 0);
            $donutData[] = [
                'key'        => $key,
                'label'      => $label,
                'value'      => $val,
                'porcentaje' => $totalDonut > 0 ? round(($val / $totalDonut) * 100, 1) : 0.0,
                'color'      => $estadosColor[$key],
            ];
        }
        usort($donutData, fn (array $a, array $b) => ($b['value'] <=> $a['value']) ?: strcmp($a['label'], $b['label']));

        /* ============== GRÁFICO 3: Top servicios (últimos 30 días) ============== */
        $topServicios = CitaServicio::selectRaw('cita_servicios.descripcion, COUNT(*) as total, SUM(cita_servicios.precio) as ingresos')
            ->join('citas', 'citas.id', '=', 'cita_servicios.cita_id')
            ->when($esProfesional, fn ($q) => $q->where('citas.profesional_id', $user->id))
            ->whereDate('citas.fecha', '>=', Carbon::today()->subDays(30))
            ->whereNotIn('citas.estado', ['cancelada', 'no_show'])
            ->groupBy('cita_servicios.descripcion')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        /* ============== GRÁFICO 4: Métodos de pago (desglosando venta_pagos) ============== */
        $ventasPorMetodo = collect();
        $ventasMixtasCount = 0;
        $totalMetodosPago = 0.0;
        $configEmpresa = ConfiguracionEmpresa::obtener();
        $metodosActivosKeys = $configEmpresa->metodosPagoActivos();
        $permiteMixto = $configEmpresa->permitePagoMixto();
        if ($puedeVender) {
            $filtroPeriodo = fn ($q) => $esAdmin
                ? $q->whereMonth('ventas.fecha', now()->month)->whereYear('ventas.fecha', now()->year)
                : $q->whereDate('ventas.fecha', $hoy);

            $rawMetodos = DB::table('venta_pagos')
                ->join('ventas', 'ventas.id', '=', 'venta_pagos.venta_id')
                ->selectRaw('venta_pagos.metodo as metodo_pago, SUM(venta_pagos.monto) as total, COUNT(DISTINCT venta_pagos.venta_id) as cantidad')
                ->where('ventas.estado', 'pagada')
                ->tap($filtroPeriodo)
                ->groupBy('venta_pagos.metodo')
                ->get()
                ->keyBy('metodo_pago');

            $ventasMixtasCount = (int) DB::table('ventas')
                ->where('ventas.estado', 'pagada')
                ->where('ventas.metodo_pago', 'mixto')
                ->tap($filtroPeriodo)
                ->count();

            $catalogo = ConfiguracionEmpresa::METODOS_PAGO_CATALOGO;
            $filas = [];
            // Siempre incluir los métodos configurados como activos
            foreach ($metodosActivosKeys as $key) {
                $meta = $catalogo[$key] ?? ['label' => ucfirst($key), 'color' => '#888888'];
                $r = $rawMetodos->get($key);
                $total = (float) ($r->total ?? 0);
                $totalMetodosPago += $total;
                $filas[] = [
                    'metodo_pago' => $key,
                    'label'       => $meta['label'],
                    'color'       => $meta['color'],
                    'inactivo'    => false,
                    'total'       => $total,
                    'cantidad'    => (int) ($r->cantidad ?? 0),
                ];
            }
            // Incluir métodos desactivados solo si aún tienen monto histórico > 0 en el periodo
            foreach ($catalogo as $key => $meta) {
                if (in_array($key, $metodosActivosKeys, true)) {
                    continue;
                }
                $r = $rawMetodos->get($key);
                $total = (float) ($r->total ?? 0);
                if ($total <= 0) {
                    continue;
                }
                $totalMetodosPago += $total;
                $filas[] = [
                    'metodo_pago' => $key,
                    'label'       => $meta['label'] . ' (inactivo)',
                    'color'       => '#9b8f99',
                    'inactivo'    => true,
                    'total'       => $total,
                    'cantidad'    => (int) ($r->cantidad ?? 0),
                ];
            }

            // Ordenar siempre de mayor a menor monto/porcentaje
            usort($filas, fn (array $a, array $b) => ($b['total'] <=> $a['total']) ?: strcmp($a['label'], $b['label']));

            $ventasPorMetodo = collect($filas)->map(function (array $f) use ($totalMetodosPago) {
                $f['porcentaje'] = $totalMetodosPago > 0
                    ? round(($f['total'] / $totalMetodosPago) * 100, 1)
                    : 0.0;
                return (object) $f;
            });
        }
        $metodosActivosLabels = array_map(fn ($k) => ConfiguracionEmpresa::METODOS_PAGO_CATALOGO[$k]['label'] ?? ucfirst($k), $metodosActivosKeys);

        /* ============== Próximas citas ============== */
        $proximasCitas = Cita::with(['cliente', 'profesional', 'cabina', 'servicios'])
            ->when($esProfesional, fn ($q) => $q->where('profesional_id', $user->id))
            ->whereDate('fecha', '>=', $hoy)
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->limit(6)
            ->get();

        /* ============== Top profesionales (solo admin) ============== */
        $topProfesionales = collect();
        if ($esAdmin) {
            $topProfesionales = Cita::selectRaw('profesional_id, COUNT(*) as total_citas, SUM(total) as ingresos')
                ->with('profesional:id,name,rol')
                ->whereNotNull('profesional_id')
                ->whereDate('fecha', '>=', Carbon::today()->subDays(30))
                ->where('estado', 'realizada')
                ->groupBy('profesional_id')
                ->orderByDesc('total_citas')
                ->limit(4)
                ->get();
        }

        /* ============== Accesos rápidos según rol ============== */
        $accesosRapidos = [];
        if ($puedeAgendar) {
            $accesosRapidos[] = ['titulo' => 'Nueva cita', 'icono' => 'calendar-plus', 'ruta' => route('citas.create'), 'color' => 'primary'];
        } else {
            $accesosRapidos[] = ['titulo' => 'Agenda de citas', 'icono' => 'calendar-week', 'ruta' => route('citas.index'), 'color' => 'primary'];
        }

        if ($puedeVender) {
            $accesosRapidos[] = ['titulo' => 'Punto de venta', 'icono' => 'cash-stack', 'ruta' => route('ventas.tpv'), 'color' => 'success'];
            $accesosRapidos[] = ['titulo' => 'Nuevo cliente', 'icono' => 'person-plus', 'ruta' => route('clientes.create'), 'color' => 'info'];
            $accesosRapidos[] = ['titulo' => 'Historial ventas', 'icono' => 'receipt', 'ruta' => route('ventas.index'), 'color' => 'warning'];
        } else {
            $accesosRapidos[] = ['titulo' => 'Clientes', 'icono' => 'people', 'ruta' => route('clientes.index'), 'color' => 'info'];
            $accesosRapidos[] = ['titulo' => 'Productos', 'icono' => 'box-seam', 'ruta' => route('productos.index'), 'color' => 'warning'];
            $accesosRapidos[] = ['titulo' => 'Tratamientos', 'icono' => 'heart-pulse', 'ruta' => route('tratamientos.index'), 'color' => 'success'];
        }

        return view('dashboard.index', compact(
            'stats', 'desgloseSucursales', 'permisos', 'ventasPorDia', 'donutData', 'topServicios',
            'ventasPorMetodo', 'ventasMixtasCount', 'totalMetodosPago', 'metodosActivosLabels', 'permiteMixto',
            'proximasCitas', 'topProfesionales', 'accesosRapidos', 'hoy'
        ));
    }

    /**
     * Construye el desglose por sucursal activa (y "Sin sucursal" si aplica) para una tarjeta KPI.
     */
    private function armarDesgloseSucursales($sucursales, array $conteos, array $montos = []): array
    {
        $resultado = [];
        $idsActivos = [];

        foreach ($sucursales as $sucursal) {
            $idsActivos[] = $sucursal->id;
            $resultado[] = [
                'id'       => $sucursal->id,
                'nombre'   => $sucursal->nombre,
                'color'    => $sucursal->color ?: '#7a3d5e',
                'cantidad' => (int) ($conteos[$sucursal->id] ?? 0),
                'monto'    => (float) ($montos[$sucursal->id] ?? 0),
            ];
        }

        // Incluir citas/registros sin sucursal asignada o de sucursales inactivas si tienen cantidad > 0
        $sinSucursalCant = 0;
        $sinSucursalMonto = 0.0;
        foreach ($conteos as $key => $cant) {
            if ($key === '' || ! in_array((int) $key, $idsActivos, true)) {
                $sinSucursalCant += (int) $cant;
                $sinSucursalMonto += (float) ($montos[$key] ?? 0);
            }
        }

        if ($sinSucursalCant > 0) {
            $resultado[] = [
                'id'       => null,
                'nombre'   => 'Sin sucursal',
                'color'    => '#8a8190',
                'cantidad' => $sinSucursalCant,
                'monto'    => $sinSucursalMonto,
            ];
        }

        return $resultado;
    }
}
