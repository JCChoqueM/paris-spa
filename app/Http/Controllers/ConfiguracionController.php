<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionEmpresa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ConfiguracionController extends Controller
{
    public function edit(): View
    {
        $configuracion = ConfiguracionEmpresa::obtener();
        return view('configuracion.edit', compact('configuracion'));
    }

    public function update(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre_empresa'      => ['required', 'string', 'max:191'],
            'razon_social'        => ['nullable', 'string', 'max:191'],
            'nit_rfc'             => ['nullable', 'string', 'max:50'],
            'telefono'            => ['nullable', 'string', 'max:30'],
            'email'               => ['nullable', 'email', 'max:191'],
            'sitio_web'           => ['nullable', 'string', 'max:191'],
            'direccion'           => ['nullable', 'string', 'max:191'],
            'ciudad'              => ['nullable', 'string', 'max:100'],
            'pais'                => ['nullable', 'string', 'max:100'],
            'simbolo_moneda'      => ['required', 'string', 'max:5'],
            'codigo_moneda'       => ['required', 'string', 'max:5'],
            'formato_moneda'      => ['required', 'in:symbol_amount,amount_symbol'],
            'impuesto_porcentaje' => ['required', 'numeric', 'min:0', 'max:100'],
            'nombre_impuesto'     => ['required', 'string', 'max:30'],
            'impuesto_incluido'   => ['nullable', 'boolean'],
            'zona_horaria'        => ['required', 'string', 'max:50'],
            'color_primario'      => ['required', 'string', 'max:10'],
            'color_secundario'    => ['required', 'string', 'max:10'],
            'sin_horario'         => ['nullable', 'boolean'],
            'hora_apertura'       => ['nullable', 'required_unless:sin_horario,1', 'date_format:H:i'],
            'hora_cierre'         => ['nullable', 'required_unless:sin_horario,1', 'date_format:H:i'],
            'dias_laborales'      => ['nullable', 'array'],
            'dias_laborales.*'    => ['in:lun,mar,mie,jue,vie,sab,dom'],
            'metodos_pago'        => ['required', 'array', 'min:1'],
            'metodos_pago.*'      => ['distinct', 'in:efectivo,qr,tarjeta,transferencia,otro'],
            'mensaje_recibo'      => ['nullable', 'string', 'max:500'],
            'terminos_condiciones' => ['nullable', 'string'],
            'logo'                => ['nullable', 'image', 'mimes:jpg,jpeg,png,svg,webp', 'max:2048'],
            'eliminar_logo'       => ['nullable', 'boolean'],
        ], [
            'metodos_pago.required' => 'Debes activar al menos un método de pago.',
            'metodos_pago.min'      => 'Debes activar al menos un método de pago.',
        ]);

        $configuracion = ConfiguracionEmpresa::obtener();
        $datos['metodos_pago'] = array_values(array_intersect(
            array_keys(ConfiguracionEmpresa::METODOS_PAGO_CATALOGO),
            $datos['metodos_pago']
        ));

        $datos['impuesto_incluido'] = $request->boolean('impuesto_incluido');
        if ($request->boolean('sin_horario')) {
            $datos['hora_apertura'] = null;
            $datos['hora_cierre'] = null;
        }
        unset($datos['sin_horario']);

        if ($request->boolean('eliminar_logo') && $configuracion->logo) {
            Storage::disk('public')->delete($configuracion->logo);
            $datos['logo'] = null;
        } elseif ($request->hasFile('logo')) {
            if ($configuracion->logo) {
                Storage::disk('public')->delete($configuracion->logo);
            }
            $datos['logo'] = $request->file('logo')->store('logos', 'public');
        } else {
            unset($datos['logo']);
        }
        unset($datos['eliminar_logo']);

        $configuracion->update($datos);

        return redirect()
            ->route('configuracion.edit')
            ->with('success', 'Configuración actualizada correctamente.');
    }
}
