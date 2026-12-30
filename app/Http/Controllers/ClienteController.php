<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->get('q'));
        $esProf = auth()->user()?->rol === 'profesional';

        $query = Cliente::buscar($q);
        if ($esProf) {
            $profId = auth()->id();
            $query->whereHas('citas', fn ($qc) => $qc->where('profesional_id', $profId))
                ->withCount([
                    'citas' => fn ($qc) => $qc->where('profesional_id', $profId),
                ]);
        } else {
            $query->withCount(['citas', 'ventas']);
        }

        $clientes = $query->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();
        return view('clientes.index', compact('clientes', 'q'));
    }

    public function create(Request $request): View
    {
        $volverA = $this->resolverVolverA($request->input('volver_a'));

        return view('clientes.form', [
            'cliente' => new Cliente(['activo' => true]),
            'volverA' => $volverA,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cliente = Cliente::create($this->validar($request));
        $volverA = $this->resolverVolverA($request->input('volver_a'));

        if ($volverA === 'citas.create') {
            return redirect()->route('citas.create', ['cliente_id' => $cliente->id])
                ->with('success', 'Cliente registrado. Ya puedes continuar agendando la cita.');
        }

        if ($volverA !== null) {
            return redirect()->route($volverA)->with('success', 'Cliente registrado.');
        }

        return redirect()->route('clientes.index')->with('success', 'Cliente registrado.');
    }

    protected function resolverVolverA(?string $ruta): ?string
    {
        $permitidas = ['citas.index', 'citas.lista', 'citas.create'];
        if (! in_array($ruta, $permitidas, true)) {
            return null;
        }
        if ($ruta === 'citas.create' && ! auth()->user()?->tieneRol(['admin', 'recepcionista', 'profesional'])) {
            return 'citas.index';
        }
        return $ruta;
    }

    public function show(Cliente $cliente): View
    {
        $esProf = auth()->user()?->rol === 'profesional';
        if ($esProf) {
            $profId = auth()->id();
            $esSuCliente = $cliente->citas()->where('profesional_id', $profId)->exists();
            if (! $esSuCliente) {
                abort(403, 'Solo puedes ver las fichas de tus propios clientes asignados.');
            }
            $cliente->load([
                'citas' => fn ($qc) => $qc->where('profesional_id', $profId)->orderByDesc('fecha')->orderByDesc('hora_inicio'),
                'citas.servicios',
                'citas.profesional',
                'citas.productosUsados.producto',
                'historiales.user',
                'historiales.cita',
                'historiales.citaProxima',
                'planesSesiones.registros',
                'planesSesiones.pagos.venta:id,estado',
            ]);
        } else {
            $cliente->load([
                'citas.servicios',
                'citas.profesional',
                'citas.productosUsados.producto',
                'ventas',
                'historiales.user',
                'historiales.cita',
                'historiales.citaProxima',
                'planesSesiones.registros',
                'planesSesiones.pagos.venta:id,estado',
            ]);
        }
        return view('clientes.show', compact('cliente'));
    }

    public function edit(Cliente $cliente): View
    {
        return view('clientes.form', compact('cliente'));
    }

    public function update(Request $request, Cliente $cliente): RedirectResponse
    {
        $cliente->update($this->validar($request));
        return redirect()->route('clientes.show', $cliente)->with('success', 'Cliente actualizado.');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        try {
            $cliente->delete();
            return redirect()->route('clientes.index')->with('success', 'Cliente eliminado.');
        } catch (\Throwable $e) {
            return redirect()->route('clientes.index')->with('error', 'No se puede eliminar: tiene historial.');
        }
    }

    protected function validar(Request $request): array
    {
        return $request->validate([
            'nombre'           => 'required|string|max:100',
            'apellido'         => 'required|string|max:100',
            'email'            => 'nullable|email|max:191',
            'telefono'         => 'nullable|string|max:30',
            'fecha_nacimiento' => 'nullable|date',
            'genero'           => 'nullable|in:F,M,O',
            'direccion'        => 'nullable|string|max:191',
            'ciudad'           => 'nullable|string|max:100',
            'documento'        => 'nullable|string|max:50',
            'alergias'         => 'nullable|string',
            'notas'            => 'nullable|string',
            'como_nos_conocio' => 'nullable|string|max:100',
            'acepta_marketing' => 'nullable|boolean',
            'activo'           => 'nullable|boolean',
        ], [
            'apellido.required' => 'El apellido es obligatorio.',
        ]) + [
            'acepta_marketing' => $request->boolean('acepta_marketing'),
            'activo'           => $request->boolean('activo', true),
        ];
    }
}
