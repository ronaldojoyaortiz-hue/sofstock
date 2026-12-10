<?php

namespace App\Services;

use App\Models\Inmobiliario;
use App\Support\ListSearch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class InmobiliarioService
{
    public function listar(array $filtros = []): LengthAwarePaginator
    {
        return $this->consultaListado($filtros)->paginate(10)->withQueryString();
    }

    public function consultaListado(array $filtros = []): Builder
    {
        $consulta = Inmobiliario::query();
        ListSearch::apply($consulta, $filtros, [
            'codigo' => 'codigo',
            'tipo' => 'tipo_inmueble',
            'direccion' => 'direccion',
            'ciudad' => 'ciudad',
        ], 'id_inmueble');

        if (filled($filtros['tipo'] ?? null)) {
            $consulta->where('tipo_inmueble', $filtros['tipo']);
        }

        if (filled($filtros['estado'] ?? null)) {
            $consulta->where('estado', $filtros['estado']);
        }

        return $consulta->orderByDesc('id_inmueble');
    }

    public function obtener(int $id): Inmobiliario
    {
        return Inmobiliario::findOrFail($id);
    }

    public function crear(array $datos): Inmobiliario
    {
        $datos = $this->compatibilizarNombreLegacy($datos);

        return Inmobiliario::create($datos);
    }

    public function actualizar(int $id, array $datos): Inmobiliario
    {
        $inmobiliario = $this->obtener($id);
        $datos = $this->compatibilizarNombreLegacy($datos);
        $inmobiliario->update($datos);

        return $inmobiliario->refresh();
    }

    public function eliminar(int $id): bool
    {
        return (bool) $this->obtener($id)->delete();
    }

    private function compatibilizarNombreLegacy(array $datos): array
    {
        if (Schema::hasColumn('inmuebles', 'nombre') && isset($datos['tipo_inmueble'])) {
            $datos['nombre'] = $datos['tipo_inmueble'];
        }

        return $datos;
    }
}
