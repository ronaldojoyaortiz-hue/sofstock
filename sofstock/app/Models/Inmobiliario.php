<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Inmobiliario extends Model
{
    protected $table = 'inmuebles';

    protected $primaryKey = 'id_inmueble';

    public $timestamps = true;

    protected $fillable = [
        'codigo',
        'tipo_inmueble',
        // Some existing databases still require this legacy column.
        'nombre',
        'descripcion',
        'direccion',
        'ciudad',
        'area_m2',
        'estado',
        'observaciones',
        'archivos',
    ];

    protected function casts(): array
    {
        return [
            'area_m2' => 'decimal:2',
            'archivos' => 'array',
        ];
    }

    public function contratos(): HasMany
    {
        return $this->hasMany(Contrato::class, 'id_inmueble', 'id_inmueble');
    }

    public function espacios(): HasMany
    {
        return $this->hasMany(EspacioInmueble::class, 'id_inmueble', 'id_inmueble');
    }

    public function contratosRelacionados(): BelongsToMany
    {
        return $this->belongsToMany(
            Contrato::class,
            'contrato_inmueble',
            'id_inmueble',
            'id_contrato',
            'id_inmueble',
            'id_contrato'
        )->withTimestamps();
    }

    public function actas(): BelongsToMany
    {
        return $this->belongsToMany(
            Acta::class,
            'acta_inmueble',
            'id_inmueble',
            'id_acta',
            'id_inmueble',
            'id'
        )->withTimestamps();
    }
}
