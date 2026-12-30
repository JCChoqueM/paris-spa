<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanSesionPago extends Model
{
    protected $table = 'plan_sesion_pagos';

    protected $fillable = [
        'plan_sesion_id', 'venta_id', 'monto',
        'metodo_pago', 'fecha', 'nota', 'user_id',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'fecha' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(PlanSesion::class, 'plan_sesion_id');
    }

    public function venta()
    {
        return $this->belongsTo(Venta::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getMetodoLabelAttribute(): string
    {
        return Venta::metodoLabel($this->metodo_pago);
    }

    public function getEstaAnuladoAttribute(): bool
    {
        if (! $this->venta_id) return false;
        $venta = $this->relationLoaded('venta') ? $this->venta : $this->venta()->first(['id', 'estado']);
        return (bool) ($venta && $venta->estado === 'anulada');
    }
}
