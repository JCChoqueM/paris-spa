<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanSesion extends Model
{
    protected $table = 'plan_sesiones';

    protected $fillable = [
        'cliente_id', 'tratamiento_id', 'cabina_id', 'titulo',
        'sesiones_total', 'sesiones_previas',
        'precio_unitario_ref', 'subtotal_ref',
        'descuento_tipo', 'descuento_valor', 'descuento_monto',
        'credito_previo', 'total_acordado',
        'estado', 'notas', 'creado_por',
    ];

    protected $casts = [
        'sesiones_total'      => 'integer',
        'sesiones_previas'    => 'integer',
        'precio_unitario_ref' => 'decimal:2',
        'subtotal_ref'        => 'decimal:2',
        'descuento_valor'     => 'decimal:2',
        'descuento_monto'     => 'decimal:2',
        'credito_previo'      => 'decimal:2',
        'total_acordado'      => 'decimal:2',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function tratamiento()
    {
        return $this->belongsTo(Tratamiento::class);
    }

    public function cabina()
    {
        return $this->belongsTo(Cabina::class);
    }

    public function creadoPor()
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function registros()
    {
        return $this->hasMany(PlanSesionRegistro::class, 'plan_sesion_id')
            ->orderBy('fecha')
            ->orderBy('id');
    }

    public function pagos()
    {
        return $this->hasMany(PlanSesionPago::class, 'plan_sesion_id')
            ->orderByDesc('fecha')
            ->orderByDesc('id');
    }

    public function getSesionesRealizadasAttribute(): int
    {
        $registradas = $this->relationLoaded('registros')
            ? $this->registros->count()
            : $this->registros()->count();

        return (int) $this->sesiones_previas + $registradas;
    }

    public function getSesionesRestantesAttribute(): int
    {
        return max(0, (int) $this->sesiones_total - $this->sesiones_realizadas);
    }

    public function getProgresoSesionesAttribute(): int
    {
        if ($this->sesiones_total <= 0) return 0;
        return min(100, (int) round(($this->sesiones_realizadas / $this->sesiones_total) * 100));
    }

    public function getTotalAbonadoAttribute(): float
    {
        $pagos = $this->relationLoaded('pagos')
            ? $this->pagos
            : $this->pagos()->with('venta:id,estado')->get();

        $suma = $pagos->filter(function ($p) {
            if (! $p->venta_id) return true;
            $venta = $p->relationLoaded('venta') ? $p->venta : $p->venta()->first(['id', 'estado']);
            return $venta && $venta->estado !== 'anulada';
        })->sum('monto');

        return round((float) $suma, 2);
    }

    public function getTotalPagadoAttribute(): float
    {
        return round((float) $this->credito_previo + $this->total_abonado, 2);
    }

    public function getSaldoPendienteAttribute(): float
    {
        return round(max(0.0, (float) $this->total_acordado - $this->total_pagado), 2);
    }

    public function getProgresoPagoAttribute(): int
    {
        $total = (float) $this->total_acordado;
        if ($total <= 0) return 100;
        return min(100, (int) round(($this->total_pagado / $total) * 100));
    }

    public function getEstadoPagoAttribute(): string
    {
        if ($this->saldo_pendiente <= 0.009) return 'pagado';
        if ($this->total_pagado > 0.009) return 'parcial';
        return 'pendiente';
    }

    public function getEstadoPagoLabelAttribute(): string
    {
        return match ($this->estado_pago) {
            'pagado'  => 'Pagado',
            'parcial' => 'Pago parcial',
            default   => 'Pendiente de pago',
        };
    }

    public function getEstadoPagoBadgeAttribute(): string
    {
        return match ($this->estado_pago) {
            'pagado'  => 'success',
            'parcial' => 'warning',
            default   => 'danger',
        };
    }

    public function getEstadoLabelAttribute(): string
    {
        return match ($this->estado) {
            'activo'     => 'Activo',
            'completado' => 'Completado',
            'cancelado'  => 'Cancelado',
            default      => ucfirst((string) $this->estado),
        };
    }

    public function getEstadoBadgeAttribute(): string
    {
        return match ($this->estado) {
            'activo'     => 'info',
            'completado' => 'success',
            'cancelado'  => 'danger',
            default      => '',
        };
    }

    public function sincronizarEstado(): void
    {
        if ($this->estado === 'cancelado') {
            return;
        }
        $this->loadMissing(['registros', 'pagos.venta:id,estado']);
        $listo = $this->sesiones_realizadas >= $this->sesiones_total && $this->saldo_pendiente <= 0.009;
        $nuevo = $listo ? 'completado' : 'activo';
        if ($this->estado !== $nuevo) {
            $this->estado = $nuevo;
            $this->save();
        }
    }
}
