<?php

namespace App\Http\Controllers;

use App\Models\Cabina;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\ConfiguracionEmpresa;
use App\Models\PlanSesion;
use App\Models\PlanSesionPago;
use App\Models\PlanSesionRegistro;
use App\Models\Tratamiento;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaItem;
use App\Models\VentaPago;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PlanSesionController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->get('q'));
        $estado = (string) $request->get('estado', '');
        $cabinaId = (string) $request->get('cabina_id', '');

        $query = PlanSesion::with(['cliente', 'tratamiento', 'cabina', 'registros', 'pagos.venta:id,estado'])
            ->orderByRaw("FIELD(estado, 'activo', 'completado', 'cancelado')")
            ->orderByDesc('id');

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('titulo', 'like', "%{$q}%")
                  ->orWhereHas('cliente', fn ($c) => $c->buscar($q));
            });
        }
        if (in_array($estado, ['activo', 'completado', 'cancelado'], true)) {
            $query->where('estado', $estado);
        }
        if ($cabinaId !== '') {
            $query->where('cabina_id', (int) $cabinaId);
        }

        $planes = $query->paginate(15)->withQueryString();

        // KPIs globales
        $todos = PlanSesion::with(['registros', 'pagos.venta:id,estado'])->get();
        $activos = $todos->where('estado', 'activo');
        $kpis = [
            'activos'             => $activos->count(),
            'completados'         => $todos->where('estado', 'completado')->count(),
            'saldo_total'         => round($activos->sum(fn ($p) => $p->saldo_pendiente), 2),
            'sesiones_pendientes' => (int) $activos->sum(fn ($p) => $p->sesiones_restantes),
        ];

        $sucursales = Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']);

        return view('planes.index', compact('planes', 'kpis', 'sucursales', 'q', 'estado', 'cabinaId'));
    }

    public function create(Request $request): View
    {
        $config = ConfiguracionEmpresa::first();
        $metodosCatalogo = $config ? $config->metodosPagoCatalogoActivos() : [
            'efectivo' => ConfiguracionEmpresa::METODOS_PAGO_CATALOGO['efectivo'],
            'qr'       => ConfiguracionEmpresa::METODOS_PAGO_CATALOGO['qr'],
        ];
        $permiteMixto = count($metodosCatalogo) >= 2;

        $clientes = Cliente::where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'apellido', 'telefono', 'email', 'alergias'])
            ->map(fn ($c) => [
                'id'       => $c->id,
                'nombre'   => $c->nombre_completo,
                'telefono' => $c->telefono,
                'email'    => $c->email,
                'alergias' => $c->alergias,
            ])->values();

        $tratamientos = Tratamiento::activos()->with('categoria')->orderBy('nombre')->get();
        $sucursales = Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']);

        $clientePre = $request->integer('cliente_id') ?: null;
        $tratamientoPre = $request->integer('tratamiento_id') ?: null;

        return view('planes.create', compact(
            'clientes', 'tratamientos', 'sucursales', 'metodosCatalogo', 'permiteMixto',
            'clientePre', 'tratamientoPre'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $config = ConfiguracionEmpresa::first();
        $metodosActivos = $config ? $config->metodosPagoActivos() : ['efectivo', 'qr'];
        $metodosPermitidos = count($metodosActivos) >= 2 ? array_merge($metodosActivos, ['mixto']) : $metodosActivos;

        $datos = $request->validate([
            'cliente_id'          => 'required|exists:clientes,id',
            'tratamiento_id'      => 'nullable|exists:tratamientos,id',
            'cabina_id'           => 'nullable|exists:cabinas,id',
            'titulo'              => 'nullable|string|max:150',
            'sesiones_total'      => 'required|integer|min:1|max:200',
            'sesiones_previas'    => 'nullable|integer|min:0|max:200',
            'precio_unitario_ref' => 'required|numeric|min:0',
            'descuento_tipo'      => 'required|in:monto,porcentaje',
            'descuento_valor'     => 'nullable|numeric|min:0',
            'credito_previo'      => 'nullable|numeric|min:0',
            'notas'               => 'nullable|string|max:2000',
            'abono_inicial'       => 'nullable|numeric|min:0',
            'metodo_pago'         => ['nullable', Rule::in($metodosPermitidos)],
            'pagos'               => 'nullable|array',
            'pagos.*.metodo'      => ['required_with:pagos', Rule::in($metodosActivos)],
            'pagos.*.monto'       => 'required_with:pagos|numeric|min:0',
            'pagos.*.referencia'  => 'nullable|string|max:100',
            'nota_abono'          => 'nullable|string|max:255',
        ]);

        $sesionesTotal = (int) $datos['sesiones_total'];
        $sesionesPrevias = min($sesionesTotal, (int) ($datos['sesiones_previas'] ?? 0));
        $precioRef = round((float) $datos['precio_unitario_ref'], 2);
        $subtotalRef = round($sesionesTotal * $precioRef, 2);

        $descTipo = $datos['descuento_tipo'];
        $descValor = max(0.0, (float) ($datos['descuento_valor'] ?? 0));
        if ($descTipo === 'porcentaje') {
            $descValor = min(100.0, $descValor);
            $descMonto = round($subtotalRef * ($descValor / 100), 2);
        } else {
            $descMonto = round(min($subtotalRef, $descValor), 2);
        }

        $totalAcordado = round(max(0.0, $subtotalRef - $descMonto), 2);
        $creditoPrevio = round((float) ($datos['credito_previo'] ?? 0), 2);
        if ($creditoPrevio > $totalAcordado + 0.009) {
            throw ValidationException::withMessages([
                'credito_previo' => 'El monto ya pagado en pruebas no puede superar el total acordado (' . number_format($totalAcordado, 2) . ').',
            ]);
        }
        $saldoInicial = round(max(0.0, $totalAcordado - $creditoPrevio), 2);
        $abonoInicial = round((float) ($datos['abono_inicial'] ?? 0), 2);

        if ($abonoInicial > $saldoInicial + 0.009) {
            throw ValidationException::withMessages([
                'abono_inicial' => 'El abono inicial no puede superar el saldo pendiente (' . number_format($saldoInicial, 2) . ').',
            ]);
        }

        $haySucursales = Cabina::where('activo', true)->exists();
        $cabinaId = ! empty($datos['cabina_id']) ? (int) $datos['cabina_id'] : null;

        if ($abonoInicial > 0) {
            if (empty($datos['metodo_pago'])) {
                throw ValidationException::withMessages([
                    'metodo_pago' => 'Selecciona el método de pago para registrar el abono inicial.',
                ]);
            }
            if ($haySucursales && ! $cabinaId) {
                throw ValidationException::withMessages([
                    'cabina_id' => 'Selecciona una sucursal para registrar el ingreso del abono en caja.',
                ]);
            }
            if ($datos['metodo_pago'] === 'mixto') {
                $this->validarPagosMixtos($datos['pagos'] ?? [], $abonoInicial);
            }
        }

        $tratamiento = ! empty($datos['tratamiento_id']) ? Tratamiento::find($datos['tratamiento_id']) : null;
        $titulo = trim((string) ($datos['titulo'] ?? ''));
        if ($titulo === '') {
            $base = $tratamiento ? $tratamiento->nombre : 'Plan de sesiones';
            $titulo = "{$base} · {$sesionesTotal} sesiones";
        }

        $plan = DB::transaction(function () use (
            $datos, $tratamiento, $cabinaId, $titulo, $sesionesTotal, $sesionesPrevias,
            $precioRef, $subtotalRef, $descTipo, $descValor, $descMonto, $creditoPrevio,
            $totalAcordado, $abonoInicial
        ) {
            $plan = PlanSesion::create([
                'cliente_id'          => (int) $datos['cliente_id'],
                'tratamiento_id'      => $tratamiento?->id,
                'cabina_id'           => $cabinaId,
                'titulo'              => $titulo,
                'sesiones_total'      => $sesionesTotal,
                'sesiones_previas'    => $sesionesPrevias,
                'precio_unitario_ref' => $precioRef,
                'subtotal_ref'        => $subtotalRef,
                'descuento_tipo'      => $descTipo,
                'descuento_valor'     => $descValor,
                'descuento_monto'     => $descMonto,
                'credito_previo'      => $creditoPrevio,
                'total_acordado'      => $totalAcordado,
                'estado'              => 'activo',
                'notas'               => $datos['notas'] ?? null,
                'creado_por'          => auth()->id(),
            ]);

            if ($abonoInicial > 0) {
                $this->crearVentaAbono(
                    $plan,
                    $abonoInicial,
                    $datos['metodo_pago'],
                    $datos['pagos'] ?? [],
                    $cabinaId,
                    $datos['nota_abono'] ?? 'Abono inicial al crear el plan'
                );
            }

            $plan->sincronizarEstado();
            return $plan;
        });

        return redirect()->route('planes.show', $plan)
            ->with('success', $abonoInicial > 0 ? 'Plan de sesiones creado y abono inicial registrado en Ventas.' : 'Plan de sesiones creado correctamente.');
    }

    public function show(PlanSesion $plan): View
    {
        $plan->load([
            'cliente',
            'tratamiento.categoria',
            'cabina',
            'creadoPor',
            'registros.cita',
            'registros.profesional',
            'registros.cabina',
            'registros.user',
            'pagos.venta.pagos',
            'pagos.user',
        ]);

        $config = ConfiguracionEmpresa::first();
        $metodosCatalogo = $config ? $config->metodosPagoCatalogoActivos() : [
            'efectivo' => ConfiguracionEmpresa::METODOS_PAGO_CATALOGO['efectivo'],
            'qr'       => ConfiguracionEmpresa::METODOS_PAGO_CATALOGO['qr'],
        ];
        $permiteMixto = count($metodosCatalogo) >= 2;

        $sucursales = Cabina::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'color']);
        $profesionales = User::whereIn('rol', ['profesional', 'admin', 'recepcionista'])
            ->where('activo', true)
            ->orderBy('name')
            ->get(['id', 'name', 'rol']);

        $citasYaUsadas = $plan->registros->pluck('cita_id')->filter()->values();
        $citasCliente = Cita::where('cliente_id', $plan->cliente_id)
            ->whereNotIn('estado', ['cancelada', 'no_show'])
            ->when($citasYaUsadas->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $citasYaUsadas))
            ->orderByDesc('fecha')
            ->orderByDesc('hora_inicio')
            ->limit(25)
            ->get(['id', 'fecha', 'hora_inicio', 'estado']);

        return view('planes.show', compact(
            'plan', 'metodosCatalogo', 'permiteMixto', 'sucursales', 'profesionales', 'citasCliente'
        ));
    }

    public function registrarSesion(Request $request, PlanSesion $plan): RedirectResponse
    {
        if ($plan->estado === 'cancelado') {
            return back()->with('error', 'No se pueden registrar sesiones en un plan cancelado.');
        }

        $plan->loadMissing('registros');
        if ($plan->sesiones_realizadas >= $plan->sesiones_total) {
            return back()->with('error', 'Este plan ya completó todas las sesiones contratadas.');
        }

        $datos = $request->validate([
            'fecha'          => 'required|date',
            'cabina_id'      => 'nullable|exists:cabinas,id',
            'profesional_id' => 'nullable|exists:users,id',
            'cita_id'        => 'nullable|exists:citas,id',
            'nota'           => 'nullable|string|max:255',
        ]);

        if (! empty($datos['cita_id'])) {
            $cita = Cita::findOrFail($datos['cita_id']);
            if ((int) $cita->cliente_id !== (int) $plan->cliente_id) {
                return back()->with('error', 'La cita seleccionada no pertenece al cliente de este plan.');
            }
            $yaRegistrada = PlanSesionRegistro::where('plan_sesion_id', $plan->id)
                ->where('cita_id', $cita->id)
                ->exists();
            if ($yaRegistrada) {
                return back()->with('error', 'Esta cita ya está descontada en este plan.');
            }
        }

        DB::transaction(function () use ($plan, $datos) {
            $profId = ! empty($datos['profesional_id'])
                ? (int) $datos['profesional_id']
                : (auth()->user()?->rol === 'profesional' ? auth()->id() : null);

            PlanSesionRegistro::create([
                'plan_sesion_id' => $plan->id,
                'cita_id'        => ! empty($datos['cita_id']) ? (int) $datos['cita_id'] : null,
                'profesional_id' => $profId,
                'cabina_id'      => ! empty($datos['cabina_id']) ? (int) $datos['cabina_id'] : $plan->cabina_id,
                'fecha'          => $datos['fecha'],
                'nota'           => $datos['nota'] ?? null,
                'user_id'        => auth()->id(),
            ]);

            $plan->unsetRelation('registros');
            $plan->sincronizarEstado();
        });

        return back()->with('success', 'Sesión registrada en el plan.');
    }

    public function quitarSesion(PlanSesion $plan, PlanSesionRegistro $registro): RedirectResponse
    {
        abort_unless((int) $registro->plan_sesion_id === (int) $plan->id, 404);

        DB::transaction(function () use ($plan, $registro) {
            $registro->delete();
            $plan->unsetRelation('registros');
            $plan->sincronizarEstado();
        });

        return back()->with('success', 'Sesión quitada del plan.');
    }

    public function registrarAbono(Request $request, PlanSesion $plan): RedirectResponse
    {
        if ($plan->estado === 'cancelado') {
            return back()->with('error', 'No se pueden registrar abonos en un plan cancelado.');
        }

        $plan->loadMissing('pagos.venta:id,estado');
        $saldo = $plan->saldo_pendiente;
        if ($saldo <= 0.009) {
            return back()->with('error', 'Este plan ya no tiene saldo pendiente.');
        }

        $config = ConfiguracionEmpresa::first();
        $metodosActivos = $config ? $config->metodosPagoActivos() : ['efectivo', 'qr'];
        $metodosPermitidos = count($metodosActivos) >= 2 ? array_merge($metodosActivos, ['mixto']) : $metodosActivos;

        $datos = $request->validate([
            'monto'              => 'required|numeric|min:0.10',
            'metodo_pago'        => ['required', Rule::in($metodosPermitidos)],
            'cabina_id'          => 'nullable|exists:cabinas,id',
            'pagos'              => 'nullable|array',
            'pagos.*.metodo'     => ['required_with:pagos', Rule::in($metodosActivos)],
            'pagos.*.monto'      => 'required_with:pagos|numeric|min:0',
            'pagos.*.referencia' => 'nullable|string|max:100',
            'nota'               => 'nullable|string|max:255',
        ]);

        $monto = round((float) $datos['monto'], 2);
        if ($monto > $saldo + 0.009) {
            throw ValidationException::withMessages([
                'monto' => 'El abono no puede superar el saldo pendiente (' . number_format($saldo, 2) . ').',
            ]);
        }

        $haySucursales = Cabina::where('activo', true)->exists();
        $cabinaId = ! empty($datos['cabina_id']) ? (int) $datos['cabina_id'] : $plan->cabina_id;
        if ($haySucursales && ! $cabinaId) {
            throw ValidationException::withMessages([
                'cabina_id' => 'Selecciona la sucursal donde ingresa este pago.',
            ]);
        }

        if ($datos['metodo_pago'] === 'mixto') {
            $this->validarPagosMixtos($datos['pagos'] ?? [], $monto);
        }

        $venta = DB::transaction(function () use ($plan, $monto, $datos, $cabinaId) {
            $venta = $this->crearVentaAbono(
                $plan,
                $monto,
                $datos['metodo_pago'],
                $datos['pagos'] ?? [],
                $cabinaId,
                $datos['nota'] ?? null
            );

            $plan->unsetRelation('pagos');
            $plan->sincronizarEstado();
            return $venta;
        });

        return back()->with('success', 'Abono registrado en Ventas (' . $venta->numero . ').');
    }

    public function cambiarEstado(Request $request, PlanSesion $plan): RedirectResponse
    {
        $datos = $request->validate([
            'estado' => 'required|in:activo,cancelado',
        ]);

        $plan->estado = $datos['estado'];
        $plan->save();
        if ($datos['estado'] === 'activo') {
            $plan->sincronizarEstado();
        }

        return back()->with('success', $datos['estado'] === 'cancelado' ? 'Plan cancelado.' : 'Plan reactivado.');
    }

    protected function validarPagosMixtos(array $pagos, float $totalEsperado): void
    {
        $pagosActivos = array_values(array_filter($pagos, fn ($p) => (float) ($p['monto'] ?? 0) > 0));
        if (count($pagosActivos) < 2) {
            throw ValidationException::withMessages([
                'pagos' => 'El pago mixto requiere al menos 2 formas de pago con monto mayor a 0.',
            ]);
        }
        $suma = round(array_sum(array_map(fn ($p) => (float) ($p['monto'] ?? 0), $pagosActivos)), 2);
        if (abs($suma - $totalEsperado) >= 0.01) {
            throw ValidationException::withMessages([
                'pagos' => 'La suma del desglose mixto (' . number_format($suma, 2) . ') debe coincidir con el monto del abono (' . number_format($totalEsperado, 2) . ').',
            ]);
        }
    }

    protected function crearVentaAbono(
        PlanSesion $plan,
        float $monto,
        string $metodoPago,
        array $pagosMixtos,
        ?int $cabinaId,
        ?string $nota
    ): Venta {
        $venta = Venta::create([
            'numero'      => Venta::generarNumero(),
            'cliente_id'  => $plan->cliente_id,
            'user_id'     => auth()->id(),
            'cita_id'     => null,
            'cabina_id'   => $cabinaId,
            'fecha'       => now(),
            'subtotal'    => $monto,
            'descuento'   => 0,
            'impuesto'    => 0,
            'total'       => $monto,
            'metodo_pago' => $metodoPago,
            'estado'      => 'pagada',
            'notas'       => trim("Abono Plan #{$plan->id}: {$plan->titulo}" . ($nota ? " · {$nota}" : '')),
        ]);

        VentaItem::create([
            'venta_id'        => $venta->id,
            'tipo'            => 'servicio',
            'referencia_id'   => $plan->tratamiento_id,
            'profesional_id'  => null,
            'descripcion'     => mb_substr("Abono plan: {$plan->titulo}", 0, 191),
            'cantidad'        => 1,
            'precio_unitario' => $monto,
            'descuento'       => 0,
            'subtotal'        => $monto,
        ]);

        if ($metodoPago === 'mixto') {
            foreach ($pagosMixtos as $p) {
                $m = round((float) ($p['monto'] ?? 0), 2);
                if ($m <= 0) continue;
                VentaPago::create([
                    'venta_id'   => $venta->id,
                    'metodo'     => $p['metodo'],
                    'monto'      => $m,
                    'referencia' => $p['referencia'] ?? null,
                ]);
            }
        } else {
            VentaPago::create([
                'venta_id' => $venta->id,
                'metodo'   => $metodoPago,
                'monto'    => $monto,
            ]);
        }

        PlanSesionPago::create([
            'plan_sesion_id' => $plan->id,
            'venta_id'       => $venta->id,
            'monto'          => $monto,
            'metodo_pago'    => $metodoPago,
            'fecha'          => $venta->fecha,
            'nota'           => $nota,
            'user_id'        => auth()->id(),
        ]);

        return $venta;
    }
}
