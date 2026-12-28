<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $fillable = [
        'categoria_id', 'proveedor_id', 'codigo', 'nombre', 'descripcion',
        'precio_compra', 'precio_venta', 'stock_actual', 'stock_minimo',
        'unidad', 'para_venta', 'para_uso_interno', 'activo',
    ];

    protected $casts = [
        'precio_compra' => 'decimal:2',
        'precio_venta'  => 'decimal:2',
        'stock_actual'  => 'integer',
        'stock_minimo'  => 'integer',
        'para_venta'    => 'boolean',
        'para_uso_interno' => 'boolean',
        'activo'        => 'boolean',
    ];

    public function categoria()
    {
        return $this->belongsTo(CategoriaProducto::class, 'categoria_id');
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoStock::class)->orderByDesc('id');
    }

    public function stocks()
    {
        return $this->hasMany(ProductoStock::class);
    }

    public function citaProductos()
    {
        return $this->hasMany(CitaProducto::class);
    }

    public function stockEnCabina(int $cabinaId): int
    {
        if ($this->relationLoaded('stocks')) {
            return (int) ($this->stocks->firstWhere('cabina_id', $cabinaId)?->stock_actual ?? 0);
        }
        return (int) ($this->stocks()->where('cabina_id', $cabinaId)->value('stock_actual') ?? 0);
    }

    public function minimoEnCabina(int $cabinaId): int
    {
        $row = $this->relationLoaded('stocks')
            ? $this->stocks->firstWhere('cabina_id', $cabinaId)
            : $this->stocks()->where('cabina_id', $cabinaId)->first();

        if ($row && $row->stock_minimo !== null) {
            return (int) $row->stock_minimo;
        }
        return (int) $this->stock_minimo;
    }

    public function stockBajoEnCabina(int $cabinaId): bool
    {
        return $this->stockEnCabina($cabinaId) <= $this->minimoEnCabina($cabinaId);
    }

    public function obtenerOCrearStock(int $cabinaId, bool $lock = false): ProductoStock
    {
        $query = ProductoStock::where('producto_id', $this->id)->where('cabina_id', $cabinaId);
        if ($lock) {
            $query->lockForUpdate();
        }
        $stock = $query->first();

        if (! $stock) {
            $stock = ProductoStock::create([
                'producto_id'  => $this->id,
                'cabina_id'    => $cabinaId,
                'stock_actual' => 0,
                'stock_minimo' => null,
            ]);
            if ($lock) {
                $stock = ProductoStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
            }
        }

        return $stock;
    }

    public function sincronizarStockTotal(): int
    {
        $total = (int) $this->stocks()->sum('stock_actual');
        $this->update(['stock_actual' => $total]);
        return $total;
    }

    public function getStockBajoAttribute(): bool
    {
        return $this->stock_actual <= $this->stock_minimo;
    }

    public function getStockSinAttribute(): bool
    {
        return $this->stock_actual <= 0;
    }

    public function scopeActivos($q)
    {
        return $q->where('activo', true);
    }

    public function scopeParaVenta($q)
    {
        return $q->where('para_venta', true);
    }

    public function scopeParaUsoInterno($q)
    {
        return $q->where('para_uso_interno', true);
    }
}
