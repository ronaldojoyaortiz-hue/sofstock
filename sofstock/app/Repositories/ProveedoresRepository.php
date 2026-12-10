<?php

namespace App\Repositories;

use App\Models\Proveedores;
use App\Support\ListSearch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProveedoresRepository
{
    public function listartodo(array $filtros = []): LengthAwarePaginator
    {
        return $this->consultaListado($filtros)->paginate(15)->withQueryString();
    }

    public function consultaListado(array $filtros = []): Builder
    {
        $consulta = Proveedores::query();
        ListSearch::apply($consulta, $filtros, [
            'razon_social' => 'razon_social',
            'nit' => 'nit',
            'contacto' => 'contacto_nombre',
            'correo' => 'correo',
            'telefono' => 'telefono',
            'direccion' => 'direccion',
        ], 'id_proveedor');

        if (filled($filtros['estado'] ?? null)) {
            $consulta->where('activo', $filtros['estado'] === 'activo');
        }

        return $consulta->orderBy('razon_social');
    }

    public function guardar(array $datos)
    {
        return Proveedores::create($datos);
    }

    public function buscar($id)
    {
        return Proveedores::findOrFail($id);
    }

    public function actualizar($id, array $data)
    {
        $proveedor = Proveedores::find($id);
        $proveedor->update($data);
        return $proveedor;
    }

    public function eliminar($id)
    {
        return Proveedores::destroy($id);
    }
}
