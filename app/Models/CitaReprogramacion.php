<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CitaReprogramacion extends Model
{
    protected $table = 'cita_reprogramaciones';

    protected $fillable = [
        'cita_id',
        'fecha_anterior',
        'hora_inicio_anterior',
        'hora_fin_anterior',
        'fecha_nueva',
        'hora_inicio_nueva',
        'hora_fin_nueva',
        'profesional_anterior_id',
        'profesional_nuevo_id',
        'cabina_anterior_id',
        'cabina_nueva_id',
        'motivo',
        'user_id',
    ];

    protected $casts = [
        'fecha_anterior' => 'date',
        'fecha_nueva'    => 'date',
    ];

    public function cita()
    {
        return $this->belongsTo(Cita::class);
    }

    public function profesionalAnterior()
    {
        return $this->belongsTo(User::class, 'profesional_anterior_id');
    }

    public function profesionalNuevo()
    {
        return $this->belongsTo(User::class, 'profesional_nuevo_id');
    }

    public function cabinaAnterior()
    {
        return $this->belongsTo(Cabina::class, 'cabina_anterior_id');
    }

    public function cabinaNueva()
    {
        return $this->belongsTo(Cabina::class, 'cabina_nueva_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
