<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanSesionRegistro extends Model
{
    protected $table = 'plan_sesion_registros';

    protected $fillable = [
        'plan_sesion_id', 'cita_id', 'profesional_id',
        'cabina_id', 'fecha', 'nota', 'user_id',
    ];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function plan()
    {
        return $this->belongsTo(PlanSesion::class, 'plan_sesion_id');
    }

    public function cita()
    {
        return $this->belongsTo(Cita::class);
    }

    public function profesional()
    {
        return $this->belongsTo(User::class, 'profesional_id');
    }

    public function cabina()
    {
        return $this->belongsTo(Cabina::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
