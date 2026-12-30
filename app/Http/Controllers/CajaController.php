<?php
namespace App\Http\Controllers;
use App\Models\{Cabina, User, Venta};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class CajaController extends Controller
{
    private function pendientes($cabina)
    {
        return Venta::with(['user', 'pagos'])->where('estado', 'pagada')->whereNull('cierre_caja_id')->where('cabina_id', $cabina);
    }
    private function efectivo($ventas): float
    {
        return round($ventas->sum(fn ($v) => $v->metodo_pago === 'mixto'
            ? $v->pagos->where('metodo', 'efectivo')->sum('monto')
            : ($v->metodo_pago === 'efectivo' ? $v->total : 0)), 2);
    }
    public function index(Request $r)
    {
        $sucursales = Cabina::orderBy('nombre')->get();
        $cabina = $r->has('cabina_id') ? ($r->integer('cabina_id') ?: null) : $sucursales->first()?->id;
        $ventas = $this->pendientes($cabina)->get();
        $porPersona = $ventas->groupBy('user_id')->map(fn ($g) => [
            'nombre' => $g->first()->user?->name ?? '—',
            'efectivo' => $this->efectivo($g),
            'otros' => round($g->sum('total') - $this->efectivo($g), 2),
        ]);
        $cierres = DB::table('cierres_caja')->where('cabina_id', $cabina)->orderByDesc('id')->limit(30)->get();
        return view('caja.index', ['sucursales' => $sucursales, 'cabina' => $cabina, 'porPersona' => $porPersona,
            'esperado' => $this->efectivo($ventas), 'cierres' => $cierres,
            'anuladas' => Venta::with('pagos')->where('estado', 'anulada')->whereIn('cierre_caja_id', $cierres->pluck('id'))->get()
                ->groupBy('cierre_caja_id')->map(fn ($g) => $this->efectivo($g)), 'nombres' => User::pluck('name', 'id')]);
    }
    public function cerrar(Request $r)
    {
        $d = $r->validate(['cabina_id' => 'nullable|exists:cabinas,id', 'contado' => 'required|numeric|min:0', 'nota' => 'nullable|string|max:255']);
        $cabina = $d['cabina_id'] ?? null;
        $ok = DB::transaction(function () use ($d, $cabina) {
            $ventas = $this->pendientes($cabina)->lockForUpdate()->get();
            if ($ventas->isEmpty()) return false;
            $id = DB::table('cierres_caja')->insertGetId(['cabina_id' => $cabina, 'user_id' => auth()->id(),
                'esperado' => $this->efectivo($ventas), 'contado' => $d['contado'], 'nota' => $d['nota'] ?? null,
                'created_at' => now(), 'updated_at' => now()]);
            Venta::whereIn('id', $ventas->pluck('id'))->update(['cierre_caja_id' => $id]);
            return true;
        });
        return back()->with($ok ? 'success' : 'error', $ok ? 'Cierre registrado.' : 'No hay ventas pendientes de cierre.');
    }
    public function confirmar(Request $r, int $cierre)
    {
        $d = $r->validate(['recibido' => 'required|numeric|min:0']);
        DB::table('cierres_caja')->where('id', $cierre)->whereNull('recibido')
            ->update(['recibido' => $d['recibido'], 'confirmado_por' => auth()->id(), 'updated_at' => now()]);
        return back()->with('success', 'Entrega confirmada.');
    }
}
