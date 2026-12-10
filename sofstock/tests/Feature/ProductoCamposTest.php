<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\ExigirPreguntaSeguridad;
use App\Http\Middleware\Permiso;
use App\Models\Producto;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ProductoCamposTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([
            Authenticate::class,
            EnsureAccountActive::class,
            ExigirPreguntaSeguridad::class,
            Permiso::class,
        ]);
        View::share('errors', new ViewErrorBag);

        Schema::create('categorias', function (Blueprint $table) {
            $table->id('id_categoria');
            $table->string('nombre');
            $table->boolean('activa')->default(true);
        });

        Schema::create('proveedores', function (Blueprint $table) {
            $table->id('id_proveedor');
            $table->string('razon_social');
        });

        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->string('marca', 100)->nullable();
            $table->unsignedBigInteger('id_categoria');
            $table->unsignedBigInteger('id_proveedor')->nullable();
            $table->decimal('stock_actual', 12, 2)->default(0);
            $table->decimal('stock_minimo', 12, 2)->default(0);
            $table->string('unidad_base')->nullable();
            $table->decimal('precio_base', 12, 2)->default(0);
            $table->decimal('precio_compra', 12, 2)->nullable();
            $table->boolean('activo')->default(true);
            $table->date('fecha_caducidad')->nullable();
            $table->timestamp('fecha_registro')->nullable();
            $table->timestamp('fecha_actualizacion')->nullable();
        });

        Schema::create('lotes_productos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_producto');
            $table->unsignedBigInteger('id_proveedor')->nullable();
            $table->date('fecha_compra');
            $table->date('fecha_caducidad')->nullable();
            $table->decimal('cantidad_ingresada', 12, 2);
            $table->decimal('cantidad_disponible', 12, 2);
            $table->string('tipo', 20)->default('compra');
            $table->timestamps();
        });

        Schema::create('mermas_productos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_producto');
            $table->unsignedBigInteger('id_lote')->nullable();
            $table->decimal('cantidad', 12, 2);
        });

        Schema::create('auditorias', function (Blueprint $table) {
            $table->id('id_auditoria');
            $table->unsignedBigInteger('id_usuario')->nullable();
            $table->string('accion');
            $table->string('modulo');
            $table->text('descripcion');
            $table->string('tabla_afectada')->nullable();
            $table->string('id_registro_afectado')->nullable();
            $table->json('datos_anteriores')->nullable();
            $table->json('datos_nuevos')->nullable();
            $table->string('motivo')->nullable();
            $table->string('direccion_ip')->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('productos');
        Schema::dropIfExists('mermas_productos');
        Schema::dropIfExists('lotes_productos');
        Schema::dropIfExists('auditorias');
        Schema::dropIfExists('proveedores');
        Schema::dropIfExists('categorias');

        parent::tearDown();
    }

    public function test_crear_y_listar_producto_con_marca_y_estado(): void
    {
        $categoriaId = $this->crearCategoria();

        $this->get(route('productos.create'))
            ->assertOk()
            ->assertSee('Precio de compra')
            ->assertSee('Cantidad comprada inicial');

        $this->post(route('productos.store'), [
            'nombre' => 'Teclado',
            'descripcion' => 'Teclado mecánico',
            'marca' => 'SofTech',
            'id_categoria' => $categoriaId,
            'cantidad_comprada' => 8,
            'precio_base' => 120,
            'precio_compra' => 75,
            'fecha_caducidad' => '2027-12-31',
        ])->assertRedirect(route('productos.index'))
            ->assertSessionHasNoErrors();

        $producto = Producto::firstOrFail();
        $this->assertSame('SofTech', $producto->marca);
        $this->assertSame('75.00', $producto->precio_compra);
        $this->assertSame(8.0, (float) $producto->stock_actual);
        $this->assertDatabaseHas('lotes_productos', [
            'id_producto' => $producto->id,
            'cantidad_ingresada' => 8,
            'cantidad_disponible' => 8,
            'tipo' => 'compra',
            'fecha_caducidad' => '2027-12-31 00:00:00',
        ]);
        $this->assertTrue($producto->activo);
        $this->assertSame('2027-12-31', $producto->fecha_caducidad->format('Y-m-d'));
        $this->assertSame('Disponible', $producto->estado);

        $this->get(route('productos.index'))
            ->assertOk()
            ->assertSee('ID')
            ->assertSee('Cantidad comprada')
            ->assertSee('Cantidad disponible')
            ->assertSee('Cantidad dañada')
            ->assertSee('name="buscar_por"', false)
            ->assertSee('name="buscar"', false)
            ->assertSee('data-datatable')
            ->assertSee('Todos los campos')
            ->assertSee('Estado')
            ->assertSee('Disponible');
    }

    public function test_buscar_producto_por_id_nombre_y_marca(): void
    {
        $categoriaId = $this->crearCategoria();
        $arroz = Producto::create([
            'nombre' => 'Arroz',
            'id_categoria' => $categoriaId,
            'stock_actual' => 5,
            'precio_base' => 10,
        ]);
        Producto::create([
            'nombre' => 'Avena',
            'marca' => 'SofTech',
            'id_categoria' => $categoriaId,
            'stock_actual' => 3,
            'precio_base' => 12,
        ]);

        $this->get(route('productos.index', ['buscar' => 'Arroz']))
            ->assertOk()
            ->assertSee('Arroz')
            ->assertDontSee('Avena');

        $this->get(route('productos.index', ['buscar' => 'Arroz', 'buscar_por' => 'nombre']))
            ->assertOk()
            ->assertSee('Arroz')
            ->assertDontSee('Avena');

        $this->get(route('productos.index', ['buscar' => (string) $arroz->id, 'buscar_por' => 'id']))
            ->assertOk()
            ->assertSee('Arroz')
            ->assertDontSee('Avena');

        $this->get(route('productos.index', ['buscar' => 'SofTech', 'buscar_por' => 'marca']))
            ->assertOk()
            ->assertSee('Avena')
            ->assertDontSee('Arroz');
    }

    public function test_listado_de_productos_muestra_tabla_datatables(): void
    {
        $categoriaId = $this->crearCategoria();
        Producto::create([
            'nombre' => 'Cable USB',
            'id_categoria' => $categoriaId,
            'stock_actual' => 4,
            'precio_base' => 15,
        ]);

        $this->get(route('productos.index', ['draw' => 1]))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonPath('data.0.1', 'Cable USB');
    }

    public function test_editar_producto_registra_una_nueva_compra_por_lote(): void
    {
        $categoriaId = $this->crearCategoria();
        $producto = Producto::create([
            'nombre' => 'Mouse',
            'id_categoria' => $categoriaId,
            'stock_actual' => 3,
            'precio_base' => 50,
            'precio_compra' => 30,
            'activo' => true,
            'fecha_caducidad' => '2027-01-01',
        ]);
        DB::table('lotes_productos')->insert([
            'id_producto' => $producto->id,
            'fecha_compra' => '2026-01-01',
            'fecha_caducidad' => '2027-01-01',
            'cantidad_ingresada' => 3,
            'cantidad_disponible' => 3,
            'tipo' => 'compra',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->put(route('productos.update', $producto->id), [
            'nombre' => 'Mouse inalámbrico',
            'descripcion' => 'Mouse actualizado',
            'marca' => 'SofTech',
            'id_categoria' => $categoriaId,
            'precio_base' => 60,
            'precio_compra' => 35,
            'nueva_compra' => 2,
            'fecha_caducidad_compra' => '2028-01-01',
        ])->assertRedirect(route('productos.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'marca' => 'SofTech',
            'activo' => 1,
            'stock_actual' => 5,
        ]);
        $productoActualizado = $producto->fresh();
        $this->assertSame('2027-01-01', $productoActualizado->fecha_caducidad->format('Y-m-d'));
        $this->assertSame('Disponible', $productoActualizado->estado);
        $this->assertDatabaseHas('lotes_productos', [
            'id_producto' => $producto->id,
            'cantidad_ingresada' => 2,
            'cantidad_disponible' => 2,
            'fecha_caducidad' => '2028-01-01 00:00:00',
            'tipo' => 'compra',
        ]);

        $this->get(route('productos.edit', $producto->id))
            ->assertOk()
            ->assertSee('Precio de compra')
            ->assertSee('Historial de compras y lotes');
    }

    private function crearCategoria(): int
    {
        return (int) DB::table('categorias')->insertGetId([
            'nombre' => 'Accesorios',
            'activa' => true,
        ], 'id_categoria');
    }
}
