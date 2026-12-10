<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EspacioInmueble extends Model
{
    protected $table = 'espacios_inmueble';

    protected $primaryKey = 'id_espacio';

    protected $fillable = [
        'id_inmueble',
        'nombre',
        'descripcion',
    ];

    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(Inmobiliario::class, 'id_inmueble', 'id_inmueble');
    }

    public function inventarios(): HasMany
    {
        return $this->hasMany(InventarioArrendamiento::class, 'id_espacio', 'id_espacio');
    }
}
