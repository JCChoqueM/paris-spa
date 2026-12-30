<?php

namespace App\Http\Controllers;

use App\Models\Cabina;
use App\Models\Cita;
use App\Models\PlanSesion;
use App\Models\PlanSesionRegistro;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ResumenController extends Controller
{
    public function index(Request $request): View
    {
        $rango = (string) $request->get('rango', '');
        $hoy = Carbon::today();

        if ($rango === '7dias') {
            $desde = $hoy->copy()->subDays(6);
            $hasta = $hoy->copy();
        } elseif ($rango === 'mes') {
            $desde = $hoy->copy()->startOfMonth();
            $hasta = $hoy->copy()->endOfMonth();
        } elseif ($rango === 'hoy') {
            $desde = $hoy->copy();
            $hasta = $hoy->copy();
        } else {
            $desde = $request->filled('desde')
                ? Carbon::parse($request->get('desde'))->startOfDay()
                : $hoy->copy();
            $hasta = $request->filled('hasta')
                ? Carbon::parse($request->get('hasta'))->startOfDay()
                : $hoy->copy();
            if ($desde->gt($hasta)) {
                [$desde, $hasta] = [$hasta, $desde];
            }
            if ($desde->isSameDay($hoy) && $hasta->isSameDay($hoy)) {
                $rango = 'hoy';
            } elseif ($desde->isSameDay($hoy->copy()->subDays(6)) && $hasta->isSameDay($hoy)) {
                $rango = '7dias';
            } elseif ($desde->isSameDay($hoy->copy()->startOfMonth()) && $hasta->isSameDay($hoy->copy()->endOfMonth())) {
                $rango = 'mes';
            }
        }

        $desdeStr = $desde->format('Y-m-d');
        $hastaStr = $hasta->format('Y-m-d');
        $cabinaId = $request->get('cabina_id', '');
        $tipo = (string) $request->get('tipo', 'todos');
        if (! in_array($tipo, ['todos', 'venta', 'plan', 'cita'], true)) {
            $tipo = 'todos';
        }
        $q = trim((string) $request->get('q', ''));
        $esProfesional = auth()->user()?->rol === 'profesional';

        // Mapa de posición ordinal de cada sesión dentro de cada plan (considerando sesiones_previas)
        $planesIds = PlanSesionRegistro::whereBetween('fecha', [$desdeStr, $hastaStr])
            ->pluck('plan_sesion_id')
            ->unique()
            ->values();

        $posicionesPlan = [];
        if ($planesIds->isNotEmpty()) {
            $planesConRegs = PlanSesion::whereIn('id', $planesIds)
                ->with(['registros' => fn ($r) => $r->orderBy('fecha')->orderBy('id')])
                ->get(['id', 'sesiones_previas', 'sesiones_total']);
            foreach ($planesConRegs as $pl) {
                $idx = (int) $pl->sesiones_previas;
                foreach ($pl->registros as $r) {
                    $idx++;
                    $posicionesPlan[$r->id] = $idx;
                }
            }
        }

        $filas = collect();

        // 1. Ventas (ingresos reales / abonos de planes)
        $ventas = Venta::with([
            'cliente',
            'user',
            'cabina',
            'items.profesional',
            'pagos',
            'cita.profesional',
            'cita.planSesionesRegistros.plan',
            'planPago.plan.registros',
        ])
            ->whereBetween('fecha', [$desde->copy()->startOfDay(), $hasta->copy()->endOfDay()])
            ->where('estado', '!=', 'anulada')
            ->when($cabinaId !== '', fn ($w) => $w->where('cabina_id', (int) $cabinaId))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        $citasConVenta = collect();
        foreach ($ventas as $v) {
            if ($v->cita_id) {
                $citasConVenta->push((int) $v->cita_id);
            }

            $planPago = $v->planPago;
            $plan = $planPago?->plan;

            $profs = $v->items->pluck('profesional.name')->filter()->unique()->values();
            if ($profs->isEmpty() && $v->cita?->profesional) {
                $profs = collect([$v->cita->profesional->name]);
            }
            if ($profs->isEmpty() && $v->user) {
                $profs = collect([$v->user->name]);
            }

            $servicios = $v->items->map(function ($it) {
                $qty = (int) $it->cantidad;
                return $it->descripcion . ($qty > 1 ? " ×{$qty}" : '');
            })->implode(', ');

            $numSesion = '—';
            $numSesionSub = null;
            if ($plan) {
                $numSesion = $plan->sesiones_realizadas . '/' . $plan->sesiones_total;
                $numSesionSub = 'Abono de plan';
            } elseif ($v->cita && $v->cita->planSesionesRegistros->isNotEmpty()) {
                $regCita = $v->cita->planSesionesRegistros->first();
                if ($regCita->plan) {
                    $numSesion = $regCita->plan->sesiones_realizadas . '/' . $regCita->plan->sesiones_total;
                    $numSesionSub = 'Vinculada a plan';
                }
            }

            $desglosePagos = [];
            if ($v->metodo_pago === 'mixto') {
                $desglosePagos = $v->pagos->map(fn ($p) => [
                    'metodo' => $p->metodo,
                    'label'  => Venta::metodoLabel($p->metodo),
                    'monto'  => (float) $p->monto,
                ])->values()->all();
            }

            $comentario = trim((string) ($planPago?->nota ?: $v->notas ?: $v->cita?->notas ?: ''));
            $puedeVerRecibo = ! $esProfesional || (int) $v->user_id === (int) auth()->id();

            $filas->push([
                'tipo'             => 'venta',
                'tipo_label'       => $plan ? 'Abono plan' : 'Venta',
                'tipo_badge'       => $plan ? 'info' : 'success',
                'orden_fecha'      => $v->fecha->getTimestamp(),
                'ingreso_fecha'    => $v->fecha->format('d/m/Y'),
                'ingreso_hora'     => $v->fecha->format('H:i'),
                'ingreso_monto'    => (float) $v->total,
                'ingreso_ref'      => $v->numero,
                'ingreso_url'      => $puedeVerRecibo ? route('ventas.show', $v) : ($plan ? route('planes.show', $plan) : null),
                'paciente'         => $v->cliente?->nombre_completo ?? 'Cliente eventual',
                'paciente_url'     => $v->cliente ? route('clientes.show', $v->cliente) : null,
                'atendido_por'     => $profs->isNotEmpty() ? $profs->implode(', ') : '—',
                'servicio'         => $servicios ?: ($plan?->titulo ?? '—'),
                'servicio_url'     => $plan ? route('planes.show', $plan) : null,
                'sucursal'         => $v->cabina?->nombre,
                'sucursal_color'   => $v->cabina?->color,
                'numero_sesion'    => $numSesion,
                'numero_sesion_sub'=> $numSesionSub,
                'costo'            => (float) $v->total,
                'costo_es_ref'     => false,
                'cancelado_label'  => $v->metodo_label,
                'cancelado_badge'  => match ($v->metodo_pago) {
                    'efectivo' => 'success',
                    'qr'       => 'info',
                    'mixto'    => 'warning',
                    default    => 'secondary',
                },
                'cancelado_detalle'=> $desglosePagos,
                'metodo_key'       => $v->metodo_pago,
                'pagos_raw'        => $v->pagos->map(fn ($p) => ['metodo' => $p->metodo, 'monto' => (float) $p->monto])->all(),
                'comentario'       => $comentario,
            ]);
        }

        // 2. Sesiones registradas en Planes de sesiones (no suman dinero extra porque ya entró en el abono)
        $registros = PlanSesionRegistro::with([
            'plan.cliente',
            'plan.pagos.venta:id,estado',
            'plan.registros',
            'profesional',
            'user',
            'cabina',
            'cita',
        ])
            ->whereBetween('fecha', [$desdeStr, $hastaStr])
            ->when($cabinaId !== '', fn ($w) => $w->where('cabina_id', (int) $cabinaId))
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        $citasConPlan = collect();
        foreach ($registros as $reg) {
            if ($reg->cita_id) {
                $citasConPlan->push((int) $reg->cita_id);
            }
            $pl = $reg->plan;
            if (! $pl) {
                continue;
            }
            $numOrd = $posicionesPlan[$reg->id] ?? $pl->sesiones_realizadas;
            $saldo = $pl->saldo_pendiente;

            $filas->push([
                'tipo'              => 'plan',
                'tipo_label'        => 'Sesión plan',
                'tipo_badge'        => 'primary',
                'orden_fecha'       => Carbon::parse($reg->fecha)->setTime(
                    $reg->created_at?->hour ?? 12,
                    $reg->created_at?->minute ?? 0
                )->getTimestamp(),
                'ingreso_fecha'     => $reg->fecha->format('d/m/Y'),
                'ingreso_hora'      => $reg->cita?->hora_inicio ? substr((string) $reg->cita->hora_inicio, 0, 5) : '—',
                'ingreso_monto'     => 0.0,
                'ingreso_ref'       => $reg->cita_id ? "Cita #{$reg->cita_id}" : "Plan #{$pl->id}",
                'ingreso_url'       => $reg->cita_id ? route('citas.show', $reg->cita_id) : route('planes.show', $pl),
                'paciente'          => $pl->cliente?->nombre_completo ?? '—',
                'paciente_url'      => $pl->cliente ? route('clientes.show', $pl->cliente) : null,
                'atendido_por'      => $reg->profesional?->name ?? $reg->user?->name ?? '—',
                'servicio'          => $pl->titulo,
                'servicio_url'      => route('planes.show', $pl),
                'sucursal'          => $reg->cabina?->nombre,
                'sucursal_color'    => $reg->cabina?->color,
                'numero_sesion'     => "{$numOrd}/{$pl->sesiones_total}",
                'numero_sesion_sub' => 'Del paquete',
                'costo'             => (float) $pl->precio_unitario_ref,
                'costo_es_ref'      => true,
                'cancelado_label'   => $saldo <= 0.009 ? 'Plan (pagado)' : 'Plan (saldo ' . number_format($saldo, 2) . ')',
                'cancelado_badge'   => $saldo <= 0.009 ? 'success' : 'warning',
                'cancelado_detalle' => [],
                'metodo_key'        => 'plan',
                'pagos_raw'         => [],
                'comentario'        => trim((string) ($reg->nota ?? '')),
            ]);
        }

        // 3. Citas sin venta ni descuento de plan aún (pendientes/confirmadas/asistido sin cobrar)
        $citasExcluidas = $citasConVenta->merge($citasConPlan)->unique()->values();
        $citas = Cita::with(['cliente', 'profesional', 'cabina', 'servicios'])
            ->whereBetween('fecha', [$desdeStr, $hastaStr])
            ->whereNotIn('estado', ['cancelada', 'no_show'])
            ->when($citasExcluidas->isNotEmpty(), fn ($w) => $w->whereNotIn('id', $citasExcluidas))
            ->when($cabinaId !== '', fn ($w) => $w->where('cabina_id', (int) $cabinaId))
            ->orderByDesc('fecha')
            ->orderByDesc('hora_inicio')
            ->get();

        foreach ($citas as $c) {
            $hora = $c->hora_inicio ? substr((string) $c->hora_inicio, 0, 5) : '00:00';
            $servicios = $c->servicios->pluck('descripcion')->implode(', ');

            $filas->push([
                'tipo'              => 'cita',
                'tipo_label'        => 'Cita',
                'tipo_badge'        => $c->estado_badge ?: 'secondary',
                'orden_fecha'       => Carbon::parse($c->fecha->format('Y-m-d') . ' ' . $hora)->getTimestamp(),
                'ingreso_fecha'     => $c->fecha->format('d/m/Y'),
                'ingreso_hora'      => $c->hora_inicio ? $hora : '—',
                'ingreso_monto'     => 0.0,
                'ingreso_ref'       => "Cita #{$c->id}",
                'ingreso_url'       => route('citas.show', $c),
                'paciente'          => $c->cliente?->nombre_completo ?? '—',
                'paciente_url'      => $c->cliente ? route('clientes.show', $c->cliente) : null,
                'atendido_por'      => $c->profesional?->name ?? 'Sin asignar',
                'servicio'          => $servicios ?: '—',
                'servicio_url'      => route('citas.show', $c),
                'sucursal'          => $c->cabina?->nombre,
                'sucursal_color'    => $c->cabina?->color,
                'numero_sesion'     => '—',
                'numero_sesion_sub' => $c->estado_label,
                'costo'             => (float) $c->total,
                'costo_es_ref'      => true,
                'cancelado_label'   => 'Sin cobrar',
                'cancelado_badge'   => 'danger',
                'cancelado_detalle' => [],
                'metodo_key'        => 'pendiente',
                'pagos_raw'         => [],
                'comentario'        => trim((string) ($c->notas ?? '')),
            ]);
        }

        // Aplicar filtro de tipo
        if ($tipo !== 'todos') {
            $filas = $filas->where('tipo', $tipo);
        }

        // Aplicar búsqueda de texto (sin tildes, minúsculas)
        if ($q !== '') {
            $needle = $this->normalizar($q);
            $filas = $filas->filter(function (array $f) use ($needle) {
                $hay = $this->normalizar(implode(' ', [
                    $f['paciente'],
                    $f['atendido_por'],
                    $f['servicio'],
                    $f['numero_sesion'],
                    $f['cancelado_label'],
                    $f['comentario'],
                    $f['ingreso_ref'],
                    $f['sucursal'] ?? '',
                ]));
                return str_contains($hay, $needle);
            });
        }

        $filas = $filas->sortByDesc('orden_fecha')->values();

        // KPIs calculados sobre el conjunto visible
        $totalIngresos = 0.0;
        $totalEfectivo = 0.0;
        $totalQr = 0.0;
        $totalOtros = 0.0;
        foreach ($filas as $f) {
            if ($f['tipo'] !== 'venta') {
                continue;
            }
            $totalIngresos += $f['ingreso_monto'];
            foreach ($f['pagos_raw'] as $p) {
                if ($p['metodo'] === 'efectivo') {
                    $totalEfectivo += $p['monto'];
                } elseif ($p['metodo'] === 'qr') {
                    $totalQr += $p['monto'];
                } else {
                    $totalOtros += $p['monto'];
                }
            }
        }

        $kpis = [
            'ingresos'  => round($totalIngresos, 2),
            'efectivo'  => round($totalEfectivo, 2),
            'qr'        => round($totalQr, 2),
            'otros'     => round($totalOtros, 2),
            'registros' => $filas->count(),
            'ventas'    => $filas->where('tipo', 'venta')->count(),
            'sesiones'  => $filas->where('tipo', 'plan')->count(),
            'citas'     => $filas->where('tipo', 'cita')->count(),
        ];

        $sucursales = Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']);

        return view('resumen.index', compact(
            'filas', 'kpis', 'sucursales', 'desdeStr', 'hastaStr', 'rango', 'cabinaId', 'tipo', 'q'
        ));
    }

    protected function normalizar(string $texto): string
    {
        $s = mb_strtolower($texto, 'UTF-8');
        return strtr($s, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n',
        ]);
    }
}
