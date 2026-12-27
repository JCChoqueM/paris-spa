<?php

namespace App\Http\Controllers;

use App\Models\Bono;
use App\Models\Cabina;
use App\Models\Cita;
use App\Models\CitaServicio;
use App\Models\Cliente;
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
        $puedeAgendar = $user->tieneRol(['admin', 'recepcionista']);

        $permisos = [
            'verFinanzasAdmin' => $esAdmin,
            'verVentasDia'     => $puedeVender,
            'puedeAgendar'     => $puedeAgendar,
            'esProfesional'    => $esProfesional,
        ];

        $hoy = Carbon::today();
        $inicioSemana = Carbon::now()->startOfWeek();

        /* ============== KPIs ============== */
        $citasHoyQuery = Cita::whereDate('fecha', $hoy)->whereNotIn('estado', ['cancelada']);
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

        $bonosActivosIds = Bono::where('estado', 'activo')->pluck('id');
        $cabinaPorBono = [];
        if ($bonosActivosIds->isNotEmpty()) {
            $citasBono = Cita::whereIn('bono_id', $bonosActivosIds)
                ->whereNotNull('cabina_id')
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->get(['bono_id', 'cabina_id']);
            foreach ($citasBono as $c) {
                if (! isset($cabinaPorBono[$c->bono_id])) {
                    $cabinaPorBono[$c->bono_id] = $c->cabina_id;
                }
            }

            $restantes = $bonosActivosIds->diff(array_keys($cabinaPorBono));
            if ($restantes->isNotEmpty()) {
                $consumos = DB::table('bono_consumos')
                    ->join('citas', 'citas.id', '=', 'bono_consumos.cita_id')
                    ->whereIn('bono_consumos.bono_id', $restantes)
                    ->whereNotNull('citas.cabina_id')
                    ->orderByDesc('bono_consumos.fecha')
                    ->orderByDesc('bono_consumos.id')
                    ->get(['bono_consumos.bono_id', 'citas.cabina_id']);
                foreach ($consumos as $con) {
                    if (! isset($cabinaPorBono[$con->bono_id])) {
                        $cabinaPorBono[$con->bono_id] = $con->cabina_id;
                    }
                }
            }
        }
        $bonosPorCabina = [];
        foreach ($bonosActivosIds as $bid) {
            $key = $cabinaPorBono[$bid] ?? '';
            $bonosPorCabina[$key] = ($bonosPorCabina[$key] ?? 0) + 1;
        }

        $desgloseSucursales = [
            'citas_hoy'       => $this->armarDesgloseSucursales($sucursalesActivas, $citasPorCabina),
            'ventas_hoy'      => $puedeVender ? $this->armarDesgloseSucursales($sucursalesActivas, $ventasConteos, $ventasMontos) : [],
            'clientes_nuevos' => $this->armarDesgloseSucursales($sucursalesActivas, $clientesPorCabina),
            'bonos_activos'   => $this->armarDesgloseSucursales($sucursalesActivas, $bonosPorCabina),
        ];

        $stats = [
            'citas_hoy'       => $citasHoyQuery->count(),
            'ventas_hoy'      => $puedeVender
                                    ? (float) Venta::whereDate('fecha', $hoy)->where('estado', 'pagada')->sum('total')
                                    : 0.0,
            'clientes_nuevos' => $clientesNuevosIds->count(),
            'bonos_activos'   => $bonosActivosIds->count(),
            'profesionales'   => User::where('rol', 'profesional')->where('activo', true)->count(),
            'usuarios_total'  => User::where('activo', true)->count(),
            'productos_bajo'  => $esAdmin
                                    ? Producto::whereColumn('stock_actual', '<=', 'stock_minimo')->where('activo', true)->count()
                                    : 0,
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
        foreach ($estadosLabel as $key => $label) {
            $donutData[] = [
                'label' => $label,
                'value' => (int) ($citasPorEstado[$key] ?? 0),
                'color' => $estadosColor[$key],
            ];
        }

        /* ============== GRÁFICO 3: Top servicios (últimos 30 días) ============== */
        $topServicios = CitaServicio::selectRaw('cita_servicios.descripcion, COUNT(*) as total, SUM(cita_servicios.precio) as ingresos')
            ->join('citas', 'citas.id', '=', 'cita_servicios.cita_id')
            ->when($esProfesional, fn ($q) => $q->where('citas.profesional_id', $user->id))
            ->whereDate('citas.fecha', '>=', Carbon::today()->subDays(30))
            ->where('citas.estado', '!=', 'cancelada')
            ->groupBy('cita_servicios.descripcion')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        /* ============== GRÁFICO 4: Métodos de pago (desglosando venta_pagos) ============== */
        $ventasPorMetodo = collect();
        if ($puedeVender) {
            $ventasPorMetodo = DB::table('venta_pagos')
                ->join('ventas', 'ventas.id', '=', 'venta_pagos.venta_id')
                ->selectRaw('venta_pagos.metodo as metodo_pago, SUM(venta_pagos.monto) as total, COUNT(DISTINCT venta_pagos.venta_id) as cantidad')
                ->where('ventas.estado', 'pagada')
                ->when(
                    $esAdmin,
                    fn ($q) => $q->whereMonth('ventas.fecha', now()->month)->whereYear('ventas.fecha', now()->year),
                    fn ($q) => $q->whereDate('ventas.fecha', $hoy)
                )
                ->groupBy('venta_pagos.metodo')
                ->orderByDesc('total')
                ->get();
        }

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
            $accesosRapidos[] = ['titulo' => 'Vender bono', 'icono' => 'gift', 'ruta' => route('bonos.create'), 'color' => 'warning'];
        } else {
            $accesosRapidos[] = ['titulo' => 'Clientes', 'icono' => 'people', 'ruta' => route('clientes.index'), 'color' => 'info'];
            $accesosRapidos[] = ['titulo' => 'Bonos', 'icono' => 'gift', 'ruta' => route('bonos.index'), 'color' => 'warning'];
            $accesosRapidos[] = ['titulo' => 'Tratamientos', 'icono' => 'heart-pulse', 'ruta' => route('tratamientos.index'), 'color' => 'success'];
        }

        return view('dashboard.index', compact(
            'stats', 'desgloseSucursales', 'permisos', 'ventasPorDia', 'donutData', 'topServicios', 'ventasPorMetodo',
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
