<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductoStock extends Model
{
    protected $table = 'producto_stocks';

    protected $fillable = [
        'producto_id',
        'cabina_id',
        'stock_actual',
        'stock_minimo',
    ];

    protected $casts = [
        'stock_actual' => 'integer',
        'stock_minimo' => 'integer',
    ];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function cabina()
    {
        return $this->belongsTo(Cabina::class);
    }

    public function getMinimoEfectivoAttribute(): int
    {
        if ($this->stock_minimo !== null) {
            return (int) $this->stock_minimo;
        }
        return (int) ($this->producto?->stock_minimo ?? 0);
    }

    public function getEsBajoAttribute(): bool
    {
        return (int) $this->stock_actual <= $this->minimo_efectivo;
    }
}
