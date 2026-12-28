<?php

namespace Database\Seeders;

use App\Models\Cabina;
use App\Models\CategoriaProducto;
use App\Models\CategoriaTratamiento;
use App\Models\Cita;
use App\Models\CitaProducto;
use App\Models\CitaReprogramacion;
use App\Models\CitaServicio;
use App\Models\Cliente;
use App\Models\ClienteHistorial;
use App\Models\ConfiguracionEmpresa;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\ProductoStock;
use App\Models\Proveedor;
use App\Models\Tratamiento;
use App\Models\User;
use App\Models\Venta;
use App\Models\VentaItem;
use App\Models\VentaPago;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder idempotente para cubrir todos los casos de prueba del sistema
 * sin borrar datos reales ni historial (sucursales, usuarios, config).
 */
class TestCasesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $hoy = Carbon::today();
            $config = ConfiguracionEmpresa::first();
            $impIncluido = (bool) ($config?->impuesto_incluido ?? true);
            $impPct = (float) ($config?->impuesto_porcentaje ?? 13);

            // ------------------------------------------------------------------
            // 1. SUCURSALES (preserva sucursal-1 y sucursal-2, agrega 1 inactiva)
            // ------------------------------------------------------------------
            $sucursal1 = Cabina::where('nombre', 'sucursal-1')->first()
                ?? Cabina::where('activo', true)->orderBy('id')->firstOrFail();
            $sucursal2 = Cabina::where('nombre', 'sucursal-2')->first()
                ?? Cabina::where('activo', true)->where('id', '!=', $sucursal1->id)->orderBy('id')->first()
                ?? $sucursal1;

            Cabina::firstOrCreate(
                ['nombre' => 'Sucursal Norte (Cerrada)'],
                [
                    'descripcion' => 'Sucursal inactiva para prueba de filtrado en agenda, TPV e inventario',
                    'color'       => '#8a8190',
                    'activo'      => false,
                ]
            );

            // ------------------------------------------------------------------
            // 2. USUARIOS (agrega 1 usuario inactivo para prueba de login/filtros)
            // ------------------------------------------------------------------
            $admin = User::where('rol', 'admin')->where('activo', true)->orderBy('id')->firstOrFail();
            $recep = User::where('rol', 'recepcionista')->where('activo', true)->orderBy('id')->first() ?? $admin;
            $cajero = User::where('rol', 'cajero')->where('activo', true)->orderBy('id')->first() ?? $admin;
            $profs = User::where('rol', 'profesional')->where('activo', true)->orderBy('id')->get();
            $prof1 = $profs->get(0) ?? $admin;
            $prof2 = $profs->get(1) ?? $prof1;
            $prof3 = $profs->get(2) ?? $prof1;

            User::firstOrCreate(
                ['email' => 'inactivo@estetica.local'],
                [
                    'name'     => 'Luciana Morales (Inactiva)',
                    'password' => Hash::make('password'),
                    'rol'      => 'profesional',
                    'telefono' => '+591 7000-9988',
                    'activo'   => false,
                ]
            );

            // ------------------------------------------------------------------
            // 3. PROVEEDORES Y TRATAMIENTOS (agrega inactivos y sin cabina)
            // ------------------------------------------------------------------
            $proveedorDefault = Proveedor::where('activo', true)->orderBy('id')->first();
            $proveedorInactivo = Proveedor::firstOrCreate(
                ['email' => 'archivo@distribuidora-antigua.local'],
                [
                    'nombre'    => 'Distribuidora Antigua S.R.L.',
                    'contacto'  => 'Jorge Paredes',
                    'telefono'  => '+591 3 300-0011',
                    'direccion' => 'Parque Industrial Mz. 4',
                    'notas'     => 'Proveedor inactivo (caso de prueba)',
                    'activo'    => false,
                ]
            );

            $catTratDefault = CategoriaTratamiento::orderBy('id')->first();
            $tratSinCabina = Tratamiento::firstOrCreate(
                ['nombre' => 'Asesoría de imagen express'],
                [
                    'categoria_id'        => $catTratDefault?->id,
                    'descripcion'         => 'Orientación rápida en recepción (no requiere cabina)',
                    'duracion_min'        => 30,
                    'precio'              => 90.00,
                    'comision_porcentaje' => 10.00,
                    'requiere_cabina'     => false,
                    'activo'              => true,
                ]
            );

            Tratamiento::firstOrCreate(
                ['nombre' => 'Depilación láser antigua (Inactivo)'],
                [
                    'categoria_id'        => $catTratDefault?->id,
                    'descripcion'         => 'Servicio descontinuado para prueba de filtros de activos',
                    'duracion_min'        => 45,
                    'precio'              => 350.00,
                    'comision_porcentaje' => 15.00,
                    'requiere_cabina'     => true,
                    'activo'              => false,
                ]
            );

            $tratamientosActivos = Tratamiento::where('activo', true)->orderBy('id')->get();
            $trat1 = $tratamientosActivos->get(0) ?? $tratSinCabina;
            $trat2 = $tratamientosActivos->get(1) ?? $trat1;
            $trat3 = $tratamientosActivos->get(2) ?? $trat1;

            // ------------------------------------------------------------------
            // 4. PRODUCTOS (uso interno, ambos, margen bajo, precio 0, inactivo)
            // ------------------------------------------------------------------
            $catProdDefault = CategoriaProducto::orderBy('id')->first();

            // Convertir 2 productos existentes en "ambos" (venta + uso interno)
            $prdMascarilla = Producto::where('codigo', 'PRD-006')->first();
            if ($prdMascarilla && ! $prdMascarilla->para_uso_interno) {
                $prdMascarilla->update(['para_venta' => true, 'para_uso_interno' => true]);
            }
            $prdLavanda = Producto::where('codigo', 'PRD-008')->first();
            if ($prdLavanda && ! $prdLavanda->para_uso_interno) {
                $prdLavanda->update(['para_venta' => true, 'para_uso_interno' => true]);
            }

            $prdGel = $this->asegurarProducto('TC-PRD-01', [
                'categoria_id'     => $catProdDefault?->id,
                'proveedor_id'     => $proveedorDefault?->id,
                'nombre'           => 'Gel conductor ultrasonido 1L',
                'descripcion'      => 'Insumo exclusivo de cabina para aparatología y ultrasonido.',
                'precio_compra'    => 45.00,
                'precio_venta'     => 0.00,
                'stock_actual'     => 0,
                'stock_minimo'     => 4,
                'unidad'           => 'frasco',
                'para_venta'       => false,
                'para_uso_interno' => true,
                'activo'           => true,
            ], $sucursal1, $sucursal2);

            $prdGuantes = $this->asegurarProducto('TC-PRD-02', [
                'categoria_id'     => $catProdDefault?->id,
                'proveedor_id'     => $proveedorDefault?->id,
                'nombre'           => 'Guantes de nitrilo caja x100',
                'descripcion'      => 'Insumo desechable para tratamientos faciales y corporales.',
                'precio_compra'    => 55.00,
                'precio_venta'     => 0.00,
                'stock_actual'     => 0,
                'stock_minimo'     => 3,
                'unidad'           => 'caja',
                'para_venta'       => false,
                'para_uso_interno' => true,
                'activo'           => true,
            ], $sucursal1, $sucursal2);

            $prdCera = $this->asegurarProducto('TC-PRD-03', [
                'categoria_id'     => $catProdDefault?->id,
                'proveedor_id'     => $proveedorDefault?->id,
                'nombre'           => 'Cera depilatoria miel 1kg',
                'descripcion'      => 'Uso exclusivo de cabina para depilación tibio/caliente.',
                'precio_compra'    => 68.00,
                'precio_venta'     => 0.00,
                'stock_actual'     => 0,
                'stock_minimo'     => 2,
                'unidad'           => 'tarro',
                'para_venta'       => false,
                'para_uso_interno' => true,
                'activo'           => true,
            ], $sucursal1, $sucursal2);

            $prdBalsamo = $this->asegurarProducto('TC-PRD-04', [
                'categoria_id'     => $catProdDefault?->id,
                'proveedor_id'     => $proveedorDefault?->id,
                'nombre'           => 'Bálsamo labial neutro',
                'descripcion'      => 'Venta y uso interno; margen bajo intencional para prueba visual.',
                'precio_compra'    => 35.00,
                'precio_venta'     => 40.00,
                'stock_actual'     => 0,
                'stock_minimo'     => 5,
                'unidad'           => 'unidad',
                'para_venta'       => true,
                'para_uso_interno' => true,
                'activo'           => true,
            ], $sucursal1, $sucursal2);

            $prdInactivo = $this->asegurarProducto('TC-PRD-05', [
                'categoria_id'     => $catProdDefault?->id,
                'proveedor_id'     => $proveedorInactivo->id,
                'nombre'           => 'Exfoliante descontinuado 200ml',
                'descripcion'      => 'Producto inactivo para prueba de visibilidad en TPV e inventario.',
                'precio_compra'    => 60.00,
                'precio_venta'     => 115.00,
                'stock_actual'     => 0,
                'stock_minimo'     => 3,
                'unidad'           => 'frasco',
                'para_venta'       => true,
                'para_uso_interno' => false,
                'activo'           => false,
            ], $sucursal1, $sucursal2);

            // Backfill cabina_id en movimientos legacy que tenían NULL
            MovimientoStock::whereNull('cabina_id')->update(['cabina_id' => $sucursal1->id]);

            // Entradas iniciales de nuevos insumos/productos (solo una vez)
            $this->aplicarMovimientoIdempotente($prdGel, $sucursal1, null, 'entrada', 9, 'TC-ENT-GEL-S1', 'Compra inicial insumo cabina', $admin->id, $hoy->copy()->subDays(15));
            $this->aplicarMovimientoIdempotente($prdGel, $sucursal2, null, 'entrada', 4, 'TC-ENT-GEL-S2', 'Compra inicial insumo cabina', $admin->id, $hoy->copy()->subDays(15));

            $this->aplicarMovimientoIdempotente($prdGuantes, $sucursal1, null, 'entrada', 7, 'TC-ENT-GUA-S1', 'Reposición de guantes nitrilo', $admin->id, $hoy->copy()->subDays(14));
            // Dejar TC-PRD-02 con 0 en sucursal-2 para probar stock agotado local

            $this->aplicarMovimientoIdempotente($prdCera, $sucursal1, null, 'entrada', 2, 'TC-ENT-CER-S1', 'Stock inicial cera miel', $admin->id, $hoy->copy()->subDays(13));
            $this->aplicarMovimientoIdempotente($prdCera, $sucursal2, null, 'entrada', 5, 'TC-ENT-CER-S2', 'Stock inicial cera miel', $admin->id, $hoy->copy()->subDays(13));

            $this->aplicarMovimientoIdempotente($prdBalsamo, $sucursal1, null, 'entrada', 12, 'TC-ENT-BAL-S1', 'Lote prueba margen bajo', $admin->id, $hoy->copy()->subDays(12));
            $this->aplicarMovimientoIdempotente($prdBalsamo, $sucursal2, null, 'entrada', 8, 'TC-ENT-BAL-S2', 'Lote prueba margen bajo', $admin->id, $hoy->copy()->subDays(12));

            // Movimiento histórico en producto inactivo (entra 1 y sale 1 para quedar en 0)
            $this->aplicarMovimientoIdempotente($prdInactivo, $sucursal1, null, 'entrada', 1, 'TC-ENT-INA-S1', 'Última unidad antes de descontinuar', $admin->id, $hoy->copy()->subDays(30));
            $this->aplicarMovimientoIdempotente($prdInactivo, $sucursal1, null, 'salida', 1, 'TC-SAL-INA-S1', 'Baja por descontinuación', $admin->id, $hoy->copy()->subDays(20));

            // Distribuir stock existente de PRD-001..PRD-020 desde sucursal-1 hacia sucursal-2 con traspasos reales (una sola vez)
            if ($sucursal1->id !== $sucursal2->id && ! MovimientoStock::where('referencia', 'TC-TRASP-PRD-001')->exists()) {
                $traspasosIniciales = [
                    'PRD-001' => 9,
                    'PRD-002' => 1,
                    'PRD-003' => 7,
                    'PRD-004' => 6,
                    'PRD-006' => 10,
                    'PRD-007' => 5,
                    'PRD-008' => 8,
                    'PRD-011' => 6,
                    'PRD-012' => 10,
                    'PRD-013' => 6,
                    'PRD-014' => 4,
                    'PRD-015' => 8,
                    'PRD-016' => 6,
                    'PRD-017' => 4,
                    'PRD-018' => 3,
                    'PRD-019' => 4,
                    'PRD-020' => 2,
                ];
                foreach ($traspasosIniciales as $codigo => $qty) {
                    $prod = Producto::where('codigo', $codigo)->first();
                    if (! $prod) {
                        continue;
                    }
                    $this->aplicarMovimientoIdempotente(
                        $prod,
                        $sucursal1,
                        $sucursal2,
                        'traspaso',
                        $qty,
                        "TC-TRASP-{$codigo}",
                        "Traspaso {$sucursal1->nombre} → {$sucursal2->nombre} · Abastecimiento",
                        $admin->id,
                        $hoy->copy()->subDays(6)
                    );
                }
            }

            // Traspaso inverso (sucursal-2 → sucursal-1), ajustes físicos y merma manual
            $prd1 = Producto::where('codigo', 'PRD-001')->first();
            $prd3 = Producto::where('codigo', 'PRD-003')->first();
            $prd7 = Producto::where('codigo', 'PRD-007')->first();

            if ($prd1 && $sucursal1->id !== $sucursal2->id) {
                $this->aplicarMovimientoIdempotente(
                    $prd1,
                    $sucursal2,
                    $sucursal1,
                    'traspaso',
                    2,
                    'TC-TRASP-BACK-01',
                    "Traspaso {$sucursal2->nombre} → {$sucursal1->nombre} · Balanceo",
                    $admin->id,
                    $hoy->copy()->subDays(2)
                );
            }
            if ($prd3) {
                $row3 = $prd3->obtenerOCrearStock($sucursal1->id, false);
                $nuevoAjuste3 = max(0, (int) $row3->stock_actual - 1);
                $this->aplicarMovimientoIdempotente(
                    $prd3,
                    $sucursal1,
                    null,
                    'ajuste',
                    $nuevoAjuste3,
                    'TC-AJUSTE-01',
                    'Conteo físico mensual (merma de 1 unidad)',
                    $admin->id,
                    $hoy->copy()->subDays(3)
                );
            }
            if ($prd7) {
                $row7 = $prd7->obtenerOCrearStock($sucursal2->id, false);
                $nuevoAjuste7 = (int) $row7->stock_actual + 2;
                $this->aplicarMovimientoIdempotente(
                    $prd7,
                    $sucursal2,
                    null,
                    'ajuste',
                    $nuevoAjuste7,
                    'TC-AJUSTE-02',
                    'Conteo físico mensual (sobrante verificado)',
                    $admin->id,
                    $hoy->copy()->subDays(2)
                );
                $this->aplicarMovimientoIdempotente(
                    $prd7,
                    $sucursal2,
                    null,
                    'salida',
                    1,
                    'TC-SAL-SUC2-01',
                    'Envase dañado en almacenamiento',
                    $admin->id,
                    $hoy->copy()->subDay()
                );
            }

            // Mínimos personalizados por sucursal (COALESCE producto_stocks.stock_minimo, productos.stock_minimo)
            $overrides = [
                [$prd1, $sucursal2, 8],
                [Producto::where('codigo', 'PRD-004')->first(), $sucursal2, 3],
                [$prdGel, $sucursal1, 5],
                [$prdMascarilla, $sucursal2, 4],
            ];
            foreach ($overrides as [$prod, $suc, $minVal]) {
                if (! $prod || ! $suc) {
                    continue;
                }
                $row = $prod->obtenerOCrearStock($suc->id, false);
                if ($row->stock_minimo === null) {
                    $row->update(['stock_minimo' => $minVal]);
                }
            }

            // ------------------------------------------------------------------
            // 5. CLIENTES (alergias, cumpleaños hoy, nuevo hoy, inactivo, 'O', vacío)
            // ------------------------------------------------------------------
            $alergiasExistentes = [
                'ana.mamani@gmail.com'   => 'Alergia al látex y fragancias cítricas',
                'elena.vargas@gmail.com' => 'Sensibilidad a ácidos AHA y retinol',
                'beatriz.roca@gmail.com' => 'Alergia a frutos secos (evitar aceite de almendras)',
            ];
            foreach ($alergiasExistentes as $email => $alergia) {
                $cli = Cliente::where('email', $email)->first();
                if ($cli && empty($cli->alergias)) {
                    $cli->update(['alergias' => $alergia]);
                }
            }

            $cliCumpleHoy = $this->asegurarCliente('tc.cumple@estetica.local', [
                'nombre'           => 'Valeria',
                'apellido'         => 'Quispe Dorado',
                'telefono'         => '+591 7101-2026',
                'fecha_nacimiento' => Carbon::create(1994, $hoy->month, $hoy->day)->toDateString(),
                'genero'           => 'F',
                'direccion'        => 'Av. Brasil #220',
                'ciudad'           => 'Oruro',
                'documento'        => '7894561 OR',
                'alergias'         => 'Piel reactiva al mentol',
                'notas'            => 'Cliente nueva hoy y cumpleañera del día (caso de prueba).',
                'como_nos_conocio' => 'Instagram',
                'acepta_marketing' => true,
                'activo'           => true,
                'created_at'       => now()->subHours(2),
                'updated_at'       => now()->subHours(2),
            ]);

            $this->asegurarCliente('tc.inactivo@estetica.local', [
                'nombre'           => 'Roberto',
                'apellido'         => 'Salazar Pinto',
                'telefono'         => '+591 7102-2026',
                'fecha_nacimiento' => '1986-03-14',
                'genero'           => 'M',
                'ciudad'           => 'Oruro',
                'notas'            => 'Cliente inactivo (caso de prueba de filtros).',
                'como_nos_conocio' => 'Referido',
                'acepta_marketing' => false,
                'activo'           => false,
            ]);

            $cliOtro = $this->asegurarCliente('tc.otro@estetica.local', [
                'nombre'           => 'Alex',
                'apellido'         => 'Rivera Paz',
                'telefono'         => '+591 7103-2026',
                'fecha_nacimiento' => '1997-08-19',
                'genero'           => 'O',
                'ciudad'           => 'Oruro',
                'alergias'         => 'Dermatitis de contacto a níquel',
                'notas'            => 'Cliente género O con alergia registrada.',
                'como_nos_conocio' => 'Google Maps',
                'acepta_marketing' => true,
                'activo'           => true,
            ]);

            // Cliente completamente vacío (sin citas, ventas ni historial) para estado vacío / eliminación
            $this->asegurarCliente('tc.vacio@estetica.local', [
                'nombre'           => 'Nadia',
                'apellido'         => 'Sánchez Limpia',
                'telefono'         => '+591 7104-2026',
                'ciudad'           => 'Oruro',
                'notas'            => 'Cliente sin citas, ventas ni historial (caso estado vacío / eliminable).',
                'como_nos_conocio' => 'Walk-in',
                'acepta_marketing' => false,
                'activo'           => true,
            ]);

            $cliAna = Cliente::where('email', 'ana.mamani@gmail.com')->first() ?? $cliCumpleHoy;
            $cliElena = Cliente::where('email', 'elena.vargas@gmail.com')->first() ?? $cliCumpleHoy;

            // ------------------------------------------------------------------
            // 6. CITAS (hoy multi-servicio, hoy suc-2 realizada, no_show, reprogramada, futura seguimiento)
            // ------------------------------------------------------------------
            $citaHoyRealizadaS2 = $this->asegurarCita('[TC-SEED:HOY-REAL-S2]', [
                'cliente_id'     => $cliCumpleHoy->id,
                'profesional_id' => $prof1->id,
                'cabina_id'      => $sucursal2->id,
                'fecha'          => $hoy->toDateString(),
                'hora_inicio'    => '09:30:00',
                'hora_fin'       => '10:30:00',
                'estado'         => 'realizada',
                'notas'          => '[TC-SEED:HOY-REAL-S2] Cita realizada hoy en ' . $sucursal2->nombre . ' con venta mixta e historial clínico.',
                'creado_por'     => $recep->id,
            ], [$trat1, $tratSinCabina]);

            $citaHoyConfirmadaS2 = $this->asegurarCita('[TC-SEED:HOY-CONF-S2]', [
                'cliente_id'     => $cliOtro->id,
                'profesional_id' => $prof2->id,
                'cabina_id'      => $sucursal2->id,
                'fecha'          => $hoy->toDateString(),
                'hora_inicio'    => '11:30:00',
                'hora_fin'       => '13:00:00',
                'estado'         => 'confirmada',
                'notas'          => '[TC-SEED:HOY-CONF-S2] Cita confirmada multi-servicio (3 tratamientos).',
                'creado_por'     => $recep->id,
            ], [$trat1, $trat2, $trat3]);

            $citaHoyRealizadaS1 = $this->asegurarCita('[TC-SEED:HOY-REAL-S1]', [
                'cliente_id'     => $cliAna->id,
                'profesional_id' => $prof3->id,
                'cabina_id'      => $sucursal1->id,
                'fecha'          => $hoy->toDateString(),
                'hora_inicio'    => '14:00:00',
                'hora_fin'       => '15:00:00',
                'estado'         => 'realizada',
                'notas'          => '[TC-SEED:HOY-REAL-S1] Cita realizada hoy en ' . $sucursal1->nombre . ' con uso interno y cobro QR.',
                'creado_por'     => $recep->id,
            ], [$trat2]);

            $this->asegurarCita('[TC-SEED:HOY-NOSHOW-S1]', [
                'cliente_id'     => $cliElena->id,
                'profesional_id' => $prof2->id,
                'cabina_id'      => $sucursal1->id,
                'fecha'          => $hoy->toDateString(),
                'hora_inicio'    => '15:30:00',
                'hora_fin'       => '16:00:00',
                'estado'         => 'no_show',
                'notas'          => '[TC-SEED:HOY-NOSHOW-S1] No se presentó a la cita de hoy.',
                'creado_por'     => $recep->id,
            ], [$tratSinCabina]);

            $citaReprog = $this->asegurarCita('[TC-SEED:REPROG]', [
                'cliente_id'     => $cliAna->id,
                'profesional_id' => $prof2->id,
                'cabina_id'      => $sucursal2->id,
                'fecha'          => $hoy->copy()->addDay()->toDateString(),
                'hora_inicio'    => '16:00:00',
                'hora_fin'       => '17:00:00',
                'estado'         => 'confirmada',
                'notas'          => '[TC-SEED:REPROG] Cita reprogramada con cambio de fecha, hora, profesional y sucursal.',
                'creado_por'     => $recep->id,
            ], [$trat1]);

            if (! CitaReprogramacion::where('cita_id', $citaReprog->id)->exists()) {
                CitaReprogramacion::create([
                    'cita_id'                 => $citaReprog->id,
                    'fecha_anterior'          => $hoy->copy()->subDay()->toDateString(),
                    'hora_inicio_anterior'    => '10:00:00',
                    'hora_fin_anterior'       => '11:00:00',
                    'fecha_nueva'             => $citaReprog->fecha->toDateString(),
                    'hora_inicio_nueva'       => '16:00:00',
                    'hora_fin_nueva'          => '17:00:00',
                    'profesional_anterior_id' => $prof1->id,
                    'profesional_nuevo_id'    => $prof2->id,
                    'cabina_anterior_id'      => $sucursal1->id,
                    'cabina_nueva_id'         => $sucursal2->id,
                    'motivo'                  => 'Cliente solicitó cambio de sucursal y horario por trabajo.',
                    'user_id'                 => $recep->id,
                ]);
            }

            $citaSeguimiento = $this->asegurarCita('[TC-SEED:SEGUIMIENTO]', [
                'cliente_id'     => $cliElena->id,
                'profesional_id' => $prof1->id,
                'cabina_id'      => $sucursal1->id,
                'fecha'          => $hoy->copy()->addDays(3)->toDateString(),
                'hora_inicio'    => '10:30:00',
                'hora_fin'       => '11:30:00',
                'estado'         => 'confirmada',
                'notas'          => '[TC-SEED:SEGUIMIENTO] Cita futura vinculada desde historial clínico.',
                'creado_por'     => $recep->id,
            ], [$trat1]);

            // ------------------------------------------------------------------
            // 7. PRODUCTOS DE USO INTERNO EN CITAS (cita_productos + salida stock)
            // ------------------------------------------------------------------
            $usosInternos = [
                ['tag' => 'TC-CITAPROD-01', 'cita' => $citaHoyRealizadaS1, 'prod' => $prdGel,        'suc' => $sucursal1, 'qty' => 1, 'nota' => 'Aplicado en sesión facial con ultrasonido'],
                ['tag' => 'TC-CITAPROD-02', 'cita' => $citaHoyRealizadaS2, 'prod' => $prdGel,        'suc' => $sucursal2, 'qty' => 1, 'nota' => 'Control hidratación profunda'],
                ['tag' => 'TC-CITAPROD-03', 'cita' => $citaHoyRealizadaS1, 'prod' => $prdGuantes,    'suc' => $sucursal1, 'qty' => 1, 'nota' => 'Caja abierta para protocolo de bioseguridad'],
                ['tag' => 'TC-CITAPROD-04', 'cita' => $citaHoyConfirmadaS2,'prod' => $prdBalsamo,    'suc' => $sucursal2, 'qty' => 1, 'nota' => 'Preparación previa a sesión'],
                ['tag' => 'TC-CITAPROD-05', 'cita' => $citaHoyRealizadaS1, 'prod' => $prdMascarilla, 'suc' => $sucursal1, 'qty' => 1, 'nota' => 'Producto dual (venta + uso interno)'],
                ['tag' => 'TC-CITAPROD-06', 'cita' => $citaHoyConfirmadaS2,'prod' => $prdLavanda,    'suc' => $sucursal2, 'qty' => 1, 'nota' => 'Aromaterapia en cabina'],
            ];
            foreach ($usosInternos as $u) {
                if (! $u['prod']) {
                    continue;
                }
                $notaMarca = "[{$u['tag']}] {$u['nota']}";
                if (CitaProducto::where('cita_id', $u['cita']->id)->where('nota', 'like', "[{$u['tag']}]%")->exists()) {
                    continue;
                }
                $mov = $this->aplicarMovimientoIdempotente(
                    $u['prod'],
                    $u['suc'],
                    null,
                    'salida',
                    $u['qty'],
                    $u['tag'],
                    "Uso interno en cita #{$u['cita']->id}",
                    $prof1->id,
                    Carbon::parse($u['cita']->fecha),
                    $u['cita']->id
                );
                if ($mov) {
                    CitaProducto::create([
                        'cita_id'     => $u['cita']->id,
                        'producto_id' => $u['prod']->id,
                        'cabina_id'   => $u['suc']->id,
                        'cantidad'    => $u['qty'],
                        'nota'        => $notaMarca,
                        'user_id'     => $prof1->id,
                    ]);
                }
            }

            // ------------------------------------------------------------------
            // 8. HISTORIAL CLÍNICO (cliente_historiales — 8 registros completos)
            // ------------------------------------------------------------------
            $historiales = [
                [
                    'cliente_id'                => $cliElena->id,
                    'cita_id'                   => null,
                    'user_id'                   => $prof1->id,
                    'fecha'                     => $hoy->copy()->subDays(28)->toDateString(),
                    'motivo_consulta'           => '[TC-HIST-01] Evaluación inicial de piel sensible',
                    'diagnostico_observaciones' => 'Piel mixta con tendencia a enrojecimiento en mejillas. Evitar exfoliantes ácidos.',
                    'tratamiento_realizado'     => 'Limpieza suave y máscara calmante de manzanilla.',
                    'productos_recomendados'    => 'Protector solar facial SPF 50 y crema hidratante sin fragancia.',
                    'proximo_encuentro_fecha'   => $hoy->copy()->subDays(14)->toDateString(),
                    'proximo_encuentro_plan'    => 'Control de tolerancia a los 14 días.',
                    'cita_proxima_id'           => null,
                ],
                [
                    'cliente_id'                => $cliElena->id,
                    'cita_id'                   => null,
                    'user_id'                   => $prof1->id,
                    'fecha'                     => $hoy->copy()->subDays(14)->toDateString(),
                    'motivo_consulta'           => '[TC-HIST-02] Control de evolución (Sesión 2)',
                    'diagnostico_observaciones' => 'Reducción notable de eritema. Mejor textura en zona T.',
                    'tratamiento_realizado'     => 'Hidratación profunda con ácido hialurónico.',
                    'productos_recomendados'    => 'Serum ácido hialurónico 30ml (noche).',
                    'proximo_encuentro_fecha'   => $hoy->copy()->addDays(3)->toDateString(),
                    'proximo_encuentro_plan'    => 'Sesión 3 de reafirmación e hidratación.',
                    'cita_proxima_id'           => $citaSeguimiento->id,
                ],
                [
                    'cliente_id'                => $cliElena->id,
                    'cita_id'                   => null,
                    'user_id'                   => $prof1->id,
                    'fecha'                     => $hoy->copy()->subDays(2)->toDateString(),
                    'motivo_consulta'           => '[TC-HIST-03] Seguimiento telefónico previo a cita',
                    'diagnostico_observaciones' => 'Cliente reporta buena tolerancia al serum. Sin molestias.',
                    'tratamiento_realizado'     => 'Sin procedimiento en cabina (consulta breve).',
                    'productos_recomendados'    => 'Continuar FPS 50 cada 4 horas.',
                    'proximo_encuentro_fecha'   => $hoy->copy()->addDays(3)->toDateString(),
                    'proximo_encuentro_plan'    => 'Confirmar asistencia a cita de seguimiento.',
                    'cita_proxima_id'           => $citaSeguimiento->id,
                ],
                [
                    'cliente_id'                => $cliAna->id,
                    'cita_id'                   => $citaHoyRealizadaS1->id,
                    'user_id'                   => $prof3->id,
                    'fecha'                     => $hoy->toDateString(),
                    'motivo_consulta'           => '[TC-HIST-04] Protocolo facial anti-fatiga',
                    'diagnostico_observaciones' => 'Se respetó alergia al látex usando guantes de nitrilo. Buena respuesta.',
                    'tratamiento_realizado'     => 'Ultrasonido facial con gel conductor + mascarilla de oro 24k.',
                    'productos_recomendados'    => 'Serum vitamina C 30ml por la mañana.',
                    'proximo_encuentro_fecha'   => $hoy->copy()->addDays(15)->toDateString(),
                    'proximo_encuentro_plan'    => 'Mantenimiento facial en 2 semanas.',
                    'cita_proxima_id'           => null,
                ],
                [
                    'cliente_id'                => $cliCumpleHoy->id,
                    'cita_id'                   => $citaHoyRealizadaS2->id,
                    'user_id'                   => $prof1->id,
                    'fecha'                     => $hoy->toDateString(),
                    'motivo_consulta'           => '[TC-HIST-05] Primera visita y diagnóstico facial',
                    'diagnostico_observaciones' => 'Piel deshidratada por clima seco. Leve reactividad a fragancias mentoladas.',
                    'tratamiento_realizado'     => 'Asesoría de imagen express + limpieza facial hidratante.',
                    'productos_recomendados'    => 'Crema antiarrugas 50ml y protector solar SPF 50.',
                    'proximo_encuentro_fecha'   => $hoy->copy()->addDays(21)->toDateString(),
                    'proximo_encuentro_plan'    => 'Evaluar luminosidad y planificar paquete mensual.',
                    'cita_proxima_id'           => null,
                ],
                [
                    'cliente_id'                => $cliOtro->id,
                    'cita_id'                   => $citaHoyConfirmadaS2->id,
                    'user_id'                   => $prof2->id,
                    'fecha'                     => $hoy->toDateString(),
                    'motivo_consulta'           => '[TC-HIST-06] Revisión previa a multi-tratamiento',
                    'diagnostico_observaciones' => 'Antecedente de dermatitis por níquel. Utilizar accesorios hipoalergénicos.',
                    'tratamiento_realizado'     => 'Preparación de piel y aromaterapia con lavanda.',
                    'productos_recomendados'    => 'Bálsamo labial neutro.',
                    'proximo_encuentro_fecha'   => $hoy->toDateString(),
                    'proximo_encuentro_plan'    => 'Verificar resultado al finalizar la sesión de hoy.',
                    'cita_proxima_id'           => null,
                ],
                [
                    'cliente_id'                => $cliAna->id,
                    'cita_id'                   => null,
                    'user_id'                   => $prof3->id,
                    'fecha'                     => $hoy->copy()->subDays(18)->toDateString(),
                    'motivo_consulta'           => '[TC-HIST-07] Control de próximo encuentro vencido',
                    'diagnostico_observaciones' => 'Leve deshidratación en contorno de ojos.',
                    'tratamiento_realizado'     => 'Masaje drenante linfático facial.',
                    'productos_recomendados'    => 'Rodillo de jade facial en casa.',
                    'proximo_encuentro_fecha'   => $hoy->copy()->subDays(5)->toDateString(),
                    'proximo_encuentro_plan'    => 'Seguimiento pendiente vencido (contactar por WhatsApp).',
                    'cita_proxima_id'           => null,
                ],
                [
                    'cliente_id'                => Cliente::where('email', 'beatriz.roca@gmail.com')->value('id') ?? $cliAna->id,
                    'cita_id'                   => null,
                    'user_id'                   => $prof2->id,
                    'fecha'                     => $hoy->copy()->subDays(7)->toDateString(),
                    'motivo_consulta'           => '[TC-HIST-08] Precaución por alergia alimentaria',
                    'diagnostico_observaciones' => 'Alergia a frutos secos confirmada. Prohibido usar aceite de almendras dulces.',
                    'tratamiento_realizado'     => 'Masaje relajante con aceite esencial de lavanda neutro.',
                    'productos_recomendados'    => 'Vela aromática rosa mosqueta (sin aceites de almendras).',
                    'proximo_encuentro_fecha'   => $hoy->copy()->addDays(10)->toDateString(),
                    'proximo_encuentro_plan'    => 'Sesión relajante de espalda y cuello.',
                    'cita_proxima_id'           => null,
                ],
            ];
            foreach ($historiales as $h) {
                ClienteHistorial::firstOrCreate(
                    [
                        'cliente_id'      => $h['cliente_id'],
                        'motivo_consulta' => $h['motivo_consulta'],
                    ],
                    $h
                );
            }

            // ------------------------------------------------------------------
            // 9. VENTAS BOLIVIA (QR, Mixto efectivo+QR con 0.10 Bs, anulada, suc-1/suc-2)
            // ------------------------------------------------------------------
            // Backfill cabina_id en ventas vinculadas a cita que aún no tenían sucursal
            DB::statement("
                UPDATE ventas v
                INNER JOIN citas c ON c.id = v.cita_id
                SET v.cabina_id = c.cabina_id
                WHERE v.cabina_id IS NULL AND c.cabina_id IS NOT NULL
            ");

            // Asegurar algunas ventas de hoy pagadas con producto
            $prd1Venta = $prd1 ?? $prdBalsamo;
            $prd3Venta = $prd3 ?? $prdBalsamo;

            $this->asegurarVenta([
                'numero'      => 'V-TC-0001',
                'cliente_id'  => $cliAna->id,
                'user_id'     => $cajero->id,
                'cita_id'     => $citaHoyRealizadaS1->id,
                'cabina_id'   => $sucursal1->id,
                'fecha'       => $hoy->copy()->setTime(15, 10),
                'descuento'   => 0.00,
                'metodo_pago' => 'qr',
                'estado'      => 'pagada',
                'notas'       => 'Pago QR verificado — cita realizada hoy en ' . $sucursal1->nombre,
                'items'       => [
                    ['tipo' => 'servicio', 'referencia_id' => $trat2->id, 'profesional_id' => $prof3->id, 'descripcion' => $trat2->nombre, 'cantidad' => 1, 'precio_unitario' => (float) $trat2->precio],
                    ['tipo' => 'producto', 'referencia_id' => $prd1Venta->id, 'profesional_id' => null, 'descripcion' => $prd1Venta->nombre, 'cantidad' => 1, 'precio_unitario' => (float) $prd1Venta->precio_venta],
                ],
                'pagos'       => fn (float $total) => [
                    ['metodo' => 'qr', 'monto' => $total, 'referencia' => 'QR-BNB-884120'],
                ],
            ], $impIncluido, $impPct, $sucursal1);

            $this->asegurarVenta([
                'numero'      => 'V-TC-0002',
                'cliente_id'  => null,
                'user_id'     => $cajero->id,
                'cita_id'     => null,
                'cabina_id'   => $sucursal2->id,
                'fecha'       => $hoy->copy()->setTime(12, 20),
                'descuento'   => 0.00,
                'metodo_pago' => 'qr',
                'estado'      => 'pagada',
                'notas'       => 'Venta mostrador público general por QR en ' . $sucursal2->nombre,
                'items'       => [
                    ['tipo' => 'producto', 'referencia_id' => $prdBalsamo->id, 'profesional_id' => null, 'descripcion' => $prdBalsamo->nombre, 'cantidad' => 1, 'precio_unitario' => (float) $prdBalsamo->precio_venta],
                ],
                'pagos'       => fn (float $total) => [
                    ['metodo' => 'qr', 'monto' => $total, 'referencia' => 'QR-BUN-771204'],
                ],
            ], $impIncluido, $impPct, $sucursal2);

            $this->asegurarVenta([
                'numero'      => 'V-TC-0003',
                'cliente_id'  => $cliOtro->id,
                'user_id'     => $admin->id,
                'cita_id'     => null,
                'cabina_id'   => $sucursal1->id,
                'fecha'       => $hoy->copy()->setTime(11, 5),
                'descuento'   => 0.00,
                'metodo_pago' => 'qr',
                'estado'      => 'anulada',
                'notas'       => 'Anulada por error de monto en prueba de QR.',
                'items'       => [
                    ['tipo' => 'servicio', 'referencia_id' => $tratSinCabina->id, 'profesional_id' => $prof1->id, 'descripcion' => $tratSinCabina->nombre, 'cantidad' => 1, 'precio_unitario' => (float) $tratSinCabina->precio],
                ],
                'pagos'       => fn (float $total) => [
                    ['metodo' => 'qr', 'monto' => $total, 'referencia' => 'QR-ANULADO-001'],
                ],
            ], $impIncluido, $impPct, $sucursal1);

            // Pago mixto con residuo 0.10 Bs (moneda mínima Bolivia)
            $this->asegurarVenta([
                'numero'      => 'V-TC-0004',
                'cliente_id'  => $cliElena->id,
                'user_id'     => $cajero->id,
                'cita_id'     => null,
                'cabina_id'   => $sucursal1->id,
                'fecha'       => $hoy->copy()->setTime(13, 45),
                'descuento'   => 14.90,
                'metodo_pago' => 'mixto',
                'estado'      => 'pagada',
                'notas'       => 'Pago mixto efectivo + QR con centavos (0.10 Bs).',
                'items'       => [
                    ['tipo' => 'servicio', 'referencia_id' => $trat1->id, 'profesional_id' => $prof1->id, 'descripcion' => $trat1->nombre, 'cantidad' => 1, 'precio_unitario' => 250.00],
                ],
                'pagos'       => function (float $total) {
                    $ef = 120.00;
                    $qr = round($total - $ef, 2);
                    return [
                        ['metodo' => 'efectivo', 'monto' => $ef, 'referencia' => null],
                        ['metodo' => 'qr',       'monto' => $qr, 'referencia' => 'QR-MIX-1044'],
                    ];
                },
            ], $impIncluido, $impPct, $sucursal1);

            $this->asegurarVenta([
                'numero'      => 'V-TC-0005',
                'cliente_id'  => $cliCumpleHoy->id,
                'user_id'     => $recep->id,
                'cita_id'     => $citaHoyRealizadaS2->id,
                'cabina_id'   => $sucursal2->id,
                'fecha'       => $hoy->copy()->setTime(10, 40),
                'descuento'   => 0.00,
                'metodo_pago' => 'mixto',
                'estado'      => 'pagada',
                'notas'       => 'Cobro de cita realizada hoy en ' . $sucursal2->nombre . ' (Efectivo + QR).',
                'items'       => [
                    ['tipo' => 'servicio', 'referencia_id' => $trat1->id, 'profesional_id' => $prof1->id, 'descripcion' => $trat1->nombre, 'cantidad' => 1, 'precio_unitario' => (float) $trat1->precio],
                    ['tipo' => 'producto', 'referencia_id' => $prd3Venta->id, 'profesional_id' => null, 'descripcion' => $prd3Venta->nombre, 'cantidad' => 1, 'precio_unitario' => (float) $prd3Venta->precio_venta],
                ],
                'pagos'       => function (float $total) {
                    $ef = round(floor($total / 2 * 10) / 10, 2);
                    $qr = round($total - $ef, 2);
                    return [
                        ['metodo' => 'efectivo', 'monto' => $ef, 'referencia' => null],
                        ['metodo' => 'qr',       'monto' => $qr, 'referencia' => 'QR-MIX-2088'],
                    ];
                },
            ], $impIncluido, $impPct, $sucursal2);

            $this->asegurarVenta([
                'numero'      => 'V-TC-0006',
                'cliente_id'  => $cliAna->id,
                'user_id'     => $admin->id,
                'cita_id'     => null,
                'cabina_id'   => $sucursal2->id,
                'fecha'       => $hoy->copy()->setTime(16, 15),
                'descuento'   => 0.00,
                'metodo_pago' => 'mixto',
                'estado'      => 'anulada',
                'notas'       => 'Venta mixta anulada para prueba de historial y reportes.',
                'items'       => [
                    ['tipo' => 'servicio', 'referencia_id' => $trat2->id, 'profesional_id' => $prof2->id, 'descripcion' => $trat2->nombre, 'cantidad' => 1, 'precio_unitario' => 200.00],
                ],
                'pagos'       => fn (float $total) => [
                    ['metodo' => 'efectivo', 'monto' => 100.00, 'referencia' => null],
                    ['metodo' => 'qr',       'monto' => round($total - 100.00, 2), 'referencia' => 'QR-ANULADO-MIX'],
                ],
            ], $impIncluido, $impPct, $sucursal2);

            $this->asegurarVenta([
                'numero'      => 'V-TC-0007',
                'cliente_id'  => $cliOtro->id,
                'user_id'     => $cajero->id,
                'cita_id'     => null,
                'cabina_id'   => $sucursal2->id,
                'fecha'       => $hoy->copy()->setTime(11, 50),
                'descuento'   => 20.00,
                'metodo_pago' => 'efectivo',
                'estado'      => 'pagada',
                'notas'       => 'Pago en efectivo con descuento en ' . $sucursal2->nombre,
                'items'       => [
                    ['tipo' => 'servicio', 'referencia_id' => $trat3->id, 'profesional_id' => $prof2->id, 'descripcion' => $trat3->nombre, 'cantidad' => 1, 'precio_unitario' => 180.00],
                ],
                'pagos'       => fn (float $total) => [
                    ['metodo' => 'efectivo', 'monto' => $total, 'referencia' => null],
                ],
            ], $impIncluido, $impPct, $sucursal2);

            // Venta adicional en efectivo hace 8 días en sucursal-1 (consistente con métodos configurados)
            $this->asegurarVenta([
                'numero'      => 'V-TC-0008',
                'cliente_id'  => $cliElena->id,
                'user_id'     => $admin->id,
                'cita_id'     => null,
                'cabina_id'   => $sucursal1->id,
                'fecha'       => $hoy->copy()->subDays(8)->setTime(17, 15),
                'descuento'   => 0.00,
                'metodo_pago' => 'efectivo',
                'estado'      => 'pagada',
                'notas'       => 'Venta en efectivo hace 8 días (servicio especial).',
                'items'       => [
                    ['tipo' => 'otro', 'referencia_id' => null, 'profesional_id' => null, 'descripcion' => 'Ajuste / servicio especial cortesía', 'cantidad' => 1, 'precio_unitario' => 80.00],
                ],
                'pagos'       => fn (float $total) => [
                    ['metodo' => 'efectivo', 'monto' => $total, 'referencia' => 'CANJE-001'],
                ],
            ], $impIncluido, $impPct, $sucursal1);

            $this->asegurarVenta([
                'numero'      => 'V-TC-0009',
                'cliente_id'  => $cliAna->id,
                'user_id'     => $cajero->id,
                'cita_id'     => null,
                'cabina_id'   => $sucursal2->id,
                'fecha'       => $hoy->copy()->subDays(5)->setTime(16, 0),
                'descuento'   => 0.00,
                'metodo_pago' => 'qr',
                'estado'      => 'pagada',
                'notas'       => 'Venta QR hace 5 días para gráfico de últimos 14 días.',
                'items'       => [
                    ['tipo' => 'servicio', 'referencia_id' => $trat1->id, 'profesional_id' => $prof1->id, 'descripcion' => $trat1->nombre, 'cantidad' => 1, 'precio_unitario' => 210.00],
                ],
                'pagos'       => fn (float $total) => [
                    ['metodo' => 'qr', 'monto' => $total, 'referencia' => 'QR-HIST-501'],
                ],
            ], $impIncluido, $impPct, $sucursal2);

            $this->asegurarVenta([
                'numero'      => 'V-TC-0010',
                'cliente_id'  => $cliElena->id,
                'user_id'     => $cajero->id,
                'cita_id'     => null,
                'cabina_id'   => $sucursal1->id,
                'fecha'       => $hoy->copy()->subDays(12)->setTime(14, 30),
                'descuento'   => 0.00,
                'metodo_pago' => 'mixto',
                'estado'      => 'pagada',
                'notas'       => 'Venta mixta hace 12 días (efectivo + QR con 0.30 Bs).',
                'items'       => [
                    ['tipo' => 'servicio', 'referencia_id' => $trat2->id, 'profesional_id' => $prof3->id, 'descripcion' => $trat2->nombre, 'cantidad' => 1, 'precio_unitario' => 310.30],
                ],
                'pagos'       => fn (float $total) => [
                    ['metodo' => 'efectivo', 'monto' => 150.00, 'referencia' => null],
                    ['metodo' => 'qr',       'monto' => round($total - 150.00, 2), 'referencia' => 'QR-MIX-1201'],
                ],
            ], $impIncluido, $impPct, $sucursal1);

            // Garantizar sincronización total de stock global = suma de sucursales
            Producto::all()->each(fn (Producto $p) => $p->sincronizarStockTotal());
        });
    }

    private function asegurarProducto(string $codigo, array $atributos, Cabina $suc1, Cabina $suc2): Producto
    {
        $producto = Producto::firstOrCreate(['codigo' => $codigo], $atributos);
        $producto->obtenerOCrearStock($suc1->id, false);
        if ($suc2->id !== $suc1->id) {
            $producto->obtenerOCrearStock($suc2->id, false);
        }
        return $producto;
    }

    private function asegurarCliente(string $email, array $atributos): Cliente
    {
        $cliente = Cliente::where('email', $email)->first();
        if ($cliente) {
            return $cliente;
        }
        $cliente = new Cliente(array_merge($atributos, ['email' => $email]));
        if (isset($atributos['created_at'])) {
            $cliente->created_at = $atributos['created_at'];
        }
        if (isset($atributos['updated_at'])) {
            $cliente->updated_at = $atributos['updated_at'];
        }
        $cliente->save();
        return $cliente;
    }

    private function asegurarCita(string $marker, array $atributos, array $tratamientos): Cita
    {
        $existente = Cita::where('notas', 'like', $marker . '%')->first();
        if ($existente) {
            return $existente;
        }

        $total = 0.0;
        foreach ($tratamientos as $t) {
            $total += (float) $t->precio;
        }
        $cita = Cita::create(array_merge($atributos, ['total' => round($total, 2)]));

        foreach ($tratamientos as $t) {
            CitaServicio::create([
                'cita_id'        => $cita->id,
                'tratamiento_id' => $t->id,
                'descripcion'    => $t->nombre,
                'duracion_min'   => (int) $t->duracion_min,
                'precio'         => (float) $t->precio,
            ]);
        }

        return $cita;
    }

    private function aplicarMovimientoIdempotente(
        Producto $producto,
        Cabina $origen,
        ?Cabina $destino,
        string $tipo,
        int $cantidad,
        string $referencia,
        string $motivo,
        int $userId,
        Carbon $fecha,
        ?int $citaId = null
    ): ?MovimientoStock {
        if (MovimientoStock::where('referencia', $referencia)->exists()) {
            return null;
        }

        $rowOrigen = $producto->obtenerOCrearStock($origen->id, true);
        $anterior = (int) $rowOrigen->stock_actual;

        if ($tipo === 'traspaso' && $destino) {
            if ($cantidad > $anterior) {
                return null;
            }
            $rowDestino = $producto->obtenerOCrearStock($destino->id, true);
            $nuevo = $anterior - $cantidad;
            $rowOrigen->update(['stock_actual' => $nuevo]);
            $rowDestino->update(['stock_actual' => (int) $rowDestino->stock_actual + $cantidad]);
        } elseif ($tipo === 'entrada') {
            $nuevo = $anterior + $cantidad;
            $rowOrigen->update(['stock_actual' => $nuevo]);
        } elseif ($tipo === 'salida') {
            if ($cantidad > $anterior) {
                return null;
            }
            $nuevo = $anterior - $cantidad;
            $rowOrigen->update(['stock_actual' => $nuevo]);
        } elseif ($tipo === 'ajuste') {
            $nuevo = max(0, $cantidad);
            $rowOrigen->update(['stock_actual' => $nuevo]);
        } else {
            return null;
        }

        $producto->sincronizarStockTotal();

        $mov = new MovimientoStock([
            'producto_id'       => $producto->id,
            'cabina_id'         => $origen->id,
            'cabina_destino_id' => $destino?->id,
            'tipo'              => $tipo,
            'cantidad'          => $cantidad,
            'stock_anterior'    => $anterior,
            'stock_nuevo'       => $nuevo,
            'motivo'            => mb_substr($motivo, 0, 100),
            'referencia'        => $referencia,
            'user_id'           => $userId,
            'cita_id'           => $citaId,
        ]);
        $mov->created_at = $fecha;
        $mov->updated_at = $fecha;
        $mov->save();

        return $mov;
    }

    private function asegurarVenta(array $def, bool $impIncluido, float $impPct, Cabina $sucursal): void
    {
        if (Venta::where('numero', $def['numero'])->exists()) {
            return;
        }

        $subtotal = 0.0;
        foreach ($def['items'] as $it) {
            $subtotal += round((float) $it['cantidad'] * (float) $it['precio_unitario'], 2);
        }
        $descuento = round((float) ($def['descuento'] ?? 0), 2);
        $base = max(0.0, $subtotal - $descuento);
        $impuesto = $impIncluido ? 0.0 : round($base * ($impPct / 100), 2);
        $total = round($base + $impuesto, 2);

        $venta = new Venta([
            'numero'      => $def['numero'],
            'cliente_id'  => $def['cliente_id'],
            'user_id'     => $def['user_id'],
            'cita_id'     => $def['cita_id'],
            'cabina_id'   => $def['cabina_id'],
            'fecha'       => $def['fecha'],
            'subtotal'    => $subtotal,
            'descuento'   => $descuento,
            'impuesto'    => $impuesto,
            'total'       => $total,
            'metodo_pago' => $def['metodo_pago'],
            'estado'      => $def['estado'],
            'notas'       => $def['notas'],
        ]);
        $venta->created_at = $def['fecha'];
        $venta->updated_at = $def['fecha'];
        $venta->save();

        foreach ($def['items'] as $idx => $it) {
            $itemSub = round((float) $it['cantidad'] * (float) $it['precio_unitario'], 2);
            VentaItem::create([
                'venta_id'        => $venta->id,
                'tipo'            => $it['tipo'],
                'referencia_id'   => $it['referencia_id'],
                'profesional_id'  => $it['profesional_id'],
                'descripcion'     => $it['descripcion'],
                'cantidad'        => $it['cantidad'],
                'precio_unitario' => $it['precio_unitario'],
                'descuento'       => 0.00,
                'subtotal'        => $itemSub,
            ]);

            if ($def['estado'] === 'pagada' && $it['tipo'] === 'producto' && ! empty($it['referencia_id'])) {
                $prod = Producto::find($it['referencia_id']);
                if ($prod) {
                    $this->aplicarMovimientoIdempotente(
                        $prod,
                        $sucursal,
                        null,
                        'salida',
                        (int) $it['cantidad'],
                        "{$def['numero']}-ITEM-{$idx}",
                        "Venta {$def['numero']}",
                        (int) $def['user_id'],
                        Carbon::parse($def['fecha'])
                    );
                }
            }
        }

        $pagos = ($def['pagos'])($total);
        foreach ($pagos as $p) {
            VentaPago::create([
                'venta_id'   => $venta->id,
                'metodo'     => $p['metodo'],
                'monto'      => round((float) $p['monto'], 2),
                'referencia' => $p['referencia'] ?? null,
            ]);
        }
    }
}
