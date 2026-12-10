<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lotes_productos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('id_producto')->constrained('productos', 'id')->cascadeOnDelete();
            $table->foreignId('id_proveedor')->nullable()->constrained('proveedores', 'id_proveedor')->nullOnDelete();
            $table->date('fecha_compra');
            $table->date('fecha_caducidad')->nullable();
            $table->decimal('cantidad_ingresada', 12, 2);
            $table->decimal('cantidad_disponible', 12, 2);
            $table->string('tipo', 20)->default('compra');
            $table->timestamps();

            $table->index(['id_producto', 'fecha_caducidad']);
            $table->index(['tipo', 'fecha_compra']);
        });

        $columnasProducto = ['id', 'stock_actual'];
        if (Schema::hasColumn('productos', 'id_proveedor')) {
            $columnasProducto[] = 'id_proveedor';
        }
        if (Schema::hasColumn('productos', 'fecha_caducidad')) {
            $columnasProducto[] = 'fecha_caducidad';
        }
        if (Schema::hasColumn('productos', 'fecha_registro')) {
            $columnasProducto[] = 'fecha_registro';
        }

        $lotesIniciales = [];

        DB::table('productos')
            ->get($columnasProducto)
            ->each(function (object $producto) use (&$lotesIniciales): void {
                $cantidadDanada = Schema::hasTable('mermas_productos')
                    ? (float) DB::table('mermas_productos')->where('id_producto', $producto->id)->sum('cantidad')
                    : 0;
                $cantidadDisponible = (float) $producto->stock_actual;
                if ($cantidadDisponible <= 0 && $cantidadDanada <= 0) {
                    return;
                }

                $fechaCompra = ! empty($producto->fecha_registro)
                    ? Carbon::parse($producto->fecha_registro)->toDateString()
                    : today()->toDateString();
                $loteId = DB::table('lotes_productos')->insertGetId([
                    'id_producto' => $producto->id,
                    'id_proveedor' => $producto->id_proveedor ?? null,
                    'fecha_compra' => $fechaCompra,
                    'fecha_caducidad' => $producto->fecha_caducidad ?? null,
                    'cantidad_ingresada' => $cantidadDisponible + $cantidadDanada,
                    'cantidad_disponible' => $cantidadDisponible,
                    'tipo' => 'saldo_inicial',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $lotesIniciales[$producto->id] = $loteId;
            });

        if (Schema::hasTable('mermas_productos') && ! Schema::hasColumn('mermas_productos', 'id_lote')) {
            Schema::table('mermas_productos', function (Blueprint $table): void {
                $table->foreignId('id_lote')
                    ->nullable()
                    ->after('id_producto')
                    ->constrained('lotes_productos')
                    ->nullOnDelete();
            });

            foreach ($lotesIniciales as $idProducto => $idLote) {
                DB::table('mermas_productos')
                    ->where('id_producto', $idProducto)
                    ->whereNull('id_lote')
                    ->update(['id_lote' => $idLote]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mermas_productos') && Schema::hasColumn('mermas_productos', 'id_lote')) {
            Schema::table('mermas_productos', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('id_lote');
            });
        }

        Schema::dropIfExists('lotes_productos');
    }
};
