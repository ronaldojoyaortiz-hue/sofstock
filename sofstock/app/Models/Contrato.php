<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Contrato extends Model
{
    protected $table = 'contratos';

    protected $primaryKey = 'id_contrato';

    protected $fillable = [
        'id_inmueble',
        'id_arrendatario',
        'numero_contrato',
        'tipo_contrato',
        'nombre_contraparte',
        'cargo_contraparte',
        'firmantes',
        'tipo_documento_contraparte',
        'documento_contraparte',
        'archivos',
        'fecha_inicio',
        'fecha_fin',
        'valor',
        'estado',
        'observaciones',
        'objeto',
        'obligaciones',
        'clausulas',
        'lugar_firma',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'valor' => 'decimal:2',
            'archivos' => 'array',
            'firmantes' => 'array',
        ];
    }

    public function firmantesParaMostrar(): array
    {
        return is_array($this->firmantes) ? $this->firmantes : [];
    }

    public function inmueble(): BelongsTo
    {
        return $this->belongsTo(Inmobiliario::class, 'id_inmueble', 'id_inmueble');
    }

    public function arrendatario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_arrendatario', 'id');
    }

    public function inventarios(): HasMany
    {
        return $this->hasMany(InventarioArrendamiento::class, 'id_contrato', 'id_contrato');
    }

    public function actas(): HasMany
    {
        return $this->hasMany(Acta::class, 'id_contrato', 'id_contrato');
    }

    public function actasRelacionadas(): BelongsToMany
    {
        return $this->belongsToMany(
            Acta::class,
            'acta_contrato',
            'id_contrato',
            'id_acta',
            'id_contrato',
            'id'
        )->withTimestamps();
    }

    public function inmuebles(): BelongsToMany
    {
        return $this->belongsToMany(
            Inmobiliario::class,
            'contrato_inmueble',
            'id_contrato',
            'id_inmueble',
            'id_contrato',
            'id_inmueble'
        )->withTimestamps();
    }
}
