<?php

namespace App\Services;

use App\Repositories\ProveedoresRepository;
use Illuminate\Database\Eloquent\Builder;

class ProveedoresServices
{
    private ProveedoresRepository $proveedoresRepository;

    public function __construct(ProveedoresRepository $proveedoresRepository)
    {
        $this->proveedoresRepository = $proveedoresRepository;
    }

    public function listartodo(array $filtros = [])
    {
        return $this->proveedoresRepository->listartodo($filtros);
    }

    public function consultaListado(array $filtros = []): Builder
    {
        return $this->proveedoresRepository->consultaListado($filtros);
    }

    public function guardar(array $datos)
    {
        return $this->proveedoresRepository->guardar($datos);
    }

    public function buscar($id)
    {
        return $this->proveedoresRepository->buscar($id);
    }

    public function actualizar($id, array $datos)
    {
        return $this->proveedoresRepository->actualizar($id, $datos);
    }

    public function eliminar($id)
    {
        return $this->proveedoresRepository->eliminar($id);
    }
}
