<?php

namespace App\Repositories;

use App\Models\Facturas;
use App\Support\ListSearch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class FacturaRepository
{
    public function listarTodo(array $filtros = []): LengthAwarePaginator
    {
        return $this->consultaTodo($filtros)->paginate(15)->withQueryString();
    }

    public function consultaTodo(array $filtros = []): Builder
    {
        $consulta = Facturas::query();
        ListSearch::apply($consulta, $filtros, [
            'numero' => 'numero',
            'cliente' => 'cliente_nombre',
            'documento' => 'cliente_documento',
        ], 'id_factura');

        if (filled($filtros['estado'] ?? null)) {
            $consulta->where('estado', $filtros['estado']);
        }

        if (filled($filtros['desde'] ?? null)) {
            $consulta->whereDate('fecha', '>=', $filtros['desde']);
        }

        if (filled($filtros['hasta'] ?? null)) {
            $consulta->whereDate('fecha', '<=', $filtros['hasta']);
        }

        return $consulta->latest('fecha')->latest('id_factura');
    }

    public function buscar(int $id): Facturas
    {
        return Facturas::with('detalles.producto')->findOrFail($id);
    }

    public function guardar(array $datos): Facturas
    {
        $factura = Facturas::create($datos);

        if (empty($factura->numero)) {
            $factura->numero = (string) $factura->id_factura;
            $factura->save();
        }

        return $factura;
    }

    public function actualizar(Facturas $factura, array $datos): Facturas
    {
        if (empty($datos['numero'])) {
            $datos['numero'] = (string) $factura->id_factura;
        }

        $factura->update($datos);

        return $factura;
    }

    public function reemplazarDetalles(Facturas $factura, array $detalles): void
    {
        $factura->detalles()->delete();

        $columnasDisponibles = Schema::getColumnListing('detalle_facturas');
        $columnasPermitidas = array_flip($columnasDisponibles);

        $detallesFiltrados = array_map(function (array $detalle) use ($columnasPermitidas) {
            return array_intersect_key($detalle, $columnasPermitidas);
        }, $detalles);

        if ($detallesFiltrados !== []) {
            $factura->detalles()->createMany($detallesFiltrados);
        }
    }

    public function eliminar(Facturas $factura): void
    {
        $factura->delete();
    }
}