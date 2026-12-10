<?php

namespace App\Services;

use App\Models\Contrato;
use App\Models\Usuario;
use App\Repositories\ContratoRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class ContratoService
{
    public function __construct(private ContratoRepository $contratoRepository)
    {
    }

    public function listarPorInmueble(int $idInmueble, array $filtros = []): LengthAwarePaginator
    {
        return $this->contratoRepository->listarPorInmueble($idInmueble, $filtros);
    }

    public function consultaPorInmueble(int $idInmueble, array $filtros = []): Builder
    {
        return $this->contratoRepository->consultaPorInmueble($idInmueble, $filtros);
    }

    public function obtener(int $idInmueble, int $idContrato): Contrato
    {
        return $this->contratoRepository->buscarPorInmueble($idInmueble, $idContrato);
    }

    public function crear(int $idInmueble, array $datos): Contrato
    {
        $datos['firmantes'] = $this->prepararFirmantes($datos);
        unset($datos['roles_firmantes']);
        $inmuebles = collect($datos['inmuebles'] ?? [$idInmueble])
            ->map(fn ($id): int => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
        unset($datos['inmuebles']);

        if (($datos['tipo_contrato'] ?? null) === 'Arrendamiento') {
            $inmuebles = [$idInmueble];
        }

        $contrato = $this->contratoRepository->crear($idInmueble, $datos);
        $contrato->inmuebles()->sync(
            array_values(array_unique(array_merge([$idInmueble], $inmuebles)))
        );

        return $contrato;
    }

    public function eliminar(int $idInmueble, int $idContrato): bool
    {
        return $this->contratoRepository->eliminar($idInmueble, $idContrato);
    }

    private function prepararFirmantes(array $datos): array
    {
        $rolesSeleccionados = collect($datos['roles_firmantes'] ?? [])
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        $usuarios = Usuario::query()
            ->with('rol')
            ->where('activo', true)
            ->whereIn('id_rol', $rolesSeleccionados)
            ->orderBy('id_rol')
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->get();

        $rolesConUsuarios = $usuarios->pluck('id_rol')
            ->unique()
            ->map(fn ($id): int => (int) $id);

        if ($rolesSeleccionados->diff($rolesConUsuarios)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'roles_firmantes' => 'Cada rol seleccionado debe tener al menos un usuario activo.',
            ]);
        }

        return $usuarios->map(function (Usuario $usuario): array {
            $rolNombre = $usuario->rol?->nombre_rol;
            if (! $rolNombre) {
                throw ValidationException::withMessages([
                    'roles_firmantes' => 'No se pudo determinar el rol de uno de los usuarios seleccionados.',
                ]);
            }

            return [
                'usuario_id' => (int) $usuario->id,
                'rol_id' => (int) $usuario->id_rol,
                'rol' => $rolNombre,
                'nombre' => trim($usuario->nombre.' '.$usuario->apellido),
                'cargo' => $rolNombre,
            ];
        })->all();
    }
}
