<?php

namespace App\Repositories;

use App\Models\Acta;
use App\Support\ListSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ActaRepository
{
    public function paginate(int $perPage = 10, array $filtros = []): LengthAwarePaginator
    {
        return $this->query($filtros)
            ->paginate($perPage)
            ->withQueryString();
    }

    public function query(array $filtros = []): Builder
    {
        $consulta = Acta::with(['usuario', 'rol', 'inmueble', 'inmuebles']);
        ListSearch::apply($consulta, $filtros, [
            'codigo' => 'codigo',
            'titulo' => 'titulo',
            'lugar' => 'lugar',
            'responsable' => 'usuario_nombre',
        ]);

        if (filled($filtros['tipo'] ?? null)) {
            $consulta->where('tipo_acta', $filtros['tipo']);
        }

        if (filled($filtros['estado'] ?? null)) {
            $consulta->where('estado', $filtros['estado']);
        }

        if (filled($filtros['desde'] ?? null)) {
            $consulta->whereDate('fecha', '>=', $filtros['desde']);
        }

        if (filled($filtros['hasta'] ?? null)) {
            $consulta->whereDate('fecha', '<=', $filtros['hasta']);
        }

        return $consulta->latest();
    }

    public function findOrFail(int $id): Acta
    {
        return Acta::with(['usuario', 'rol', 'inmueble', 'inmuebles', 'firmante1Usuario', 'firmante2Usuario', 'firmante1Rol', 'firmante2Rol'])->findOrFail($id);
    }

    public function create(array $data): Acta
    {
        return Acta::create($data);
    }

    public function update(Acta $acta, array $data): bool
    {
        return $acta->update($data);
    }

    public function delete(Acta $acta): bool
    {
        return $acta->delete();
    }
}
