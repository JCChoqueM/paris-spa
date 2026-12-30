<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cita extends Model
{
    protected $fillable = [
        'cliente_id', 'profesional_id', 'cabina_id', 'fecha',
        'hora_inicio', 'hora_fin', 'estado', 'total', 'notas', 'creado_por', 'sin_cita',
    ];

    protected $casts = [
        'fecha' => 'date',
        'total' => 'decimal:2',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function profesional()
    {
        return $this->belongsTo(User::class, 'profesional_id');
    }

    public function cabina()
    {
        return $this->belongsTo(Cabina::class);
    }

    public function servicios()
    {
        return $this->hasMany(CitaServicio::class);
    }

    public function productosUsados()
    {
        return $this->hasMany(CitaProducto::class)->orderByDesc('id');
    }

    public function historiales()
    {
        return $this->hasMany(ClienteHistorial::class)->orderByDesc('fecha')->orderByDesc('id');
    }

    public function creadaPor()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function reprogramaciones()
    {
        return $this->hasMany(CitaReprogramacion::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function ventas()
    {
        return $this->hasMany(Venta::class);
    }

    public function ventaActiva()
    {
        return $this->hasOne(Venta::class)
            ->where('ventas.estado', '!=', 'anulada')
            ->orderByDesc('ventas.id');
    }

    public function planSesionesRegistros()
    {
        return $this->hasMany(PlanSesionRegistro::class, 'cita_id');
    }

    public function getEstadoBadgeAttribute(): string
    {
        return match ($this->estado) {
            'pendiente'  => 'warning',
            'confirmada' => 'info',
            'realizada'  => 'success',
            'cancelada'  => 'danger',
            'no_show'    => 'noshow',
            default      => '',
        };
    }

    public function getEstadoLabelAttribute(): string
    {
        return match ($this->estado) {
            'pendiente'  => 'Pendiente',
            'confirmada' => 'Confirmada',
            'realizada'  => 'Asistido',
            'cancelada'  => 'Cancelada',
            'no_show'    => 'No asistió',
            default      => ucfirst((string) $this->estado),
        };
    }

    public function getEtiquetasAttribute(): string
    {
        $h = $this->sin_cita ? '<span class="badge bg-secondary">Sin cita previa</span> ' : '';
        if (in_array($this->estado, ['pendiente', 'confirmada'], true) && $this->fecha->lt(today())) {
            $h .= '<span class="badge bg-dark">Sin cerrar</span> ';
        }
        if ($this->ventaActiva) {
            $h .= '<span class="badge bg-success">✓ Cobrada</span>';
        } elseif ($this->estado === 'realizada') {
            $url = e(route('ventas.tpv', ['cita_id' => $this->id]));
            $h .= '<span class="badge bg-warning text-dark" style="cursor:pointer" onclick="event.preventDefault();location.href=\''.$url.'\'">Por cobrar</span>';
        }
        return $h;
    }

    public function recalcularTotal(): void
    {
        $this->total = $this->servicios()->sum('precio');
        $this->save();
    }

    public function recalcularDuracion(): void
    {
        $duracion = $this->servicios()->sum('duracion_min') ?: 30;
        $this->hora_fin = \Carbon\Carbon::parse($this->hora_inicio)->addMinutes($duracion)->format('H:i:s');
        $this->save();
    }
}
