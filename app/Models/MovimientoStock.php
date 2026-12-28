<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoStock extends Model
{
    protected $table = 'movimientos_stock';

    protected $fillable = [
        'producto_id', 'cabina_id', 'cabina_destino_id', 'tipo', 'cantidad',
        'stock_anterior', 'stock_nuevo', 'motivo', 'referencia', 'user_id', 'cita_id',
    ];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function cabina()
    {
        return $this->belongsTo(Cabina::class, 'cabina_id');
    }

    public function cabinaDestino()
    {
        return $this->belongsTo(Cabina::class, 'cabina_destino_id');
    }

    public function cita()
    {
        return $this->belongsTo(Cita::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
