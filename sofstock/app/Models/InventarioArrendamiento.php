<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventarioArrendamiento extends Model
{
    protected $table = 'inventario_arrendamiento';

    protected $primaryKey = 'id_inventario';

    protected $fillable = [
        'id_contrato',
        'id_espacio',
        'nombre',
        'descripcion',
        'cantidad',
        'unidad',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'cantidad' => 'decimal:2',
    ];

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(Contrato::class, 'id_contrato', 'id_contrato');
    }

    public function espacio(): BelongsTo
    {
        return $this->belongsTo(EspacioInmueble::class, 'id_espacio', 'id_espacio');
    }
}
