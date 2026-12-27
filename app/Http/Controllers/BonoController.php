<?php

namespace App\Http\Controllers;

use App\Models\Bono;
use App\Models\BonoConsumo;
use App\Models\BonoPlantilla;
use App\Models\Cita;
use App\Models\Cliente;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BonoController extends Controller
{
    public function index(Request $request): View
    {
        $estado = $request->get('estado');
        $bonos = Bono::with(['cliente', 'plantilla'])
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->orderByDesc('fecha_compra')
            ->paginate(20)->withQueryString();
        return view('bonos.index', compact('bonos', 'estado'));
    }

    public function create(): View
    {
        return view('bonos.form', [
            'bono'       => new Bono(['fecha_compra' => now()->format('Y-m-d'), 'estado' => 'activo']),
            'clientes'   => Cliente::where('activo', true)->orderBy('nombre')->get(),
            'plantillas' => BonoPlantilla::activas()->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'cliente_id'    => 'required|exists:clientes,id',
            'plantilla_id'  => 'required|exists:bonos_plantillas,id',
            'fecha_compra'  => 'required|date',
            'precio_pagado' => 'required|numeric|min:0',
            'notas'         => 'nullable|string',
        ]);

        $plantilla = BonoPlantilla::findOrFail($datos['plantilla_id']);
        Bono::create([
            'codigo'            => 'BNO-' . strtoupper(Str::random(6)),
            'cliente_id'        => $datos['cliente_id'],
            'plantilla_id'      => $plantilla->id,
            'nombre'            => $plantilla->nombre,
            'sesiones_total'    => $plantilla->sesiones_total,
            'sesiones_usadas'   => 0,
            'fecha_compra'      => $datos['fecha_compra'],
            'fecha_vencimiento' => Carbon::parse($datos['fecha_compra'])->addDays($plantilla->validez_dias),
            'precio_pagado'     => $datos['precio_pagado'],
            'estado'            => 'activo',
            'notas'             => $datos['notas'] ?? null,
        ]);

        return redirect()->route('bonos.index')->with('success', 'Bono vendido y registrado.');
    }

    public function show(Bono $bono): View
    {
        $bono->load(['cliente', 'plantilla', 'consumos.user', 'consumos.cita.servicios']);

        $citasCliente = Cita::with('servicios')
            ->where('cliente_id', $bono->cliente_id)
            ->whereDoesntHave('bonoConsumo')
            ->whereNotIn('estado', ['cancelada', 'no_show'])
            ->orderByDesc('fecha')
            ->orderByDesc('hora_inicio')
            ->limit(40)
            ->get();

        return view('bonos.show', compact('bono', 'citasCliente'));
    }

    public function consumir(Request $request, Bono $bono): RedirectResponse
    {
        $datos = $request->validate([
            'descripcion' => 'nullable|string|max:191',
            'fecha'       => 'required|date',
            'cita_id'     => 'nullable|exists:citas,id',
        ]);

        $resultado = DB::transaction(function () use ($bono, $datos) {
            $bono = Bono::whereKey($bono->id)->lockForUpdate()->firstOrFail();

            if ($bono->estado === 'cancelado') {
                return ['error' => 'Este bono está cancelado y no admite nuevos consumos.'];
            }

            if ($bono->esta_vencido) {
                $bono->actualizarEstado();
                return ['error' => 'Este bono venció el ' . $bono->fecha_vencimiento->format('d/m/Y') . ' y no admite nuevos consumos.'];
            }

            if ($bono->estado !== 'activo') {
                return ['error' => 'Este bono está ' . $bono->estado . ' y no admite nuevos consumos.'];
            }

            if ($bono->sesiones_restantes <= 0) {
                return ['error' => 'Este bono ya no tiene sesiones disponibles.'];
            }

            $cita = null;
            if (! empty($datos['cita_id'])) {
                $cita = Cita::whereKey($datos['cita_id'])->lockForUpdate()->first();
                if (! $cita || (int) $cita->cliente_id !== (int) $bono->cliente_id) {
                    return ['error' => 'La cita seleccionada no pertenece a este cliente.'];
                }
                if (BonoConsumo::where('cita_id', $cita->id)->exists()) {
                    return ['error' => 'Esta cita ya tiene un consumo de bono vinculado.'];
                }
            }

            $descripcion = trim((string) ($datos['descripcion'] ?? ''))
                ?: ($cita ? 'Cita #' . $cita->id . ' · ' . $cita->fecha->format('d/m/Y') : 'Sesión consumida');

            BonoConsumo::create([
                'bono_id'     => $bono->id,
                'cita_id'     => $cita?->id,
                'user_id'     => auth()->id(),
                'fecha'       => $datos['fecha'],
                'descripcion' => $descripcion,
            ]);

            if ($cita && ! $cita->bono_id) {
                $cita->update(['bono_id' => $bono->id]);
            }

            $bono->increment('sesiones_usadas');
            $bono->refresh();
            $bono->actualizarEstado();

            return ['ok' => 'Sesión registrada correctamente.' . ($cita ? ' Vinculada a la cita #' . $cita->id . '.' : '')];
        });

        if (isset($resultado['error'])) {
            return back()->with('error', $resultado['error']);
        }

        return back()->with('success', $resultado['ok']);
    }

    public function destroy(Bono $bono): RedirectResponse
    {
        $bono->delete();
        return redirect()->route('bonos.index')->with('success', 'Bono eliminado.');
    }
}
