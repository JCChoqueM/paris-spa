<?php

namespace App\Http\Controllers;

use App\Models\Cabina;
use App\Models\CategoriaProducto;
use App\Models\CategoriaTratamiento;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Tratamiento;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EstadoController extends Controller
{
    /**
     * Whitelist de recursos con toggle rápido de activo/inactivo.
     * Formato: slug => [modelo, rolesPermitidos, esFemenino, etiqueta]
     */
    private const RECURSOS = [
        'clientes'                => [Cliente::class, ['admin', 'recepcionista', 'cajero'], false, 'Cliente'],
        'tratamientos'            => [Tratamiento::class, ['admin'], false, 'Tratamiento'],
        'categorias-tratamientos' => [CategoriaTratamiento::class, ['admin'], true, 'Categoría'],
        'productos'               => [Producto::class, ['admin'], false, 'Producto'],
        'categorias-productos'    => [CategoriaProducto::class, ['admin'], true, 'Categoría'],
        'proveedores'             => [Proveedor::class, ['admin'], false, 'Proveedor'],
        'empleados'               => [User::class, ['admin'], false, 'Empleado'],
        'usuarios'                => [User::class, ['admin'], false, 'Usuario'],
        'sucursales'              => [Cabina::class, ['admin'], true, 'Sucursal'],
    ];

    public function toggle(Request $request, string $recurso, int $id): JsonResponse|RedirectResponse
    {
        abort_unless(isset(self::RECURSOS[$recurso]), 404);

        [$modelClass, $roles, $femenino, $etiqueta] = self::RECURSOS[$recurso];
        $user = $request->user();
        abort_unless($user && $user->tieneRol($roles), 403, 'No tienes permiso para cambiar este estado.');

        $registro = $modelClass::findOrFail($id);

        if ($modelClass === User::class && (int) $registro->id === (int) $user->id && $registro->activo) {
            $msg = 'No puedes desactivar tu propia cuenta.';
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $nuevoEstado = ! (bool) $registro->activo;
        $registro->activo = $nuevoEstado;
        $registro->save();

        $label = $femenino
            ? ($nuevoEstado ? 'Activa' : 'Inactiva')
            : ($nuevoEstado ? 'Activo' : 'Inactivo');

        $accion = $femenino
            ? ($nuevoEstado ? 'activada' : 'desactivada')
            : ($nuevoEstado ? 'activado' : 'desactivado');

        $nombre = $registro->nombre_completo ?? $registro->nombre ?? $registro->name ?? '';
        $message = trim("{$etiqueta}" . ($nombre !== '' ? " «{$nombre}»" : '') . " {$accion}.");

        if ($request->expectsJson()) {
            return response()->json([
                'ok'      => true,
                'activo'  => $nuevoEstado,
                'label'   => $label,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
