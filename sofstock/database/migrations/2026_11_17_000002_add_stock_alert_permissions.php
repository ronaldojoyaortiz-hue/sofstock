<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['acceder alertas_stock', 'ver alertas_stock'] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $administrator = Role::query()
            ->where('guard_name', 'web')
            ->whereRaw('LOWER(TRIM(name)) = ?', ['administrador'])
            ->first();

        if ($administrator) {
            $administrator->givePermissionTo(
                Permission::query()
                    ->where('guard_name', 'web')
                    ->whereIn('name', ['acceder alertas_stock', 'ver alertas_stock'])
                    ->get()
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Keep permissions: SeguridadSeeder also defines them and roles may use them.
    }
};
