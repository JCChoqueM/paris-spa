<?php

namespace Database\Seeders;

use App\Models\Cabina;
use App\Models\Cita;
use App\Models\Cliente;
use App\Models\PlanSesion;
use App\Models\PlanSesionPago;
use App\Models\PlanSesionRegistro;
use App\Models\Tratamiento;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaItem;
use App\Models\VentaPago;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanesSesionesTestSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('rol', 'admin')->where('activo', true)->first();
        $recep = User::where('rol', 'recepcionista')->where('activo', true)->first() ?? $admin;
        $prof1 = User::where('rol', 'profesional')->where('activo', true)->orderBy('id')->first() ?? $admin;
        $prof2 = User::where('rol', 'profesional')->where('activo', true)->orderBy('id')->skip(1)->first() ?? $prof1;

        $suc1 = Cabina::where('activo', true)->orderByDesc('id')->first(); // sucursal_1-Tacna (id 7)
        $suc2 = Cabina::where('activo', true)->orderBy('id')->first() ?? $suc1; // sucursal_2-6 de octubre (id 5)

        if (! $admin || ! $suc1) {
            $this->command?->warn('Falta usuario admin o sucursales activas.');
            return;
        }

        // Helper de resolución flexible
        $cli = fn (int $id) => Cliente::find($id) ?? Cliente::where('activo', true)->first();
        $trat = fn (string $nombre) => Tratamiento::where('nombre', $nombre)->first();
        $citaHoy = fn (int $id) => Cita::where('id', $id)->whereNotIn('estado', ['cancelada', 'no_show'])->first();

        $hoy = now();

        $escenarios = [
            // 1. Activo, pago parcial, sesiones previas + crédito previo + descuento % + abono MIXTO (0.10 Bs) + sesión ligada a cita
            [
                'cliente'             => $cli(1),
                'tratamiento'         => $trat('Limpieza facial profunda'),
                'cabina'              => $suc1,
                'titulo'              => 'Limpieza facial profunda · 6 sesiones',
                'sesiones_total'      => 6,
                'sesiones_previas'    => 1,
                'precio_unitario_ref' => 220.00,
                'descuento_tipo'      => 'porcentaje',
                'descuento_valor'     => 15,
                'credito_previo'      => 220.00,
                'estado_forzado'      => null,
                'notas'               => 'Prueba inicial pagada en recepción. Continuidad quincenal con 15% de descuento por paquete.',
                'creado_por'          => $prof1->id,
                'abonos' => [
                    [
                        'fecha'       => $hoy->copy()->subDays(2)->setTime(11, 20),
                        'monto'       => 400.10,
                        'metodo'      => 'mixto',
                        'cabina_id'   => $suc1->id,
                        'user_id'     => $recep->id,
                        'nota'        => 'Abono inicial mixto (seña)',
                        'anulada'     => false,
                        'pagos'       => [
                            ['metodo' => 'efectivo', 'monto' => 200.00],
                            ['metodo' => 'qr',       'monto' => 200.10, 'referencia' => 'QR-PL-1001'],
                        ],
                    ],
                ],
                'sesiones' => [
                    [
                        'fecha'          => $hoy->copy()->format('Y-m-d'),
                        'cabina_id'      => $suc1->id,
                        'profesional_id' => $prof1->id,
                        'cita'           => $citaHoy(87),
                        'nota'           => '2da sesión: buena hidratación, zona T controlada.',
                        'user_id'        => $prof1->id,
                    ],
                ],
            ],

            // 2. Activo, pago parcial, abono QR válido + abono efectivo ANULADO (para probar recálculo/tachado en UI)
            [
                'cliente'             => $cli(2),
                'tratamiento'         => $trat('Drenaje linfático corporal'),
                'cabina'              => $suc1,
                'titulo'              => 'Drenaje linfático corporal · 10 sesiones',
                'sesiones_total'      => 10,
                'sesiones_previas'    => 2,
                'precio_unitario_ref' => 300.00,
                'descuento_tipo'      => 'monto',
                'descuento_valor'     => 300.00,
                'credito_previo'      => 0.00,
                'estado_forzado'      => null,
                'notas'               => 'Paquete de 10 drenajes (2 sesiones previas contadas). Pago en 3 cuotas.',
                'creado_por'          => $recep->id,
                'abonos' => [
                    [
                        'fecha'       => $hoy->copy()->subDays(5)->setTime(10, 15),
                        'monto'       => 900.00,
                        'metodo'      => 'qr',
                        'cabina_id'   => $suc1->id,
                        'user_id'     => $recep->id,
                        'nota'        => '1ra cuota (QR confirmado)',
                        'anulada'     => false,
                        'pagos'       => [['metodo' => 'qr', 'monto' => 900.00, 'referencia' => 'QR-PL-2001']],
                    ],
                    [
                        'fecha'       => $hoy->copy()->subDays(3)->setTime(16, 40),
                        'monto'       => 500.00,
                        'metodo'      => 'efectivo',
                        'cabina_id'   => $suc1->id,
                        'user_id'     => $recep->id,
                        'nota'        => 'Cobro duplicado por error (anulado)',
                        'anulada'     => true,
                        'motivo_anul' => 'Prueba: abono registrado por duplicado',
                        'pagos'       => [['metodo' => 'efectivo', 'monto' => 500.00]],
                    ],
                ],
                'sesiones' => [
                    [
                        'fecha'          => $hoy->copy()->format('Y-m-d'),
                        'cabina_id'      => $suc1->id,
                        'profesional_id' => $prof2->id,
                        'cita'           => $citaHoy(95),
                        'nota'           => '3ra sesión: reducción de hinchazón en piernas.',
                        'user_id'        => $prof2->id,
                    ],
                ],
            ],

            // 3. Activo, SIN abonos todavía (Bs 0 pagado), cliente con cita pendiente hoy (#96) para probar "Descontar sesión" desde la cita
            [
                'cliente'             => $cli(34),
                'tratamiento'         => $trat('Hidratación facial premium'),
                'cabina'              => $suc2,
                'titulo'              => 'Hidratación facial premium · 4 sesiones',
                'sesiones_total'      => 4,
                'sesiones_previas'    => 0,
                'precio_unitario_ref' => 290.00,
                'descuento_tipo'      => 'porcentaje',
                'descuento_valor'     => 10,
                'credito_previo'      => 0.00,
                'estado_forzado'      => null,
                'notas'               => 'Cliente reservó el paquete; abonará en la cita de hoy.',
                'creado_por'          => $prof2->id,
                'abonos'              => [],
                'sesiones'            => [],
            ],

            // 4. Activo, 100% PAGADO pero faltan sesiones (2/5 hechas, saldo 0)
            [
                'cliente'             => $cli(3),
                'tratamiento'         => $trat('Antiedad con colágeno'),
                'cabina'              => $suc1,
                'titulo'              => 'Antiedad con colágeno · 5 sesiones',
                'sesiones_total'      => 5,
                'sesiones_previas'    => 0,
                'precio_unitario_ref' => 420.00,
                'descuento_tipo'      => 'monto',
                'descuento_valor'     => 100.00,
                'credito_previo'      => 0.00,
                'estado_forzado'      => null,
                'notas'               => 'Pagado en 2 partes iguales. Faltan 3 sesiones por agendar.',
                'creado_por'          => $admin->id,
                'abonos' => [
                    [
                        'fecha'     => $hoy->copy()->subDays(12)->setTime(14, 0),
                        'monto'     => 1000.00,
                        'metodo'    => 'efectivo',
                        'cabina_id' => $suc1->id,
                        'user_id'   => $admin->id,
                        'nota'      => '1ra mitad del paquete',
                        'anulada'   => false,
                        'pagos'     => [['metodo' => 'efectivo', 'monto' => 1000.00]],
                    ],
                    [
                        'fecha'     => $hoy->copy()->subDays(4)->setTime(15, 30),
                        'monto'     => 1000.00,
                        'metodo'    => 'qr',
                        'cabina_id' => $suc1->id,
                        'user_id'   => $recep->id,
                        'nota'      => 'Saldo final (QR)',
                        'anulada'   => false,
                        'pagos'     => [['metodo' => 'qr', 'monto' => 1000.00, 'referencia' => 'QR-PL-4002']],
                    ],
                ],
                'sesiones' => [
                    [
                        'fecha'          => $hoy->copy()->subDays(12)->format('Y-m-d'),
                        'cabina_id'      => $suc1->id,
                        'profesional_id' => $prof1->id,
                        'cita'           => null,
                        'nota'           => 'Sesión 1: evaluación y primera aplicación de colágeno.',
                        'user_id'        => $prof1->id,
                    ],
                    [
                        'fecha'          => $hoy->copy()->subDays(4)->format('Y-m-d'),
                        'cabina_id'      => $suc1->id,
                        'profesional_id' => $prof1->id,
                        'cita'           => null,
                        'nota'           => 'Sesión 2: mejora visible en luminosidad.',
                        'user_id'        => $prof1->id,
                    ],
                ],
            ],

            // 5. COMPLETADO (pagado y todas las sesiones realizadas)
            [
                'cliente'             => $cli(4),
                'tratamiento'         => $trat('Masaje relajante 60 min'),
                'cabina'              => $suc2,
                'titulo'              => 'Masaje relajante 60 min · 4 sesiones',
                'sesiones_total'      => 4,
                'sesiones_previas'    => 1,
                'precio_unitario_ref' => 240.00,
                'descuento_tipo'      => 'porcentaje',
                'descuento_valor'     => 5,
                'credito_previo'      => 0.00,
                'estado_forzado'      => null,
                'notas'               => 'Paquete completado satisfactoriamente.',
                'creado_por'          => $recep->id,
                'abonos' => [
                    [
                        'fecha'     => $hoy->copy()->subDays(20)->setTime(11, 0),
                        'monto'     => 456.00,
                        'metodo'    => 'efectivo',
                        'cabina_id' => $suc2->id,
                        'user_id'   => $recep->id,
                        'nota'      => '1ra cuota',
                        'anulada'   => false,
                        'pagos'     => [['metodo' => 'efectivo', 'monto' => 456.00]],
                    ],
                    [
                        'fecha'     => $hoy->copy()->subDays(8)->setTime(17, 15),
                        'monto'     => 456.00,
                        'metodo'    => 'qr',
                        'cabina_id' => $suc2->id,
                        'user_id'   => $prof2->id,
                        'nota'      => 'Pago final',
                        'anulada'   => false,
                        'pagos'     => [['metodo' => 'qr', 'monto' => 456.00, 'referencia' => 'QR-PL-5002']],
                    ],
                ],
                'sesiones' => [
                    ['fecha' => $hoy->copy()->subDays(20)->format('Y-m-d'), 'cabina_id' => $suc2->id, 'profesional_id' => $prof2->id, 'cita' => null, 'nota' => 'Sesión 2: espalda baja.', 'user_id' => $prof2->id],
                    ['fecha' => $hoy->copy()->subDays(14)->format('Y-m-d'), 'cabina_id' => $suc2->id, 'profesional_id' => $prof2->id, 'cita' => null, 'nota' => 'Sesión 3: cuello y hombros.', 'user_id' => $prof2->id],
                    ['fecha' => $hoy->copy()->subDays(8)->format('Y-m-d'),  'cabina_id' => $suc2->id, 'profesional_id' => $prof2->id, 'cita' => null, 'nota' => 'Sesión 4: cierre del plan.', 'user_id' => $prof2->id],
                ],
            ],

            // 6. CANCELADO (con abono previo para probar badge y bloqueo de nuevos abonos/sesiones)
            [
                'cliente'             => $cli(5),
                'tratamiento'         => $trat('Exfoliación corporal completa'),
                'cabina'              => $suc2,
                'titulo'              => 'Exfoliación corporal completa · 6 sesiones',
                'sesiones_total'      => 6,
                'sesiones_previas'    => 0,
                'precio_unitario_ref' => 260.00,
                'descuento_tipo'      => 'monto',
                'descuento_valor'     => 0.00,
                'credito_previo'      => 0.00,
                'estado_forzado'      => 'cancelado',
                'notas'               => 'Cliente se mudó de ciudad; plan cancelado por administración.',
                'creado_por'          => $admin->id,
                'abonos' => [
                    [
                        'fecha'     => $hoy->copy()->subDays(15)->setTime(12, 0),
                        'monto'     => 260.00,
                        'metodo'    => 'qr',
                        'cabina_id' => $suc2->id,
                        'user_id'   => $admin->id,
                        'nota'      => 'Abono 1ra sesión',
                        'anulada'   => false,
                        'pagos'     => [['metodo' => 'qr', 'monto' => 260.00, 'referencia' => 'QR-PL-6001']],
                    ],
                ],
                'sesiones' => [
                    ['fecha' => $hoy->copy()->subDays(15)->format('Y-m-d'), 'cabina_id' => $suc2->id, 'profesional_id' => $prof1->id, 'cita' => null, 'nota' => 'Única sesión realizada antes de cancelar.', 'user_id' => $prof1->id],
                ],
            ],

            // 7. Activo personalizado (sin tratamiento base), cliente con cita realizada hoy (#99) para probar "Descontar sesión"
            [
                'cliente'             => $cli(26),
                'tratamiento'         => null,
                'cabina'              => $suc1,
                'titulo'              => 'Paquete reductor personalizado · 8 sesiones',
                'sesiones_total'      => 8,
                'sesiones_previas'    => 2,
                'precio_unitario_ref' => 250.00,
                'descuento_tipo'      => 'monto',
                'descuento_valor'     => 200.00,
                'credito_previo'      => 0.00,
                'estado_forzado'      => null,
                'notas'               => 'Plan combinado a medida (aparatología + masaje manual). 2 sesiones previas reconocidas.',
                'creado_por'          => $prof1->id,
                'abonos' => [
                    [
                        'fecha'     => $hoy->copy()->format('Y-m-d') . ' 09:30:00',
                        'monto'     => 600.00,
                        'metodo'    => 'efectivo',
                        'cabina_id' => $suc1->id,
                        'user_id'   => $prof1->id,
                        'nota'      => 'Abono inicial de hoy (registrado por profesional)',
                        'anulada'   => false,
                        'pagos'     => [['metodo' => 'efectivo', 'monto' => 600.00]],
                    ],
                ],
                'sesiones' => [],
            ],
        ];

        $creados = 0;
        $omitidos = 0;

        DB::transaction(function () use ($escenarios, $admin, &$creados, &$omitidos) {
            foreach ($escenarios as $e) {
                $cliente = $e['cliente'];
                if (! $cliente) {
                    continue;
                }

                $existe = PlanSesion::where('cliente_id', $cliente->id)
                    ->where('titulo', $e['titulo'])
                    ->exists();
                if ($existe) {
                    $omitidos++;
                    continue;
                }

                $subtotalRef = round($e['sesiones_total'] * $e['precio_unitario_ref'], 2);
                $descMonto = $e['descuento_tipo'] === 'porcentaje'
                    ? round($subtotalRef * ($e['descuento_valor'] / 100), 2)
                    : round(min($subtotalRef, $e['descuento_valor']), 2);
                $totalAcordado = round(max(0, $subtotalRef - $descMonto), 2);

                $plan = PlanSesion::create([
                    'cliente_id'          => $cliente->id,
                    'tratamiento_id'      => $e['tratamiento']?->id,
                    'cabina_id'           => $e['cabina']?->id,
                    'titulo'              => $e['titulo'],
                    'sesiones_total'      => $e['sesiones_total'],
                    'sesiones_previas'    => $e['sesiones_previas'],
                    'precio_unitario_ref' => $e['precio_unitario_ref'],
                    'subtotal_ref'        => $subtotalRef,
                    'descuento_tipo'      => $e['descuento_tipo'],
                    'descuento_valor'     => $e['descuento_valor'],
                    'descuento_monto'     => $descMonto,
                    'credito_previo'      => $e['credito_previo'],
                    'total_acordado'      => $totalAcordado,
                    'estado'              => $e['estado_forzado'] ?? 'activo',
                    'notas'               => $e['notas'],
                    'creado_por'          => $e['creado_por'],
                ]);

                foreach ($e['abonos'] as $ab) {
                    $fechaVenta = is_string($ab['fecha']) ? \Carbon\Carbon::parse($ab['fecha']) : $ab['fecha'];
                    $venta = Venta::create([
                        'numero'      => Venta::generarNumero(),
                        'cliente_id'  => $cliente->id,
                        'user_id'     => $ab['user_id'],
                        'cita_id'     => null,
                        'cabina_id'   => $ab['cabina_id'],
                        'fecha'       => $fechaVenta,
                        'subtotal'    => $ab['monto'],
                        'descuento'   => 0,
                        'impuesto'    => 0,
                        'total'       => $ab['monto'],
                        'metodo_pago' => $ab['metodo'],
                        'estado'      => $ab['anulada'] ? 'anulada' : 'pagada',
                        'notas'       => trim("Abono Plan #{$plan->id}: {$plan->titulo}" . ($ab['nota'] ? " · {$ab['nota']}" : '') . (! empty($ab['motivo_anul']) ? " [ANULADA: {$ab['motivo_anul']}]" : '')),
                    ]);

                    VentaItem::create([
                        'venta_id'        => $venta->id,
                        'tipo'            => 'servicio',
                        'referencia_id'   => $plan->tratamiento_id,
                        'profesional_id'  => null,
                        'descripcion'     => mb_substr("Abono plan: {$plan->titulo}", 0, 191),
                        'cantidad'        => 1,
                        'precio_unitario' => $ab['monto'],
                        'descuento'       => 0,
                        'subtotal'        => $ab['monto'],
                    ]);

                    foreach ($ab['pagos'] as $pg) {
                        VentaPago::create([
                            'venta_id'   => $venta->id,
                            'metodo'     => $pg['metodo'],
                            'monto'      => $pg['monto'],
                            'referencia' => $pg['referencia'] ?? null,
                        ]);
                    }

                    PlanSesionPago::create([
                        'plan_sesion_id' => $plan->id,
                        'venta_id'       => $venta->id,
                        'monto'          => $ab['monto'],
                        'metodo_pago'    => $ab['metodo'],
                        'fecha'          => $fechaVenta,
                        'nota'           => $ab['nota'],
                        'user_id'        => $ab['user_id'],
                    ]);
                }

                foreach ($e['sesiones'] as $ses) {
                    PlanSesionRegistro::create([
                        'plan_sesion_id' => $plan->id,
                        'cita_id'        => $ses['cita']?->id,
                        'profesional_id' => $ses['profesional_id'],
                        'cabina_id'      => $ses['cabina_id'],
                        'fecha'          => $ses['fecha'],
                        'nota'           => $ses['nota'],
                        'user_id'        => $ses['user_id'] ?? $admin->id,
                    ]);
                }

                if ($e['estado_forzado'] === null) {
                    $plan->sincronizarEstado();
                }

                $creados++;
            }
        });

        $this->command?->info("PlanesSesionesTestSeeder: creados={$creados}, omitidos={$omitidos}");
    }
}
