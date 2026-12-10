<?php

namespace Tests\Unit;

use App\Models\Rol;
use App\Models\Usuario;
use App\Services\RolUsuarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RolUsuarioServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_singleton_roles_are_hidden_if_assigned_but_socios_remain_available(): void
    {
        $presidente = Rol::create(['nombre_rol' => 'Presidente']);
        $socios = Rol::create(['nombre_rol' => 'Socios']);
        Usuario::create([
            'nombre' => 'Ana',
            'apellido' => 'Lopez',
            'correo' => 'ana@example.com',
            'contrasena' => Hash::make('password123'),
            'id_rol' => $presidente->id_rol,
            'activo' => true,
        ]);
        Usuario::create([
            'nombre' => 'Luis',
            'apellido' => 'Ruiz',
            'correo' => 'luis@example.com',
            'contrasena' => Hash::make('password123'),
            'id_rol' => $socios->id_rol,
            'activo' => true,
        ]);

        $rolesDisponibles = app(RolUsuarioService::class)->rolesDisponibles();

        $this->assertFalse($rolesDisponibles->contains('id_rol', $presidente->id_rol));
        $this->assertTrue($rolesDisponibles->contains('id_rol', $socios->id_rol));
    }

    public function test_multiple_users_can_be_assigned_to_socios(): void
    {
        $socios = Rol::create(['nombre_rol' => 'Socios']);

        foreach (['ana@example.com', 'luis@example.com'] as $index => $correo) {
            Usuario::create([
                'nombre' => $index === 0 ? 'Ana' : 'Luis',
                'apellido' => 'Socio',
                'correo' => $correo,
                'contrasena' => Hash::make('password123'),
                'id_rol' => $socios->id_rol,
                'activo' => true,
            ]);
        }

        app(RolUsuarioService::class)->validarDisponibilidad([$socios->id_rol]);

        $this->assertSame(2, Usuario::where('id_rol', $socios->id_rol)->count());
    }

    public function test_singleton_role_cannot_be_assigned_to_a_second_user(): void
    {
        $tesorero = Rol::create(['nombre_rol' => 'Tesorero']);
        Usuario::create([
            'nombre' => 'Ana',
            'apellido' => 'Lopez',
            'correo' => 'ana@example.com',
            'contrasena' => Hash::make('password123'),
            'id_rol' => $tesorero->id_rol,
            'activo' => true,
        ]);

        $this->expectException(ValidationException::class);

        app(RolUsuarioService::class)->validarDisponibilidad([$tesorero->id_rol]);
    }
}
