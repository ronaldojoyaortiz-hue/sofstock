<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $modules = [
            'productos', 'categorias', 'facturas', 'reportes', 'proveedores',
            'usuarios', 'inmuebles', 'contratos', 'auditorias', 'actas',
        ];

        foreach ($modules as $module) {
            Permission::findOrCreate("consultar {$module}", 'web');
        }

        $administrator = Role::query()
            ->where('guard_name', 'web')
            ->whereRaw('LOWER(TRIM(name)) = ?', ['administrador'])
            ->first();

        if ($administrator) {
            $administrator->givePermissionTo(
                Permission::query()
                    ->where('guard_name', 'web')
                    ->whereIn('name', array_map(fn (string $module) => "consultar {$module}", $modules))
                    ->get()
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep permissions in place so assigned roles do not lose query access.
    }
};
