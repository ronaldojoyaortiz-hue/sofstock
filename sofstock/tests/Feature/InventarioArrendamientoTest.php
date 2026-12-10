<?php

namespace Tests\Feature;

use App\Http\Controllers\MiInventarioController;
use App\Models\Usuario;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InventarioArrendamientoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('usuarios', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('correo')->unique();
            $table->string('contrasena');
            $table->unsignedBigInteger('id_rol')->nullable();
            $table->boolean('activo')->default(true);
        });

        Schema::create('inmuebles', function (Blueprint $table): void {
            $table->id('id_inmueble');
            $table->string('codigo');
            $table->string('direccion');
            $table->string('ciudad');
            $table->timestamps();
        });

        Schema::create('contratos', function (Blueprint $table): void {
            $table->id('id_contrato');
            $table->unsignedBigInteger('id_inmueble');
            $table->unsignedBigInteger('id_arrendatario')->nullable();
            $table->string('numero_contrato');
            $table->string('tipo_contrato');
            $table->string('nombre_contraparte');
            $table->string('cargo_contraparte');
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->string('estado');
            $table->timestamps();
        });

        Schema::create('espacios_inmueble', function (Blueprint $table): void {
            $table->id('id_espacio');
            $table->unsignedBigInteger('id_inmueble');
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('inventario_arrendamiento', function (Blueprint $table): void {
            $table->id('id_inventario');
            $table->unsignedBigInteger('id_contrato');
            $table->unsignedBigInteger('id_espacio')->nullable();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->decimal('cantidad', 12, 2);
            $table->string('unidad')->nullable();
            $table->string('estado');
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        foreach ([
            'inventario_arrendamiento',
            'espacios_inmueble',
            'contratos',
            'inmuebles',
            'usuarios',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_arrendatario_solo_consulta_el_inventario_de_sus_contratos_incluso_finalizados(): void
    {
        $arrendatario = $this->crearArrendatario('ana@example.test');
        $otraPersona = $this->crearArrendatario('otra@example.test');
        $inmueble = DB::table('inmuebles')->insertGetId([
            'codigo' => 'LOC-01',
            'direccion' => 'Calle 1',
            'ciudad' => 'Bogotá',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $contratoPropio = $this->crearContrato($inmueble, $arrendatario->id, 'AR-001', 'Finalizado');
        $contratoAjeno = $this->crearContrato($inmueble, $otraPersona->id, 'AR-002', 'Vigente');
        $espacio = DB::table('espacios_inmueble')->insertGetId([
            'id_inmueble' => $inmueble,
            'nombre' => 'Panadería',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->crearBien($contratoPropio, $espacio, 'Horno');
        $this->crearBien($contratoAjeno, $espacio, 'Molino');

        $request = Request::create('/mi-inventario');
        $request->setUserResolver(static fn () => $arrendatario);
        $view = app(MiInventarioController::class)->index($request);
        $contratos = $view->getData()['contratos'];

        $this->assertCount(1, $contratos);
        $this->assertSame($contratoPropio, $contratos->first()->id_contrato);
        $this->assertSame('Finalizado', $contratos->first()->estado);
        $this->assertSame(['Horno'], $contratos->first()->inventarios->pluck('nombre')->all());
    }

    private function crearArrendatario(string $correo): Usuario
    {
        $id = DB::table('usuarios')->insertGetId([
            'nombre' => 'Arrendatario',
            'apellido' => 'Prueba',
            'correo' => $correo,
            'contrasena' => 'test',
            'activo' => true,
        ]);

        return Usuario::query()->findOrFail($id);
    }

    private function crearContrato(int $inmueble, int $arrendatario, string $numero, string $estado): int
    {
        return (int) DB::table('contratos')->insertGetId([
            'id_inmueble' => $inmueble,
            'id_arrendatario' => $arrendatario,
            'numero_contrato' => $numero,
            'tipo_contrato' => 'Arrendamiento',
            'nombre_contraparte' => 'Arrendatario de prueba',
            'cargo_contraparte' => 'Titular',
            'fecha_inicio' => '2026-01-01',
            'estado' => $estado,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function crearBien(int $contrato, int $espacio, string $nombre): void
    {
        DB::table('inventario_arrendamiento')->insert([
            'id_contrato' => $contrato,
            'id_espacio' => $espacio,
            'nombre' => $nombre,
            'cantidad' => 1,
            'estado' => 'Bueno',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
