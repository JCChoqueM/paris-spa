<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Cliente;
use App\Models\ClienteHistorial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ClienteHistorialController extends Controller
{
    public function store(Request $request, Cliente $cliente): RedirectResponse
    {
        $this->autorizarCliente($cliente);
        $datos = $this->validar($request, $cliente);
        $datos['cliente_id'] = $cliente->id;
        $datos['user_id'] = auth()->id();

        ClienteHistorial::create($datos);

        return redirect()->to(route('clientes.show', $cliente) . '#historial-clinico')
            ->with('success', 'Registro clínico guardado correctamente.');
    }

    public function update(Request $request, Cliente $cliente, ClienteHistorial $historial): RedirectResponse
    {
        $this->autorizarCliente($cliente);
        if ((int) $historial->cliente_id !== (int) $cliente->id) {
            abort(404);
        }

        $datos = $this->validar($request, $cliente);
        $historial->update($datos);

        return redirect()->to(route('clientes.show', $cliente) . '#historial-clinico')
            ->with('success', 'Registro clínico actualizado.');
    }

    public function destroy(Cliente $cliente, ClienteHistorial $historial): RedirectResponse
    {
        if ((int) $historial->cliente_id !== (int) $cliente->id) {
            abort(404);
        }

        $historial->delete();

        return redirect()->to(route('clientes.show', $cliente) . '#historial-clinico')
            ->with('success', 'Registro clínico eliminado.');
    }

    protected function autorizarCliente(Cliente $cliente): void
    {
        $user = auth()->user();
        if ($user && $user->rol === 'profesional') {
            $esSuCliente = $cliente->citas()->where('profesional_id', $user->id)->exists();
            if (! $esSuCliente) {
                abort(403, 'Solo puedes registrar historial clínico de tus propios clientes asignados.');
            }
        }
    }

    protected function validar(Request $request, Cliente $cliente): array
    {
        $datos = $request->validate([
            'fecha'                     => 'required|date',
            'cita_id'                   => 'nullable|exists:citas,id',
            'motivo_consulta'           => 'nullable|string|max:255',
            'diagnostico_observaciones' => 'nullable|string',
            'tratamiento_realizado'     => 'nullable|string',
            'productos_recomendados'    => 'nullable|string',
            'proximo_encuentro_fecha'   => 'nullable|date',
            'proximo_encuentro_plan'    => 'nullable|string',
            'cita_proxima_id'           => 'nullable|exists:citas,id',
        ]);

        if (! empty($datos['cita_id'])) {
            $citaPertenece = Cita::whereKey($datos['cita_id'])->where('cliente_id', $cliente->id)->exists();
            if (! $citaPertenece) {
                throw ValidationException::withMessages(['cita_id' => 'La cita seleccionada no pertenece a este cliente.']);
            }
        }

        if (! empty($datos['cita_proxima_id'])) {
            $proxPertenece = Cita::whereKey($datos['cita_proxima_id'])->where('cliente_id', $cliente->id)->exists();
            if (! $proxPertenece) {
                throw ValidationException::withMessages(['cita_proxima_id' => 'La cita futura seleccionada no pertenece a este cliente.']);
            }
        }

        $tieneContenido = collect([
            $datos['motivo_consulta'] ?? null,
            $datos['diagnostico_observaciones'] ?? null,
            $datos['tratamiento_realizado'] ?? null,
            $datos['productos_recomendados'] ?? null,
            $datos['proximo_encuentro_fecha'] ?? null,
            $datos['proximo_encuentro_plan'] ?? null,
        ])->contains(fn ($v) => trim((string) $v) !== '');

        if (! $tieneContenido) {
            throw ValidationException::withMessages([
                'diagnostico_observaciones' => 'Completa al menos un campo clínico o la planificación del siguiente encuentro.',
            ]);
        }

        return $datos;
    }
}
