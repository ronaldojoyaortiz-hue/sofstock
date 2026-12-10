<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoteProducto extends Model
{
    protected $table = 'lotes_productos';

    protected $fillable = [
        'id_producto',
        'id_proveedor',
        'fecha_compra',
        'fecha_caducidad',
        'cantidad_ingresada',
        'cantidad_disponible',
        'tipo',
    ];

    protected $casts = [
        'fecha_compra' => 'date',
        'fecha_caducidad' => 'date',
        'cantidad_ingresada' => 'decimal:2',
        'cantidad_disponible' => 'decimal:2',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedores::class, 'id_proveedor', 'id_proveedor');
    }

    public function mermas(): HasMany
    {
        return $this->hasMany(MermaProducto::class, 'id_lote', 'id');
    }
}
