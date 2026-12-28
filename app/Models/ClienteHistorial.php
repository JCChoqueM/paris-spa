<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClienteHistorial extends Model
{
    protected $table = 'cliente_historiales';

    protected $fillable = [
        'cliente_id',
        'cita_id',
        'user_id',
        'fecha',
        'motivo_consulta',
        'diagnostico_observaciones',
        'tratamiento_realizado',
        'productos_recomendados',
        'proximo_encuentro_fecha',
        'proximo_encuentro_plan',
        'cita_proxima_id',
    ];

    protected $casts = [
        'fecha'                   => 'date',
        'proximo_encuentro_fecha' => 'date',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function cita()
    {
        return $this->belongsTo(Cita::class);
    }

    public function citaProxima()
    {
        return $this->belongsTo(Cita::class, 'cita_proxima_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
