<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CitaProducto extends Model
{
    protected $table = 'cita_productos';

    protected $fillable = [
        'cita_id',
        'producto_id',
        'cabina_id',
        'cantidad',
        'nota',
        'user_id',
    ];

    protected $casts = [
        'cantidad' => 'integer',
    ];

    public function cita()
    {
        return $this->belongsTo(Cita::class);
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class);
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
