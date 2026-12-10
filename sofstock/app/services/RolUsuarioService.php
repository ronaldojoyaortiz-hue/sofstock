<?php

namespace App\Services;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class RolUsuarioService
{
    private const ROLES_UNICOS = [
        'presidente',
        'tesorero',
        'fiscal',
        'administrador de tienda',
    ];

    public function rolesDisponibles(?int $exceptUsuarioId = null): Collection
    {
        return Rol::query()
            ->whereRaw('LOWER(TRIM(nombre_rol)) NOT IN (?, ?, ?)', ['administrador', 'pendiente', 'secretaria'])
            ->orderBy('nombre_rol')
            ->get()
            ->reject(fn (Rol $rol): bool => $this->asignadoAOtroUsuario($rol, $exceptUsuarioId)
                && ($exceptUsuarioId === null || ! $this->asignadoAUsuario($rol, $exceptUsuarioId)))
            ->values();
    }

    public function validarDisponibilidad(
        array $idsRoles,
        ?int $exceptUsuarioId = null,
        string $campoError = 'roles'
    ): void {
        $roles = Rol::query()
            ->whereIn('id_rol', $idsRoles)
            ->orderBy('id_rol')
            ->lockForUpdate()
            ->get();

        foreach ($roles as $rol) {
            if ($this->asignadoAOtroUsuario($rol, $exceptUsuarioId)) {
                throw ValidationException::withMessages([
                    $campoError => "Ya existe un usuario asignado al rol «{$rol->nombre_rol}». Solo puede haber uno.",
                ]);
            }
        }
    }

    private function asignadoAOtroUsuario(Rol $rol, ?int $exceptUsuarioId): bool
    {
        $nombre = mb_strtolower(trim($rol->nombre_rol));

        if (! in_array($nombre, self::ROLES_UNICOS, true)) {
            return false;
        }

        $usuarios = $this->usuariosConRol($rol, $nombre);

        if ($exceptUsuarioId !== null) {
            $usuarios->where('usuarios.id', '!=', $exceptUsuarioId);
        }

        return $usuarios->exists();
    }

    private function asignadoAUsuario(Rol $rol, int $usuarioId): bool
    {
        $nombre = mb_strtolower(trim($rol->nombre_rol));

        return in_array($nombre, self::ROLES_UNICOS, true)
            && $this->usuariosConRol($rol, $nombre)
                ->where('usuarios.id', $usuarioId)
                ->exists();
    }

    private function usuariosConRol(Rol $rol, string $nombre): Builder
    {
        return Usuario::query()
            ->where(function ($query) use ($rol, $nombre): void {
                $query->where('id_rol', $rol->id_rol)
                    ->orWhereHas('roles', fn ($roles) => $roles
                        ->where('guard_name', 'web')
                        ->whereRaw('LOWER(TRIM(name)) = ?', [$nombre]));
            });
    }
}
