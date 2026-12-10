<?php

namespace App\Repositories;

use App\Models\Contrato;
use App\Support\ListSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContratoRepository
{
    public function listarPorInmueble(int $idInmueble, array $filtros = []): LengthAwarePaginator
    {
        return $this->consultaPorInmueble($idInmueble, $filtros)
            ->paginate(10)
            ->withQueryString();
    }

    public function consultaPorInmueble(int $idInmueble, array $filtros = []): Builder
    {
        $consulta = Contrato::where('id_inmueble', $idInmueble);
        ListSearch::apply($consulta, $filtros, [
            'numero' => 'numero_contrato',
            'contraparte' => 'nombre_contraparte',
            'documento' => 'documento_contraparte',
            'cargo' => 'cargo_contraparte',
        ], 'id_contrato');

        if (filled($filtros['tipo'] ?? null)) {
            $consulta->where('tipo_contrato', $filtros['tipo']);
        }

        if (filled($filtros['estado'] ?? null)) {
            $consulta->where('estado', $filtros['estado']);
        }

        if (filled($filtros['desde'] ?? null)) {
            $consulta->whereDate('fecha_inicio', '>=', $filtros['desde']);
        }

        if (filled($filtros['hasta'] ?? null)) {
            $consulta->whereDate('fecha_inicio', '<=', $filtros['hasta']);
        }

        return $consulta->orderByDesc('fecha_inicio');
    }

    public function buscarPorInmueble(int $idInmueble, int $idContrato): Contrato
    {
        return Contrato::where('id_inmueble', $idInmueble)
            ->where('id_contrato', $idContrato)
            ->with([
                'inmuebles',
                'actas' => fn ($query) => $query->orderByDesc('fecha')->orderByDesc('id'),
                'actasRelacionadas' => fn ($query) => $query->orderByDesc('fecha')->orderByDesc('id'),
            ])
            ->firstOrFail();
    }

    public function crear(int $idInmueble, array $datos): Contrato
    {
        $datos['id_inmueble'] = $idInmueble;

        return Contrato::create($datos);
    }

    public function eliminar(int $idInmueble, int $idContrato): bool
    {
        return (bool) $this->buscarPorInmueble($idInmueble, $idContrato)->delete();
    }
}
