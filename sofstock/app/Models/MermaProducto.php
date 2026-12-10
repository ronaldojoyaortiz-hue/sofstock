<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MermaProducto extends Model
{
    protected $table = 'mermas_productos';

    protected $fillable = ['id_producto', 'id_lote', 'fecha', 'cantidad', 'valor_perdida', 'motivo'];

    protected $casts = [
        'fecha' => 'date',
        'cantidad' => 'decimal:2',
        'valor_perdida' => 'decimal:2',
    ];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id');
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(LoteProducto::class, 'id_lote', 'id');
    }
}
