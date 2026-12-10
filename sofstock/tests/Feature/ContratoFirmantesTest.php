<?php

namespace Tests\Feature;

use App\Services\ContratoService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ContratoFirmantesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('roles', function (Blueprint $table): void {
            $table->id('id_rol');
            $table->string('nombre_rol');
        });

        Schema::create('usuarios', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('correo')->unique();
            $table->string('contrasena');
            $table->unsignedBigInteger('id_rol')->nullable();
            $table->boolean('activo')->default(true);
        });

        Schema::create('contratos', function (Blueprint $table): void {
            $table->id('id_contrato');
            $table->unsignedBigInteger('id_inmueble');
            $table->string('numero_contrato')->unique();
            $table->string('tipo_contrato');
            $table->string('nombre_contraparte');
            $table->string('cargo_contraparte');
            $table->json('firmantes')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        foreach (['contratos', 'usuarios', 'roles'] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_contrato_guarda_a_todos_los_usuarios_activos_de_los_roles_seleccionados(): void
    {
        $rolUno = DB::table('roles')->insertGetId(['nombre_rol' => 'Administrador']);
        $rolDos = DB::table('roles')->insertGetId(['nombre_rol' => 'Tesorero']);
        $usuarioUno = $this->crearUsuario($rolUno, 'Ana', 'Pérez');
        $usuarioDos = $this->crearUsuario($rolUno, 'Luis', 'Ruiz');
        $usuarioInactivo = $this->crearUsuario($rolUno, 'Eva', 'Díaz', false);
        $usuarioTres = $this->crearUsuario($rolDos, 'Sara', 'López');

        $servicio = app(ContratoService::class);
        $contrato = $servicio->crear(10, [
            'numero_contrato' => 'CONT-001',
            'tipo_contrato' => 'Arrendamiento',
            'nombre_contraparte' => 'Empresa Ejemplo',
            'cargo_contraparte' => 'Representante legal',
            'roles_firmantes' => [$rolUno, $rolDos],
        ]);

        $this->assertSame(
            [$usuarioUno, $usuarioDos, $usuarioTres],
            array_column($contrato->firmantes, 'usuario_id')
        );
        $this->assertNotContains($usuarioInactivo, array_column($contrato->firmantes, 'usuario_id'));
    }

    public function test_no_permite_seleccionar_un_rol_sin_usuarios_activos(): void
    {
        $rol = DB::table('roles')->insertGetId(['nombre_rol' => 'Supervisor']);
        $this->crearUsuario($rol, 'Usuario', 'Inactivo', false);

        try {
            app(ContratoService::class)->crear(10, [
                'numero_contrato' => 'CONT-002',
                'tipo_contrato' => 'Arrendamiento',
                'nombre_contraparte' => 'Empresa Ejemplo',
                'cargo_contraparte' => 'Representante legal',
                'roles_firmantes' => [$rol],
            ]);
            $this->fail('Un rol sin usuarios activos no debe generar firmantes.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('roles_firmantes', $exception->errors());
        }
    }

    private function crearUsuario(int $rol, string $nombre, string $apellido, bool $activo = true): int
    {
        return (int) DB::table('usuarios')->insertGetId([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'correo' => uniqid('contrato-firmante-', true).'@example.test',
            'contrasena' => 'test',
            'id_rol' => $rol,
            'activo' => $activo,
        ]);
    }
}
