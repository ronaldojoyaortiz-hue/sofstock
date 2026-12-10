<?php

namespace Tests\Feature;

use App\Http\Controllers\AlertaCaducidadController;
use App\Http\Controllers\BusquedaController;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AlertasCaducidadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-19 10:00:00');

        Schema::create('categorias', function (Blueprint $table): void {
            $table->id('id_categoria');
            $table->string('nombre');
            $table->text('descripcion')->nullable();
        });
        Schema::create('proveedores', function (Blueprint $table): void {
            $table->id('id_proveedor');
            $table->string('razon_social');
        });
        Schema::create('productos', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->unsignedBigInteger('id_categoria')->nullable();
            $table->unsignedBigInteger('id_proveedor')->nullable();
            $table->decimal('stock_actual', 12, 2)->default(0);
            $table->string('unidad_base')->nullable();
            $table->date('fecha_caducidad')->nullable();
        });
        Schema::create('lotes_productos', function (Blueprint $table): void {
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
        Schema::create('mermas_productos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_producto');
            $table->unsignedBigInteger('id_lote')->nullable();
            $table->decimal('cantidad', 12, 2);
        });
        Schema::create('usuarios', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('correo');
            $table->string('contrasena')->nullable();
            $table->unsignedBigInteger('id_rol')->nullable();
            $table->boolean('activo')->default(true);
        });
        Schema::create('permission_roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });
        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();
            $table->unique(['name', 'guard_name']);
        });
        Schema::create('role_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->primary(['permission_id', 'role_id']);
        });
        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['role_id', 'model_id', 'model_type']);
        });
        Schema::create('model_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->primary(['permission_id', 'model_id', 'model_type']);
        });
        Schema::create('notificaciones', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('usuario_emisor_id')->nullable();
            $table->unsignedBigInteger('id_producto')->nullable();
            $table->string('titulo', 150);
            $table->text('mensaje');
            $table->string('tipo', 30);
            $table->dateTime('fecha_evento')->nullable();
            $table->json('datos')->nullable();
            $table->timestamps();
        });
        Schema::create('notificacion_usuario', function (Blueprint $table): void {
            $table->unsignedBigInteger('id_notificacion');
            $table->unsignedBigInteger('id_usuario');
            $table->dateTime('leida_at')->nullable();
            $table->dateTime('oculta_at')->nullable();
            $table->timestamps();
            $table->primary(['id_notificacion', 'id_usuario']);
        });
        Schema::create('auditorias', function (Blueprint $table): void {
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
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Carbon::setTestNow();

        foreach ([
            'auditorias',
            'notificacion_usuario',
            'notificaciones',
            'model_has_permissions',
            'model_has_roles',
            'role_has_permissions',
            'permissions',
            'permission_roles',
            'usuarios',
            'mermas_productos',
            'lotes_productos',
            'productos',
            'proveedores',
            'categorias',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_caducidad_appears_in_global_search_for_roles_with_access(): void
    {
        $usuario = \Mockery::mock(Usuario::class);
        $usuario->shouldReceive('esAdministrador')->andReturn(false);
        $usuario->shouldReceive('can')
            ->withAnyArgs()
            ->andReturnUsing(fn (string $permiso): bool => in_array($permiso, [
                'acceder alertas_caducidad',
                'ver alertas_caducidad',
            ], true));

        $request = Request::create('/buscar?q=caducidad');
        $request->setUserResolver(fn () => $usuario);
        $vista = app(BusquedaController::class)->index($request);
        $resultado = collect($vista->getData()['results'])->firstWhere('titulo', 'Caducidad');

        $this->assertNotNull($resultado);
        $this->assertSame(route('alertas.caducidad.index'), $resultado->url);
    }

    public function test_global_search_returns_module_links_without_matching_records(): void
    {
        DB::table('categorias')->insert(['nombre' => 'Categoria de prueba']);

        $usuario = \Mockery::mock(Usuario::class);
        $usuario->shouldReceive('esAdministrador')->andReturn(false);
        $usuario->shouldReceive('can')
            ->withAnyArgs()
            ->andReturnUsing(fn (string $permiso): bool => in_array($permiso, [
                'acceder categorias',
                'ver categorias',
            ], true));

        $request = Request::create('/buscar?q=categoria');
        $request->setUserResolver(fn () => $usuario);
        $resultados = app(BusquedaController::class)->index($request)->getData()['results'];

        $this->assertCount(1, $resultados);
        $this->assertSame('Módulo', $resultados->first()->tipo);
        $this->assertSame('Categorías', $resultados->first()->titulo);
    }

    public function test_expiration_screen_and_pdf_split_expired_and_upcoming_stock(): void
    {
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Alimentos']);
        $proveedor = DB::table('proveedores')->insertGetId(['razon_social' => 'Proveedor Uno']);

        $crearProducto = function (string $nombre, string $fecha, int $cantidad) use ($categoria, $proveedor): Producto {
            $producto = Producto::query()->create([
                'nombre' => $nombre,
                'id_categoria' => $categoria,
                'id_proveedor' => $proveedor,
                'stock_actual' => $cantidad,
                'unidad_base' => 'unidades',
                'fecha_caducidad' => $fecha,
            ]);
            if ($cantidad > 0) {
                DB::table('lotes_productos')->insert([
                    'id_producto' => $producto->id,
                    'id_proveedor' => $proveedor,
                    'fecha_compra' => '2026-11-01',
                    'fecha_caducidad' => $fecha,
                    'cantidad_ingresada' => $cantidad,
                    'cantidad_disponible' => $cantidad,
                    'tipo' => 'compra',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $producto;
        };

        $crearProducto('Vencido', '2026-11-18', 4);
        $crearProducto('Vence hoy', '2026-11-19', 2);
        $crearProducto('Vence en 30 días', '2026-12-19', 1);
        $crearProducto('Fuera del rango', '2026-12-20', 3);
        $crearProducto('Sin existencias', '2026-11-18', 0);

        $controlador = app(AlertaCaducidadController::class);
        $vista = $controlador->index(Request::create('/alertas/caducidad'));
        $this->assertCount(1, $vista->getData()['productosVencidos']);
        $this->assertCount(2, $vista->getData()['productosPorVencer']);
        $this->assertSame('Alimentos', $vista->getData()['productosVencidos']->first()->producto->categoria->nombre);
        $this->assertSame('Proveedor Uno', $vista->getData()['productosVencidos']->first()->proveedor->razon_social);
        $contenidoVista = $vista->render();
        $this->assertStringContainsString('Fecha de caducidad', $contenidoVista);
        $this->assertStringNotContainsString('>Proveedor</th>', $contenidoVista);
        $this->assertStringNotContainsString('>Categoría</th>', $contenidoVista);
        $this->assertStringContainsString('Cantidad comprada', $contenidoVista);
        $this->assertStringContainsString('Cantidad vencida', $contenidoVista);
        $this->assertStringContainsString('Cantidad dañada', $contenidoVista);
        $this->assertSame(2, substr_count($contenidoVista, '>Acciones</th>'));
        $this->assertSame(3, substr_count($contenidoVista, 'title="Ver producto en PDF"'));
        $this->assertSame(3, substr_count($contenidoVista, 'title="Eliminar producto"'));
        $this->assertSame(2, substr_count($contenidoVista, 'data-ordering="false"'));
        $this->assertStringNotContainsString('title="Editar producto"', $contenidoVista);

    }

    public function test_caducidad_pdf_returns_pdf_bytes(): void
    {
        $pdf = app(AlertaCaducidadController::class)->pdf();

        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_upcoming_expiration_notification_is_sent_once_to_roles_assigned_by_admin(): void
    {
        $categoria = DB::table('categorias')->insertGetId(['nombre' => 'Alimentos']);
        $proveedor = DB::table('proveedores')->insertGetId(['razon_social' => 'Proveedor Uno']);
        $producto = Producto::query()->create([
            'nombre' => 'Leche',
            'id_categoria' => $categoria,
            'id_proveedor' => $proveedor,
            'stock_actual' => 6,
            'unidad_base' => 'litros',
            'fecha_caducidad' => '2026-11-20',
        ]);
        foreach ([4, 2] as $cantidad) {
            DB::table('lotes_productos')->insert([
                'id_producto' => $producto->id,
                'id_proveedor' => $proveedor,
                'fecha_compra' => '2026-11-01',
                'fecha_caducidad' => '2026-11-20',
                'cantidad_ingresada' => $cantidad,
                'cantidad_disponible' => $cantidad,
                'tipo' => 'compra',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        $rolAutorizado = Role::create(['name' => 'inventario', 'guard_name' => 'web']);
        $rolSinAcceso = Role::create(['name' => 'ventas', 'guard_name' => 'web']);
        $permisos = collect([
            'acceder alertas_caducidad',
            'ver alertas_caducidad',
            'acceder notificaciones',
            'ver notificaciones',
        ])->map(fn (string $name) => Permission::create(['name' => $name, 'guard_name' => 'web']));
        $rolAutorizado->givePermissionTo($permisos);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $autorizado = Usuario::query()->create([
            'nombre' => 'Ana',
            'apellido' => 'Inventario',
            'correo' => 'ana@example.test',
            'contrasena' => 'password',
            'activo' => true,
        ]);
        $noAutorizado = Usuario::query()->create([
            'nombre' => 'Luis',
            'apellido' => 'Ventas',
            'correo' => 'luis@example.test',
            'contrasena' => 'password',
            'activo' => true,
        ]);
        $autorizado->assignRole($rolAutorizado);
        $noAutorizado->assignRole($rolSinAcceso);

        Artisan::call('alertas:caducidad');
        Artisan::call('alertas:caducidad');

        $this->assertDatabaseCount('notificaciones', 2);
        $this->assertDatabaseHas('notificaciones', [
            'id_producto' => $producto->id,
            'tipo' => 'caducidad',
        ]);
        $datosNotificaciones = DB::table('notificaciones')->pluck('datos')
            ->map(fn (string $datos): array => json_decode($datos, true));
        $this->assertCount(2, $datosNotificaciones->pluck('lote_id')->unique());
        foreach ($datosNotificaciones as $datosNotificacion) {
            $this->assertSame('Proveedor Uno', $datosNotificacion['proveedor']);
            $this->assertSame('Alimentos', $datosNotificacion['categoria']);
            $this->assertSame('2026-11-20', $datosNotificacion['fecha_caducidad']);
            $this->assertContains((float) $datosNotificacion['cantidad'], [4.0, 2.0]);
        }
        $this->assertDatabaseHas('notificacion_usuario', [
            'id_usuario' => $autorizado->id,
        ]);
        $this->assertDatabaseMissing('notificacion_usuario', [
            'id_usuario' => $noAutorizado->id,
        ]);

        $rolSinAcceso->givePermissionTo($permisos);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Artisan::call('alertas:caducidad');

        $this->assertDatabaseCount('notificaciones', 2);
        $this->assertDatabaseHas('notificacion_usuario', [
            'id_notificacion' => 1,
            'id_usuario' => $noAutorizado->id,
        ]);
    }
}
