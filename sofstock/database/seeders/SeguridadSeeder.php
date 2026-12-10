<?php

namespace Database\Seeders;

use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SeguridadSeeder extends Seeder
{
    public function run(): void
    {
        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->forgetCachedPermissions();

        $permissionsByModule = [
            'dashboard' => ['acceder', 'ver'],
            'usuarios' => ['acceder', 'ver', 'consultar', 'crear', 'editar', 'eliminar'],
            'roles' => ['acceder', 'ver', 'crear', 'editar', 'eliminar'],
            'categorias' => ['acceder', 'ver', 'consultar', 'crear', 'editar', 'eliminar'],
            'productos' => ['acceder', 'ver', 'consultar', 'crear', 'editar', 'eliminar'],
            'facturas' => ['acceder', 'ver', 'consultar', 'crear', 'editar', 'eliminar'],
            'detallefacturas' => ['acceder', 'ver', 'crear', 'editar', 'eliminar'],
            'proveedores' => ['acceder', 'ver', 'consultar', 'crear', 'editar', 'eliminar'],
            'inmuebles' => ['acceder', 'ver', 'consultar', 'crear', 'editar', 'eliminar'],
            'contratos' => ['acceder', 'ver', 'consultar', 'crear', 'editar', 'eliminar'],
            'actas' => ['acceder', 'ver', 'consultar', 'crear', 'editar', 'eliminar'],
            'auditorias' => ['acceder', 'ver', 'consultar', 'eliminar'],
            'reportes' => ['acceder', 'ver', 'consultar', 'crear', 'editar', 'eliminar'],
            'settings' => ['acceder', 'ver', 'editar'],
            'notificaciones' => ['acceder', 'ver', 'crear', 'eliminar'],
            'alertas_stock' => ['acceder', 'ver'],
            'alertas_caducidad' => ['acceder', 'ver'],
        ];

        foreach ($permissionsByModule as $module => $actions) {
            foreach ($actions as $action) {
                Permission::findOrCreate("{$action} {$module}", 'web');
            }
        }

        $administrator = Role::findOrCreate('administrador', 'web');
        $administrator->syncPermissions(
            Permission::query()->where('guard_name', 'web')->get()
        );

        DB::table('roles')
            ->select(['id_rol', 'nombre_rol'])
            ->whereRaw('LOWER(TRIM(nombre_rol)) != ?', ['pendiente'])
            ->orderBy('id_rol')
            ->get()
            ->each(function (object $legacyRole): void {
                $role = Role::findOrCreate($legacyRole->nombre_rol, 'web');

                Usuario::query()
                    ->where('id_rol', $legacyRole->id_rol)
                    ->get()
                    ->each(fn(Usuario $usuario) => $usuario->syncRoles([$role]));
            });

        $permissionRegistrar->forgetCachedPermissions();
    }
}
