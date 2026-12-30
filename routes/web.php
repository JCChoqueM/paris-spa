<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CabinaController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CategoriaProductoController;
use App\Http\Controllers\CategoriaTratamientoController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ClienteHistorialController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\EstadoController;
use App\Http\Controllers\PlanSesionController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ResumenController;
use App\Http\Controllers\SistemaController;
use App\Http\Controllers\TratamientoController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('citas.index') : redirect()->route('login');
});

// Auth
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
});
Route::post('logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Zona autenticada (todos los roles: admin, recepcionista, cajero, profesional)
Route::middleware('auth')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('resumen', [ResumenController::class, 'index'])->name('resumen.index');

    /* ======= Lectura y operación básica (todos los roles) ======= */
    Route::get('clientes', [ClienteController::class, 'index'])->name('clientes.index');
    Route::resource('clientes', ClienteController::class)->only(['create', 'store']);
    Route::get('citas/lista', [CitaController::class, 'lista'])->name('citas.lista');
    Route::get('citas', [CitaController::class, 'index'])->name('citas.index');
    Route::get('tratamientos', [TratamientoController::class, 'index'])->name('tratamientos.index');
    Route::get('productos', [ProductoController::class, 'index'])->name('productos.index');
    Route::get('planes', [PlanSesionController::class, 'index'])->name('planes.index');

    Route::resource('citas', CitaController::class)->only(['create', 'store']); // cajero: solo "sin cita"
    Route::get('caja', [CajaController::class, 'index'])->name('caja.index');
    Route::post('caja/cerrar', [CajaController::class, 'cerrar'])->name('caja.cerrar');
    Route::post('caja/{cierre}/confirmar', [CajaController::class, 'confirmar'])->middleware('role:admin')->name('caja.confirmar');
    Route::post('estado/{recurso}/{id}', [EstadoController::class, 'toggle'])->whereNumber('id')->name('estado.toggle');

    /* ======= Agenda, estados, productos usados e historial clínico (admin, recepcionista, profesional) ======= */
    Route::middleware('role:admin,recepcionista,profesional')->group(function () {
        Route::post('citas/{cita}/reprogramar', [CitaController::class, 'reprogramar'])->name('citas.reprogramar');
        Route::resource('citas', CitaController::class)->only(['edit', 'update']);
        Route::post('citas/{cita}/estado', [CitaController::class, 'cambiarEstado'])->name('citas.estado');
        Route::post('citas/{cita}/productos', [CitaController::class, 'agregarProducto'])->name('citas.productos.store');
        Route::delete('citas/{cita}/productos/{citaProducto}', [CitaController::class, 'quitarProducto'])->name('citas.productos.destroy');

        Route::post('clientes/{cliente}/historial', [ClienteHistorialController::class, 'store'])->name('clientes.historial.store');
        Route::put('clientes/{cliente}/historial/{historial}', [ClienteHistorialController::class, 'update'])->name('clientes.historial.update');

        Route::post('planes/{plan}/sesiones', [PlanSesionController::class, 'registrarSesion'])->name('planes.sesiones.store');
        Route::delete('planes/{plan}/sesiones/{registro}', [PlanSesionController::class, 'quitarSesion'])->name('planes.sesiones.destroy');
    });

    /* ======= Atención al cliente y caja (admin, recepcionista, cajero) ======= */
    Route::middleware('role:admin,recepcionista,cajero')->group(function () {
        Route::resource('clientes', ClienteController::class)->only(['edit', 'update']);
    });

    /* ======= Planes de sesiones (crear y cobrar) y Punto de Venta (todos los roles) ======= */
    Route::middleware('role:admin,recepcionista,cajero,profesional')->group(function () {
        Route::get('planes/create', [PlanSesionController::class, 'create'])->name('planes.create');
        Route::post('planes', [PlanSesionController::class, 'store'])->name('planes.store');
        Route::post('planes/{plan}/abonos', [PlanSesionController::class, 'registrarAbono'])->name('planes.abonos.store');
        Route::get('ventas/tpv', [VentaController::class, 'tpv'])->name('ventas.tpv');
        Route::resource('ventas', VentaController::class)->only(['index', 'store', 'show']);
    });

    /* ======= Administración, catálogos, inventario, equipo y reportes (sólo admin) ======= */
    Route::middleware('role:admin')->group(function () {
        // Eliminaciones sensibles y anulación de ventas
        Route::delete('clientes/{cliente}/historial/{historial}', [ClienteHistorialController::class, 'destroy'])->name('clientes.historial.destroy');
        Route::delete('clientes/{cliente}', [ClienteController::class, 'destroy'])->name('clientes.destroy');
        Route::delete('citas/{cita}', [CitaController::class, 'destroy'])->name('citas.destroy');
        Route::post('ventas/{venta}/anular', [VentaController::class, 'anular'])->name('ventas.anular');
        Route::post('planes/{plan}/estado', [PlanSesionController::class, 'cambiarEstado'])->name('planes.estado');

        // Catálogos (escritura)
        Route::resource('categorias-tratamientos', CategoriaTratamientoController::class)->except(['show', 'create', 'edit']);
        Route::resource('tratamientos', TratamientoController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);

        Route::resource('categorias-productos', CategoriaProductoController::class)->except(['show', 'create', 'edit']);
        Route::get('productos/{producto}/movimientos', [ProductoController::class, 'movimientos'])->name('productos.movimientos');
        Route::post('productos/{producto}/stock', [ProductoController::class, 'moverStock'])->name('productos.stock');
        Route::post('productos/{producto}/traspasar', [ProductoController::class, 'traspasar'])->name('productos.traspasar');
        Route::resource('productos', ProductoController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);

        // Proveedores y equipo
        Route::resource('proveedores', ProveedorController::class);
        Route::resource('empleados', EmpleadoController::class);
        Route::resource('sucursales', CabinaController::class)
            ->except(['show', 'create', 'edit'])
            ->parameters(['sucursales' => 'cabina']);

        // Reportes
        Route::get('reportes/ventas', [ReporteController::class, 'ventas'])->name('reportes.ventas');
        Route::get('reportes/indicadores', [ReporteController::class, 'indicadores'])->name('reportes.indicadores');

        // Sistema
        Route::get('configuracion', [ConfiguracionController::class, 'edit'])->name('configuracion.edit');
        Route::post('configuracion', [ConfiguracionController::class, 'update'])->name('configuracion.update');

        Route::resource('usuarios', UsuarioController::class);

        Route::prefix('sistema')->name('sistema.')->group(function () {
            Route::get('backup',                       [SistemaController::class, 'backup'])->name('backup');
            Route::post('backup/crear',                [SistemaController::class, 'crearBackup'])->name('backup.crear');
            Route::get('backup/descargar/{nombre}',    [SistemaController::class, 'descargarBackup'])->name('backup.descargar');
            Route::post('backup/eliminar',             [SistemaController::class, 'eliminarBackup'])->name('backup.eliminar');
            Route::post('backup/restaurar',            [SistemaController::class, 'restaurarBackup'])->name('backup.restaurar');
            Route::post('reset',                       [SistemaController::class, 'resetSistema'])->name('reset');
        });
    });

    /* ======= Rutas de detalle (al final para no sombrear /create) ======= */
    Route::get('clientes/{cliente}', [ClienteController::class, 'show'])->name('clientes.show');
    Route::get('citas/{cita}', [CitaController::class, 'show'])->name('citas.show');
    Route::get('tratamientos/{tratamiento}', [TratamientoController::class, 'show'])->name('tratamientos.show');
    Route::get('productos/{producto}', [ProductoController::class, 'show'])->name('productos.show');
    Route::get('planes/{plan}', [PlanSesionController::class, 'show'])->name('planes.show');
});
