<?php

namespace Database\Seeders;

use App\Models\Bono;
use App\Models\BonoConsumo;
use App\Models\BonoPlantilla;
use App\Models\Cabina;
use App\Models\CategoriaProducto;
use App\Models\CategoriaTratamiento;
use App\Models\Cita;
use App\Models\CitaServicio;
use App\Models\Cliente;
use App\Models\MovimientoStock;
use App\Models\Producto;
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
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        $this->seedCabinas();
        $this->seedEmpleados();
        $this->seedCategoriasTratamientos();
        $this->seedTratamientos();
        $this->seedProveedores();
        $this->seedCategoriasProductos();
        $this->seedProductos();
        $this->seedClientes();
        $this->seedBonosPlantillas();
        $this->seedBonos();
        $this->seedCitas();
        $this->seedVentas();
        $this->seedMovimientosStock();

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    /* ========================================================
     | CABINAS
     |========================================================*/
    protected function seedCabinas(): void
    {
        $cabinas = [
            ['Cabina Rosa',      'Cabina principal de tratamientos faciales',  '#d4a5c0'],
            ['Cabina Lavanda',   'Cabina de masajes relajantes',               '#9b87a8'],
            ['Cabina Dorada',    'Cabina premium con todos los servicios',     '#c9a86a'],
            ['Cabina Jade',      'Cabina de tratamientos corporales',          '#7fb685'],
            ['Cabina Coral',     'Cabina de depilación',                       '#e9a86a'],
            ['Cabina Perla',     'Cabina de manicura y pedicura',              '#c8b8c4'],
            ['Cabina Aqua',      'Cabina de hidroterapia',                     '#7aa9c7'],
            ['Cabina Esmeralda', 'Cabina de aromaterapia',                     '#5fa06b'],
            ['Cabina Marfil',    'Cabina de tratamiento capilar',              '#e8d9c4'],
            ['Cabina Rubí',      'Suite VIP parejas',                          '#b04848'],
        ];

        foreach ($cabinas as [$n, $d, $c]) {
            Cabina::firstOrCreate(['nombre' => $n], ['descripcion' => $d, 'color' => $c, 'activo' => true]);
        }
    }

    /* ========================================================
     | EMPLEADOS (usuarios - Bolivia)
     |========================================================*/
    protected function seedEmpleados(): void
    {
        $empleados = [
            ['María Fernanda López',  'maria@estetica.local',    'profesional123',   'profesional',   '+591 7700-3000'],
            ['Sofía Justiniano',      'sofia@estetica.local',    'profesional123',   'profesional',   '+591 7612-3451'],
            ['Lucía Mamani Quispe',   'lucia@estetica.local',    'profesional123',   'profesional',   '+591 7234-5612'],
            ['Andrea Roca Flores',    'andrea@estetica.local',   'profesional123',   'profesional',   '+591 7845-1290'],
            ['Valeria Torrico',       'valeria@estetica.local',  'profesional123',   'profesional',   '+591 6912-3344'],
            ['Camila Saucedo',        'camila@estetica.local',   'profesional123',   'profesional',   '+591 7567-8910'],
            ['Isabella Rojas',        'isabella@estetica.local', 'profesional123',   'profesional',   '+591 6789-4321'],
            ['Daniela Vargas Méndez', 'daniela@estetica.local',  'profesional123',   'profesional',   '+591 7390-2211'],
            ['Carolina Aguilera',     'carolina@estetica.local', 'recepcionista123', 'recepcionista', '+591 7102-8844'],
            ['Patricia Mendoza',      'patricia@estetica.local', 'cajero123',        'cajero',        '+591 6501-7722'],
        ];

        foreach ($empleados as [$nombre, $email, $pass, $rol, $telefono]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'name'     => $nombre,
                    'password' => Hash::make($pass),
                    'rol'      => $rol,
                    'telefono' => $telefono,
                    'activo'   => true,
                ]
            );
        }
    }

    /* ========================================================
     | CATEGORIAS TRATAMIENTOS + TRATAMIENTOS (precios en Bs)
     |========================================================*/
    protected function seedCategoriasTratamientos(): void
    {
        $cats = [
            ['Faciales',         '#d4a5c0', 'flower2'],
            ['Corporales',       '#c9a86a', 'gem'],
            ['Masajes',          '#9b87a8', 'hand-thumbs-up'],
            ['Depilación',       '#e9a86a', 'scissors'],
            ['Manicura',         '#7fb685', 'hand-index-thumb'],
            ['Pedicura',         '#7aa9c7', 'water'],
            ['Capilar',          '#b89058', 'palette'],
            ['Maquillaje',       '#b04848', 'palette2'],
            ['Pestañas y cejas', '#5d3f5e', 'eye'],
            ['Spa premium',      '#c9a86a', 'stars'],
        ];
        foreach ($cats as [$n, $c, $i]) {
            CategoriaTratamiento::firstOrCreate(['nombre' => $n], ['color' => $c, 'icono' => $i, 'activo' => true]);
        }
    }

    protected function seedTratamientos(): void
    {
        $tratamientos = [
            // [categoria, nombre, duracion, precio Bs, comision]
            ['Faciales',         'Limpieza facial profunda',           60, 220, 15],
            ['Faciales',         'Hidratación facial premium',         75, 290, 15],
            ['Faciales',         'Antiedad con colágeno',              90, 420, 18],
            ['Faciales',         'Peeling facial revitalizante',       60, 310, 16],
            ['Corporales',       'Exfoliación corporal completa',      60, 260, 15],
            ['Corporales',       'Envoltura de algas marinas',         90, 380, 18],
            ['Corporales',       'Drenaje linfático corporal',         60, 300, 18],
            ['Masajes',          'Masaje relajante 60 min',            60, 240, 20],
            ['Masajes',          'Masaje descontracturante',           75, 320, 20],
            ['Masajes',          'Masaje con piedras calientes',       90, 390, 20],
            ['Depilación',       'Depilación piernas completas',       45, 190, 12],
            ['Depilación',       'Depilación zona bikini completa',    40, 150, 12],
            ['Manicura',         'Manicura semipermanente',            50, 120, 15],
            ['Manicura',         'Uñas acrílicas esculpidas',          90, 220, 16],
            ['Pedicura',         'Pedicura SPA',                       60, 150, 15],
            ['Capilar',          'Tratamiento capilar nutritivo',      60, 240, 15],
            ['Capilar',          'Hidratación con keratina',           90, 450, 18],
            ['Maquillaje',       'Maquillaje social',                  45, 250, 18],
            ['Pestañas y cejas', 'Lifting de pestañas',                60, 200, 18],
            ['Spa premium',      'Ritual de bienvenida (3 servicios)', 150, 780, 22],
        ];

        foreach ($tratamientos as [$cat, $n, $d, $p, $com]) {
            $catId = CategoriaTratamiento::where('nombre', $cat)->value('id');
            Tratamiento::firstOrCreate(
                ['nombre' => $n],
                [
                    'categoria_id'        => $catId,
                    'descripcion'         => $n,
                    'duracion_min'        => $d,
                    'precio'              => $p,
                    'comision_porcentaje' => $com,
                    'requiere_cabina'     => true,
                    'activo'              => true,
                ]
            );
        }
    }

    /* ========================================================
     | PROVEEDORES (Bolivia) + CATEGORIAS + PRODUCTOS (Bs)
     |========================================================*/
    protected function seedProveedores(): void
    {
        $provs = [
            ['Distribuidora Bella Bolivia', 'Carla Méndez',  '+591 3 342-1122', 'ventas@bellabolivia.com.bo', 'Av. Beni #450, Santa Cruz'],
            ['Cosméticos del Oriente',      'Luis Peña',     '+591 3 355-4466', 'info@cosmeticosoriente.com.bo', 'Av. Cristo Redentor Km 3, Santa Cruz'],
            ['Insumos Spa Bolivia',         'Ana Castro',    '+591 2 241-6677', 'ventas@insumospa.com.bo', 'Calle Sagárnaga #210, La Paz'],
            ['Productos Naturales Andinos', 'Mario Soliz',   '+591 2 278-7788', 'contacto@andinosnatural.com.bo', 'Av. Montenegro #980, Calacoto, La Paz'],
            ['Beauty World SCZ',            'Paola Núñez',   '+591 3 336-8899', 'pnunez@beautyworld.com.bo', 'Calle René Moreno #320, Santa Cruz'],
            ['Imex Aroma',                  'Roberto Díaz',  '+591 4 425-9900', 'imex@aroma.com.bo', 'Av. América #615, Cochabamba'],
            ['Dermavida Bolivia',           'Lorena Ortiz',  '+591 2 214-0011', 'lortiz@dermavida.com.bo', 'Av. Arce #2145, Sopocachi, La Paz'],
            ['Esthetic Pro Cochabamba',     'Diego Morales', '+591 4 448-1122', 'dmorales@estheticpro.com.bo', 'Av. Pando #1200, Cochabamba'],
            ['Nail World Bolivia',          'Sara Linares',  '+591 3 311-2233', 'slinares@nailworld.com.bo', 'Equipetrol Norte #88, Santa Cruz'],
            ['Aromaterapias del Valle',     'Pedro Vega',    '+591 4 452-3344', 'pvega@aromasdelvalle.com.bo', 'Calle España #410, Cochabamba'],
        ];
        foreach ($provs as [$n, $c, $t, $e, $dir]) {
            Proveedor::firstOrCreate(['nombre' => $n], [
                'contacto'  => $c,
                'telefono'  => $t,
                'email'     => $e,
                'direccion' => $dir,
                'activo'    => true,
            ]);
        }
    }

    protected function seedCategoriasProductos(): void
    {
        foreach (['Cremas', 'Serums', 'Mascarillas', 'Aceites', 'Shampoo', 'Esmaltes', 'Maquillaje', 'Aromaterapia', 'Accesorios', 'Otros'] as $n) {
            CategoriaProducto::firstOrCreate(['nombre' => $n], ['activo' => true]);
        }
    }

    protected function seedProductos(): void
    {
        $productos = [
            // [cat, nombre, cod, p_compra Bs, p_venta Bs, stock, stock_min]
            ['Cremas',       'Crema antiarrugas 50ml',           'PRD-001', 120, 220, 25, 6],
            ['Cremas',       'Crema corporal hidratante 250ml',  'PRD-002',  70, 135,  3, 6],
            ['Cremas',       'Protector solar facial SPF 50',    'PRD-003',  95, 180, 19, 5],
            ['Serums',       'Serum vitamina C 30ml',            'PRD-004', 150, 280, 18, 5],
            ['Serums',       'Serum ácido hialurónico 30ml',     'PRD-005', 140, 265,  2, 5],
            ['Mascarillas',  'Mascarilla de oro 24k',            'PRD-006',  55, 120, 30, 6],
            ['Mascarillas',  'Mascarilla arcilla purificante',   'PRD-007',  45,  95, 15, 5],
            ['Aceites',      'Aceite esencial lavanda',          'PRD-008',  48,  95, 22, 5],
            ['Aceites',      'Aceite de almendras dulces 250ml', 'PRD-009',  52, 110,  4, 6],
            ['Shampoo',      'Shampoo nutritivo 500ml',          'PRD-010',  85, 165,  3, 5],
            ['Shampoo',      'Acondicionador keratina 500ml',    'PRD-011',  88, 170, 14, 5],
            ['Esmaltes',     'Esmalte semipermanente rosa',      'PRD-012',  32,  70, 24, 8],
            ['Esmaltes',     'Base coat uñas gel 15ml',          'PRD-013',  30,  65, 16, 6],
            ['Maquillaje',   'Base líquida tono natural',        'PRD-014', 110, 210,  9, 4],
            ['Maquillaje',   'Labial hidratante mate',           'PRD-015',  48,  95, 20, 6],
            ['Aromaterapia', 'Vela aromática rosa mosqueta',     'PRD-016',  40,  85, 16, 5],
            ['Aromaterapia', 'Difusor de varillas vainilla',     'PRD-017',  65, 130, 11, 4],
            ['Accesorios',   'Brocha facial profesional',        'PRD-018',  60, 120,  7, 3],
            ['Accesorios',   'Rodillo de jade facial',           'PRD-019',  75, 145, 10, 4],
            ['Otros',        'Kit de viaje hidratación spa',     'PRD-020', 180, 340,  5, 3],
        ];

        $proveedores = Proveedor::pluck('id')->toArray();

        foreach ($productos as [$cat, $n, $cod, $compra, $venta, $stock, $minimo]) {
            $catId = CategoriaProducto::where('nombre', $cat)->value('id');
            Producto::firstOrCreate(
                ['codigo' => $cod],
                [
                    'categoria_id'  => $catId,
                    'proveedor_id'  => $proveedores[array_rand($proveedores)],
                    'nombre'        => $n,
                    'precio_compra' => $compra,
                    'precio_venta'  => $venta,
                    'stock_actual'  => $stock,
                    'stock_minimo'  => $minimo,
                    'unidad'        => 'unidad',
                    'para_venta'    => true,
                    'activo'        => true,
                ]
            );
        }
    }

    /* ========================================================
     | CLIENTES (Bolivia - 25 registros)
     |========================================================*/
    protected function seedClientes(): void
    {
        $clientes = [
            ['Ana',       'Mamani Quispe',       '+591 7711-2233', 'ana.mamani@gmail.com',        '1990-04-15', 'F', '7845123 LP', 'Av. 6 de Agosto #2140, Sopocachi',        'La Paz'],
            ['Beatriz',   'Roca Justiniano',     '+591 7622-3344', 'beatriz.roca@gmail.com',      '1988-11-22', 'F', '6234891 SC', 'Calle 3 Este #45, Equipetrol',             'Santa Cruz de la Sierra'],
            ['Carmen',    'Flores Torrico',      '+591 7533-4455', 'carmen.flores@gmail.com',     '1995-07-08', 'F', '5432198 CB', 'Av. América #890, Queru Queru',            'Cochabamba'],
            ['Diana',     'Saucedo Aguilera',    '+591 7844-5566', 'diana.saucedo@gmail.com',     '1992-02-19', 'F', '8123456 SC', 'Barrio Las Palmas, Calle 5 #112',          'Santa Cruz de la Sierra'],
            ['Elena',     'Vargas Mendoza',      '+591 7155-6677', 'elena.vargas@gmail.com',      '1985-09-30', 'F', '4987654 LP', 'Calle 21 de Calacoto #780',                'La Paz'],
            ['Fátima',    'Choque Condori',      '+591 7266-7788', 'fatima.choque@gmail.com',     '1998-01-12', 'F', '9012345 LP', 'Av. Busch #1540, Miraflores',              'La Paz'],
            ['Gabriela',  'Añez Banegas',        '+591 7377-8899', 'gabriela.anez@gmail.com',     '1991-06-04', 'F', '6789123 SC', 'Av. Alemana 4to Anillo #310',              'Santa Cruz de la Sierra'],
            ['Helena',    'Paz Ribera',          '+591 7488-9900', 'helena.paz@gmail.com',        '1987-12-18', 'F', '5891234 SC', 'Condominio Las Brisas, Urubó',             'Santa Cruz de la Sierra'],
            ['Isabel',    'Zeballos Claros',     '+591 6599-0011', 'isabel.zeballos@gmail.com',   '1993-08-25', 'F', '5123789 CB', 'Calle Potosí #640, Recoleta',              'Cochabamba'],
            ['Carlos',    'Méndez Solano',       '+591 7600-1122', 'carlos.mendez@gmail.com',     '1989-05-17', 'M', '4567812 SC', 'Av. San Martín #560, Equipetrol',          'Santa Cruz de la Sierra'],
            ['Mariana',   'Guzmán Arteaga',      '+591 7712-4455', 'mariana.guzman@gmail.com',    '1994-03-11', 'F', '7234561 CB', 'Av. Melchor Pérez #315',                   'Cochabamba'],
            ['Natalia',   'Salvatierra Pinto',   '+591 6823-5566', 'natalia.salvatierra@gmail.com','1996-10-02', 'F', '8345672 SC', 'Av. Banzer 3er Anillo Interno #205',      'Santa Cruz de la Sierra'],
            ['Paola',     'Quispe Huanca',       '+591 7134-6677', 'paola.quispe@gmail.com',      '1990-07-29', 'F', '6456783 LP', 'Av. Hernando Siles #1120, Obrajes',        'La Paz'],
            ['Raquel',    'Ardaya Cuéllar',      '+591 7945-7788', 'raquel.ardaya@gmail.com',     '1986-01-23', 'F', '5567894 SC', 'Calle Libertad #480, Centro',              'Santa Cruz de la Sierra'],
            ['Silvia',    'Orellana Veizaga',    '+591 6656-8899', 'silvia.orellana@gmail.com',   '1997-05-14', 'F', '6678905 CB', 'Av. Heroínas #720',                        'Cochabamba'],
            ['Tatiana',   'Limachi Apaza',       '+591 7267-9900', 'tatiana.limachi@gmail.com',   '1992-11-08', 'F', '7789016 LP', 'Zona Sur, Los Pinos #54',                  'La Paz'],
            ['Ursula',    'Vaca Diez',           '+591 7378-0011', 'ursula.vaca@gmail.com',       '1989-08-19', 'F', '4890127 SC', 'Av. Roca y Coronado #900',                 'Santa Cruz de la Sierra'],
            ['Verónica',  'Montaño Camacho',     '+591 7489-1122', 'veronica.montano@gmail.com',  '1993-04-27', 'F', '5901238 CB', 'Av. Salamanca #410',                       'Cochabamba'],
            ['Ximena',    'Peñaranda Ortiz',     '+591 6990-2233', 'ximena.penaranda@gmail.com',  '1991-09-05', 'F', '7012349 LP', 'Av. Ecuador #2280, Sopocachi',             'La Paz'],
            ['Yolanda',   'Terrazas Siles',      '+591 7501-3344', 'yolanda.terrazas@gmail.com',  '1984-12-31', 'F', '4123450 SC', 'Barrio Urbarí, Calle Paitití #77',         'Santa Cruz de la Sierra'],
            ['Alejandro', 'Rivero Landívar',     '+591 7612-4455', 'alejandro.rivero@gmail.com',  '1988-06-15', 'M', '6234569 SC', 'Equipetrol, Av. La Salle #340',            'Santa Cruz de la Sierra'],
            ['Diego',     'Callejas Paredes',    '+591 7723-5566', 'diego.callejas@gmail.com',    '1995-02-09', 'M', '7345670 LP', 'Av. Arce #2650, San Jorge',                'La Paz'],
            ['Fernanda',  'Lozada Velasco',      '+591 6834-6677', 'fernanda.lozada@gmail.com',   '1999-03-21', 'F', '8456781 CB', 'Calle Jordán #512',                        'Cochabamba'],
            ['Jimena',    'Soria Galvarro',      '+591 7145-7788', 'jimena.soria@gmail.com',      '1990-10-16', 'F', '5567892 SC', 'Av. Santos Dumont #1040',                  'Santa Cruz de la Sierra'],
            ['Rodrigo',   'Antezana Mercado',    '+591 7256-8899', 'rodrigo.antezana@gmail.com',  '1987-07-03', 'M', '4678903 CB', 'Av. Circunvalación #180',                  'Cochabamba'],
        ];

        foreach ($clientes as $i => [$n, $a, $t, $e, $fn, $g, $doc, $dir, $ciudad]) {
            $diasAtras = match (true) {
                $i < 5   => random_int(0, 6),    // 5 clientes nuevos esta semana
                $i < 13  => random_int(7, 25),   // 8 hace 1-3 semanas
                default  => random_int(26, 55),  // 12 hace 4-8 semanas
            };
            $createdAt = Carbon::now()->subDays($diasAtras)->setTime(random_int(9, 18), random_int(0, 59));

            Cliente::firstOrCreate(
                ['email' => $e],
                [
                    'nombre'           => $n,
                    'apellido'         => $a,
                    'telefono'         => $t,
                    'documento'        => $doc,
                    'direccion'        => $dir,
                    'ciudad'           => $ciudad,
                    'fecha_nacimiento' => $fn,
                    'genero'           => $g,
                    'activo'           => true,
                    'acepta_marketing' => (bool) random_int(0, 1),
                    'created_at'       => $createdAt,
                    'updated_at'       => $createdAt,
                ]
            );
        }
    }

    /* ========================================================
     | BONOS PLANTILLAS (precios en Bs)
     |========================================================*/
    protected function seedBonosPlantillas(): void
    {
        $tratamientos = Tratamiento::pluck('id', 'nombre')->toArray();

        $plantillas = [
            ['Pack Facial 5 sesiones',           'Limpieza facial profunda',           950,  5, 180],
            ['Pack Antiedad 3 sesiones',         'Antiedad con colágeno',             1100,  3, 120],
            ['Pack Masajes 10 sesiones',         'Masaje relajante 60 min',           2100, 10, 365],
            ['Pack Masaje Piedras 4 sesiones',   'Masaje con piedras calientes',      1380,  4, 180],
            ['Pack Depilación 8 sesiones',       'Depilación piernas completas',      1350,  8, 240],
            ['Pack Manicura 6 sesiones',         'Manicura semipermanente',            650,  6, 180],
            ['Pack Pedicura 5 sesiones',         'Pedicura SPA',                       680,  5, 180],
            ['Pack Capilar 4 sesiones',          'Tratamiento capilar nutritivo',      860,  4, 150],
            ['Pack Keratina 3 sesiones',         'Hidratación con keratina',          1200,  3, 180],
            ['Pack Pestañas 3 sesiones',         'Lifting de pestañas',                540,  3, 120],
            ['Pack Corporales 6 sesiones',       'Envoltura de algas marinas',        2050,  6, 240],
            ['Pack VIP completo (5 rituales)',   'Ritual de bienvenida (3 servicios)',3500,  5, 365],
        ];

        foreach ($plantillas as [$n, $tratNombre, $p, $s, $v]) {
            BonoPlantilla::firstOrCreate(['nombre' => $n], [
                'descripcion'    => $n,
                'precio'         => $p,
                'sesiones_total' => $s,
                'validez_dias'   => $v,
                'tratamiento_id' => $tratamientos[$tratNombre] ?? null,
                'activo'         => true,
            ]);
        }
    }

    /* ========================================================
     | BONOS VENDIDOS (18 registros en distintos estados)
     |========================================================*/
    protected function seedBonos(): void
    {
        $clientes   = Cliente::pluck('id')->toArray();
        $plantillas = BonoPlantilla::all();
        if (empty($clientes) || $plantillas->isEmpty()) return;

        $escenarios = [
            // 12 activos con sesiones disponibles
            ...array_fill(0, 12, 'activo'),
            // 3 agotados
            'agotado', 'agotado', 'agotado',
            // 2 vencidos
            'vencido', 'vencido',
            // 1 cancelado
            'cancelado',
        ];

        foreach ($escenarios as $i => $escenario) {
            $plantilla = $plantillas[$i % $plantillas->count()];
            $clienteId = $clientes[$i % count($clientes)];

            if ($escenario === 'vencido') {
                $fechaCompra = Carbon::today()->subDays($plantilla->validez_dias + random_int(10, 45));
                $fechaVence  = $fechaCompra->copy()->addDays($plantilla->validez_dias);
                $usadas      = random_int(1, max(1, $plantilla->sesiones_total - 2));
                $estado      = 'vencido';
            } elseif ($escenario === 'agotado') {
                $fechaCompra = Carbon::today()->subDays(random_int(25, 60));
                $fechaVence  = $fechaCompra->copy()->addDays($plantilla->validez_dias);
                $usadas      = $plantilla->sesiones_total;
                $estado      = 'agotado';
            } elseif ($escenario === 'cancelado') {
                $fechaCompra = Carbon::today()->subDays(random_int(10, 30));
                $fechaVence  = $fechaCompra->copy()->addDays($plantilla->validez_dias);
                $usadas      = 1;
                $estado      = 'cancelado';
            } else {
                $fechaCompra = Carbon::today()->subDays(random_int(1, 35));
                $fechaVence  = $fechaCompra->copy()->addDays($plantilla->validez_dias);
                $usadas      = random_int(0, max(1, $plantilla->sesiones_total - 2));
                $estado      = 'activo';
            }

            Bono::create([
                'codigo'            => 'BNO-' . strtoupper(Str::random(6)),
                'cliente_id'        => $clienteId,
                'plantilla_id'      => $plantilla->id,
                'nombre'            => $plantilla->nombre,
                'sesiones_total'    => $plantilla->sesiones_total,
                'sesiones_usadas'   => $usadas,
                'fecha_compra'      => $fechaCompra->format('Y-m-d'),
                'fecha_vencimiento' => $fechaVence->format('Y-m-d'),
                'precio_pagado'     => $plantilla->precio,
                'estado'            => $estado,
                'created_at'        => $fechaCompra,
                'updated_at'        => $fechaCompra,
            ]);
        }
    }

    /* ========================================================
     | CITAS (60 registros distribuidos + varias ligadas a bonos)
     |========================================================*/
    protected function seedCitas(): void
    {
        $clientes      = Cliente::pluck('id')->toArray();
        $profesionales = User::where('rol', 'profesional')->pluck('id')->toArray();
        $cabinas       = Cabina::pluck('id')->toArray();
        $tratamientos  = Tratamiento::all();
        $bonosActivos  = Bono::where('estado', 'activo')->get();
        $admin         = User::where('rol', 'admin')->value('id');

        if (empty($clientes) || empty($profesionales) || empty($cabinas) || $tratamientos->isEmpty()) {
            return;
        }

        // 60 citas: pasadas, hoy, mañana y próximas 3 semanas
        $bloques = [
            [-35, 'realizada'], [-33, 'realizada'], [-31, 'realizada'], [-30, 'realizada'],
            [-28, 'realizada'], [-27, 'realizada'], [-25, 'realizada'], [-24, 'realizada'],
            [-22, 'realizada'], [-21, 'realizada'], [-20, 'realizada'], [-19, 'realizada'],
            [-18, 'realizada'], [-16, 'realizada'], [-15, 'realizada'], [-14, 'realizada'],
            [-13, 'realizada'], [-12, 'realizada'], [-11, 'realizada'], [-10, 'realizada'],
            [-9,  'realizada'], [-8,  'realizada'], [-7,  'realizada'], [-6,  'realizada'],
            [-5,  'realizada'], [-4,  'realizada'], [-3,  'realizada'], [-2,  'realizada'],
            [-1,  'realizada'], [-1,  'realizada'],
            [-14, 'cancelada'], [-9,  'cancelada'], [-4,  'cancelada'], [-2,  'cancelada'],
            [-12, 'no_show'],   [-6,  'no_show'],   [-1,  'no_show'],
            // hoy (5 citas)
            [0, 'realizada'], [0, 'confirmada'], [0, 'confirmada'], [0, 'pendiente'], [0, 'pendiente'],
            // próximos días
            [1, 'confirmada'], [1, 'confirmada'], [1, 'pendiente'],
            [2, 'confirmada'], [2, 'pendiente'],
            [3, 'confirmada'], [3, 'pendiente'],
            [4, 'pendiente'],  [5, 'pendiente'],
            [6, 'confirmada'], [7, 'pendiente'],
            [9, 'pendiente'],  [10, 'pendiente'],
            [12, 'pendiente'], [14, 'pendiente'],
            [16, 'pendiente'], [18, 'pendiente'], [21, 'pendiente'],
        ];

        $horarios = ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '14:00', '15:00', '16:00', '17:00', '18:00', '18:30'];

        foreach ($bloques as $idx => [$offset, $estado]) {
            $fecha = Carbon::today()->addDays($offset);
            $hora = $horarios[$idx % count($horarios)];
            $tratamiento = $tratamientos->random();

            $bono = null;
            if ($bonosActivos->isNotEmpty() && in_array($idx, [24, 25, 28, 38, 39, 43], true)) {
                $bono = $bonosActivos[$idx % $bonosActivos->count()];
                $clienteId = $bono->cliente_id;
            } else {
                $clienteId = $clientes[array_rand($clientes)];
            }

            $horaInicio = Carbon::parse($hora);
            $horaFin = $horaInicio->copy()->addMinutes($tratamiento->duracion_min);

            $cita = Cita::create([
                'cliente_id'     => $clienteId,
                'profesional_id' => $profesionales[$idx % count($profesionales)],
                'cabina_id'      => $cabinas[$idx % count($cabinas)],
                'bono_id'        => $bono?->id,
                'fecha'          => $fecha->format('Y-m-d'),
                'hora_inicio'    => $horaInicio->format('H:i:s'),
                'hora_fin'       => $horaFin->format('H:i:s'),
                'estado'         => $estado,
                'total'          => $tratamiento->precio,
                'notas'          => $bono ? 'Sesión vinculada al bono ' . $bono->codigo : null,
                'creado_por'     => $admin,
                'created_at'     => $fecha->copy()->setTime(8, 30),
                'updated_at'     => $fecha->copy()->setTime(8, 30),
            ]);

            CitaServicio::create([
                'cita_id'        => $cita->id,
                'tratamiento_id' => $tratamiento->id,
                'descripcion'    => $tratamiento->nombre,
                'duracion_min'   => $tratamiento->duracion_min,
                'precio'         => $tratamiento->precio,
            ]);

            if ($bono && $estado === 'realizada') {
                BonoConsumo::create([
                    'bono_id'     => $bono->id,
                    'cita_id'     => $cita->id,
                    'user_id'     => $admin,
                    'fecha'       => $fecha->format('Y-m-d'),
                    'descripcion' => 'Consumo automático cita #' . $cita->id,
                ]);
            }
        }
    }

    /* ========================================================
     | VENTAS (65 registros últimos 60 días, incl. mixtas y anuladas)
     |========================================================*/
    protected function seedVentas(): void
    {
        $clientes     = Cliente::pluck('id')->toArray();
        $usuarios     = User::pluck('id')->toArray();
        $profes       = User::where('rol', 'profesional')->pluck('id')->toArray();
        $tratamientos = Tratamiento::all();
        $productos    = Producto::all();
        if (empty($clientes) || empty($usuarios) || $tratamientos->isEmpty()) return;

        $metodos = ['efectivo', 'tarjeta', 'transferencia', 'efectivo', 'tarjeta', 'transferencia', 'mixto'];
        $consec = 1;

        $ventasACrear = [
            // hoy (5 ventas)
            0, 0, 0, 0, 0,
            // ayer y anteayer
            -1, -1, -1, -2, -2, -2,
            // últimos 7 días
            -3, -3, -4, -4, -5, -5, -6, -6, -7, -7,
            // últimas 2 semanas
            -8, -9, -9, -10, -11, -11, -12, -13, -13, -14,
            // últimas 4 semanas
            -15, -16, -17, -18, -19, -20, -21, -22, -23, -24, -25, -26, -27, -28,
            // últimas 8 semanas
            -30, -32, -34, -36, -38, -40, -42, -44, -46, -48, -50, -52, -54, -55, -56, -57, -58, -59, -60, -60,
        ];

        foreach ($ventasACrear as $idx => $offset) {
            $fecha = Carbon::today()->addDays($offset)
                ->setTime(random_int(9, 19), random_int(0, 59));

            $numItems = random_int(1, 3);
            $items = [];
            $subtotal = 0;

            for ($i = 0; $i < $numItems; $i++) {
                if (random_int(0, 100) < 62 && $tratamientos->isNotEmpty()) {
                    $t = $tratamientos->random();
                    $cant = 1;
                    $precio = (float) $t->precio;
                    $items[] = [
                        'tipo'            => 'servicio',
                        'referencia_id'   => $t->id,
                        'profesional_id'  => $profes ? $profes[array_rand($profes)] : null,
                        'descripcion'     => $t->nombre,
                        'cantidad'        => $cant,
                        'precio_unitario' => $precio,
                        'descuento'       => 0,
                        'subtotal'        => $cant * $precio,
                    ];
                    $subtotal += $cant * $precio;
                } elseif ($productos->isNotEmpty()) {
                    $p = $productos->random();
                    $cant = random_int(1, 2);
                    $precio = (float) $p->precio_venta;
                    $items[] = [
                        'tipo'            => 'producto',
                        'referencia_id'   => $p->id,
                        'profesional_id'  => null,
                        'descripcion'     => $p->nombre,
                        'cantidad'        => $cant,
                        'precio_unitario' => $precio,
                        'descuento'       => 0,
                        'subtotal'        => $cant * $precio,
                    ];
                    $subtotal += $cant * $precio;
                }
            }

            $descuento = ($idx % 7 === 0 && $subtotal > 200) ? 20.00 : 0.00;
            $base = max(0.0, $subtotal - $descuento);
            $impuestoIncluido = true; // Bolivia: IVA 13% incluido en precio
            $impuesto = $impuestoIncluido ? 0.00 : round($base * 0.13, 2);
            $total = round($base + $impuesto, 2);

            $metodo = $metodos[$idx % count($metodos)];
            $estado = in_array($idx, [18, 42], true) ? 'anulada' : 'pagada';

            $venta = Venta::create([
                'numero'      => 'V-' . $fecha->format('Ym') . '-' . str_pad((string) $consec, 4, '0', STR_PAD_LEFT),
                'cliente_id'  => $clientes[array_rand($clientes)],
                'user_id'     => $usuarios[array_rand($usuarios)],
                'fecha'       => $fecha,
                'subtotal'    => $subtotal,
                'descuento'   => $descuento,
                'impuesto'    => $impuesto,
                'total'       => $total,
                'metodo_pago' => $metodo,
                'estado'      => $estado,
                'notas'       => $estado === 'anulada' ? 'Anulada por error de digitación (prueba)' : null,
                'created_at'  => $fecha,
                'updated_at'  => $fecha,
            ]);
            $consec++;

            foreach ($items as $itm) {
                $itm['venta_id'] = $venta->id;
                VentaItem::create($itm);
            }

            if ($metodo === 'mixto' && $total > 0) {
                $mitad = round($total / 2, 2);
                $resto = round($total - $mitad, 2);
                VentaPago::create([
                    'venta_id'   => $venta->id,
                    'metodo'     => 'efectivo',
                    'monto'      => $mitad,
                    'referencia' => null,
                ]);
                VentaPago::create([
                    'venta_id'   => $venta->id,
                    'metodo'     => 'transferencia',
                    'monto'      => $resto,
                    'referencia' => 'QR-BNB-' . random_int(100000, 999999),
                ]);
            } else {
                VentaPago::create([
                    'venta_id'   => $venta->id,
                    'metodo'     => $metodo,
                    'monto'      => $total,
                    'referencia' => $metodo === 'transferencia' ? 'QR-BCP-' . random_int(100000, 999999) : null,
                ]);
            }
        }
    }

    /* ========================================================
     | MOVIMIENTOS DE STOCK
     |========================================================*/
    protected function seedMovimientosStock(): void
    {
        $productos = Producto::all();
        $userId = User::where('rol', 'admin')->value('id');
        if ($productos->isEmpty()) return;

        foreach ($productos as $p) {
            $inicial = $p->stock_actual + random_int(8, 18);
            $fechaEntrada = Carbon::today()->subDays(random_int(45, 60));
            MovimientoStock::create([
                'producto_id'    => $p->id,
                'tipo'           => 'entrada',
                'cantidad'       => $inicial,
                'stock_anterior' => 0,
                'stock_nuevo'    => $inicial,
                'motivo'         => 'Compra inicial a proveedor',
                'user_id'        => $userId,
                'created_at'     => $fechaEntrada,
                'updated_at'     => $fechaEntrada,
            ]);

            $salida = $inicial - $p->stock_actual;
            if ($salida > 0) {
                $fechaSalida = Carbon::today()->subDays(random_int(3, 30));
                MovimientoStock::create([
                    'producto_id'    => $p->id,
                    'tipo'           => 'salida',
                    'cantidad'       => $salida,
                    'stock_anterior' => $inicial,
                    'stock_nuevo'    => $p->stock_actual,
                    'motivo'         => 'Consumo en cabina y ventas mostrador',
                    'user_id'        => $userId,
                    'created_at'     => $fechaSalida,
                    'updated_at'     => $fechaSalida,
                ]);
            }
        }
    }
}
