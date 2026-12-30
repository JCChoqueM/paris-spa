<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use App\Models\VentaItem;
use App\Models\Cita;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReporteController extends Controller
{
    public function ventas(Request $request): View
    {
        $desde = $request->get('desde', Carbon::now()->subDays(30)->format('Y-m-d'));
        $hasta = $request->get('hasta', Carbon::now()->format('Y-m-d'));

        $rango = [$desde . ' 00:00:00', $hasta . ' 23:59:59'];

        $ventasCobro = Venta::whereBetween('fecha', $rango)->where('estado', 'pagada')->where('total', '>', 0);

        $resumen = [
            'total'           => (float) (clone $ventasCobro)->sum('total'),
            'cantidad'        => (clone $ventasCobro)->count(),
            'ticket_promedio' => 0.0,
            'descuentos'      => (float) Venta::whereBetween('fecha', $rango)->where('estado', 'pagada')->sum('descuento'),
        ];
        if ($resumen['cantidad'] > 0) $resumen['ticket_promedio'] = $resumen['total'] / $resumen['cantidad'];

        // Ventas por día
        $porDia = Venta::selectRaw('DATE(fecha) as dia, SUM(total) as total, COUNT(*) as cantidad')
            ->whereBetween('fecha', $rango)->where('estado', 'pagada')
            ->groupBy('dia')->orderBy('dia')->get();

        // Por método (desglosando pagos mixtos desde venta_pagos, ordenado de mayor a menor)
        $porMetodoRaw = DB::table('venta_pagos')
            ->join('ventas', 'ventas.id', '=', 'venta_pagos.venta_id')
            ->selectRaw('venta_pagos.metodo as metodo_pago, SUM(venta_pagos.monto) as total, COUNT(DISTINCT venta_pagos.venta_id) as cantidad')
            ->whereBetween('ventas.fecha', $rango)
            ->where('ventas.estado', 'pagada')
            ->groupBy('venta_pagos.metodo')
            ->get()
            ->keyBy('metodo_pago');

        $cfgEmpresa = \App\Models\ConfiguracionEmpresa::obtener();
        $activosKeys = $cfgEmpresa->metodosPagoActivos();
        $catalogo = \App\Models\ConfiguracionEmpresa::METODOS_PAGO_CATALOGO;
        $totalPorMetodo = 0.0;
        $filasMetodo = [];
        foreach ($activosKeys as $key) {
            $r = $porMetodoRaw->get($key);
            $total = (float) ($r->total ?? 0);
            $totalPorMetodo += $total;
            $filasMetodo[] = [
                'metodo_pago' => $key,
                'label'       => $catalogo[$key]['label'] ?? ucfirst($key),
                'color'       => $catalogo[$key]['color'] ?? '#888888',
                'total'       => $total,
                'cantidad'    => (int) ($r->cantidad ?? 0),
            ];
        }
        foreach ($catalogo as $key => $meta) {
            if (in_array($key, $activosKeys, true)) {
                continue;
            }
            $r = $porMetodoRaw->get($key);
            $total = (float) ($r->total ?? 0);
            if ($total <= 0) {
                continue;
            }
            $totalPorMetodo += $total;
            $filasMetodo[] = [
                'metodo_pago' => $key,
                'label'       => $meta['label'] . ' (inactivo)',
                'color'       => '#9b8f99',
                'total'       => $total,
                'cantidad'    => (int) ($r->cantidad ?? 0),
            ];
        }
        usort($filasMetodo, fn (array $a, array $b) => ($b['total'] <=> $a['total']) ?: strcmp($a['label'], $b['label']));
        $porMetodo = collect($filasMetodo)->map(function (array $f) use ($totalPorMetodo) {
            $f['porcentaje'] = $totalPorMetodo > 0 ? round(($f['total'] / $totalPorMetodo) * 100, 1) : 0.0;
            return (object) $f;
        });

        // Top servicios (solo cobrados)
        $topServicios = VentaItem::selectRaw("venta_items.descripcion, venta_items.tipo, SUM(venta_items.cantidad) as cantidad, SUM(venta_items.subtotal) as total")
            ->join('ventas', 'ventas.id', '=', 'venta_items.venta_id')
            ->whereBetween('ventas.fecha', $rango)->where('ventas.estado', 'pagada')
            ->where('venta_items.tipo', 'servicio')
            ->where('venta_items.subtotal', '>', 0)
            ->groupBy('venta_items.descripcion', 'venta_items.tipo')
            ->orderByDesc('total')->limit(10)->get();

        // Top productos
        $topProductos = VentaItem::selectRaw("venta_items.descripcion, SUM(venta_items.cantidad) as cantidad, SUM(venta_items.subtotal) as total")
            ->join('ventas', 'ventas.id', '=', 'venta_items.venta_id')
            ->whereBetween('ventas.fecha', $rango)->where('ventas.estado', 'pagada')
            ->where('venta_items.tipo', 'producto')
            ->groupBy('venta_items.descripcion')
            ->orderByDesc('total')->limit(10)->get();

        // Top profesionales
        $topProfesionales = Cita::selectRaw('profesional_id, COUNT(*) as citas, SUM(total) as total')
            ->with('profesional:id,name')
            ->whereBetween('fecha', [$desde, $hasta])->where('estado', 'realizada')
            ->whereNotNull('profesional_id')
            ->groupBy('profesional_id')->orderByDesc('total')->limit(10)->get();

        return view('reportes.ventas', compact(
            'desde', 'hasta', 'resumen', 'porDia', 'porMetodo', 'totalPorMetodo',
            'topServicios', 'topProductos', 'topProfesionales'
        ));
    }

    public function indicadores(): View
    {
        $hoy = Carbon::today();
        $mes = now()->month;
        $ano = now()->year;

        $kpis = [
            'clientes_total'    => Cliente::count(),
            'clientes_activos'  => Cliente::where('activo', true)->count(),
            'clientes_mes'      => Cliente::whereMonth('created_at', $mes)->whereYear('created_at', $ano)->count(),
            'citas_mes'         => Cita::whereMonth('fecha', $mes)->whereYear('fecha', $ano)->count(),
            'citas_realizadas'  => Cita::whereMonth('fecha', $mes)->whereYear('fecha', $ano)->where('estado', 'realizada')->count(),
            'citas_canceladas'  => Cita::whereMonth('fecha', $mes)->whereYear('fecha', $ano)->where('estado', 'cancelada')->count(),
            'citas_no_show'     => Cita::whereMonth('fecha', $mes)->whereYear('fecha', $ano)->where('estado', 'no_show')->count(),
            'ventas_mes'        => (float) Venta::whereMonth('fecha', $mes)->whereYear('fecha', $ano)->where('estado', 'pagada')->sum('total'),
            'productos_total'   => Producto::where('activo', true)->count(),
            'productos_bajo'    => Producto::whereColumn('stock_actual', '<=', 'stock_minimo')->where('activo', true)->count(),
        ];

        // Ranking productos con stock bajo
        $stockBajo = Producto::with('categoria')
            ->whereColumn('stock_actual', '<=', 'stock_minimo')
            ->where('activo', true)
            ->orderBy('stock_actual')
            ->limit(20)->get();

        // Ventas por mes (últimos 6 meses)
        $ventasMes = collect();
        for ($i = 5; $i >= 0; $i--) {
            $fecha = Carbon::now()->subMonths($i);
            $total = Venta::whereYear('fecha', $fecha->year)->whereMonth('fecha', $fecha->month)
                ->where('estado', 'pagada')->sum('total');
            $ventasMes->push([
                'mes'   => $fecha->locale('es')->isoFormat('MMM YY'),
                'total' => (float) $total,
            ]);
        }

        // Rango de año de nacimiento de clientes (agrupado en tramos de 5 años)
        $clientesFnac = Cliente::whereNotNull('fecha_nacimiento')->get(['fecha_nacimiento']);
        $totalClientes = $kpis['clientes_total'];
        $conFecha = $clientesFnac->count();
        $sinFecha = max(0, $totalClientes - $conFecha);
        $aniosNac = $clientesFnac->map(fn ($c) => (int) $c->fecha_nacimiento->year)->sort()->values();
        $paletaRangos = ['#7a3d5e', '#a35880', '#c07fa2', '#8b6f8e', '#d4a857', '#6c8ebd', '#5a9e7a'];

        $grupos = $aniosNac->groupBy(function ($anio) {
            return intdiv($anio, 5) * 5;
        })->sortKeys();

        $rangosNacimiento = collect();
        $colorIdx = 0;
        foreach ($grupos as $inicio => $lista) {
            $cant = $lista->count();
            $fin = $inicio + 4;
            $rangosNacimiento->push([
                'label'      => "{$inicio} – {$fin}",
                'inicio'     => (int) $inicio,
                'fin'        => (int) $fin,
                'cantidad'   => $cant,
                'porcentaje' => $conFecha > 0 ? round(($cant / $conFecha) * 100, 1) : 0.0,
                'color'      => $paletaRangos[$colorIdx % count($paletaRangos)],
            ]);
            $colorIdx++;
        }

        $rangoMayor = $rangosNacimiento->sortByDesc('cantidad')->first();
        $resumenNacimiento = [
            'min_anio'     => $aniosNac->first(),
            'max_anio'     => $aniosNac->last(),
            'con_fecha'    => $conFecha,
            'sin_fecha'    => $sinFecha,
            'edad_prom'    => $conFecha > 0 ? round($clientesFnac->avg(fn ($c) => $c->fecha_nacimiento->age), 1) : null,
            'rango_mayor'  => $rangoMayor,
        ];

        return view('reportes.indicadores', compact('kpis', 'stockBajo', 'ventasMes', 'rangosNacimiento', 'resumenNacimiento'));
    }
}
