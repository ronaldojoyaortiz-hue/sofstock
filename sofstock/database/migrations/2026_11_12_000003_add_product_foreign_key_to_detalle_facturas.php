<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FOREIGN_KEY = 'detalle_facturas_id_producto_foreign';

    public function up(): void
    {
        if (! Schema::hasTable('detalle_facturas') || ! Schema::hasTable('productos')) {
            throw new RuntimeException('No se puede relacionar detalle_facturas con productos porque falta una de las tablas.');
        }

        $existing = DB::table('information_schema.KEY_COLUMN_USAGE')
            ->select(['REFERENCED_TABLE_NAME', 'REFERENCED_COLUMN_NAME'])
            ->where('CONSTRAINT_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', 'detalle_facturas')
            ->where('COLUMN_NAME', 'id_producto')
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->first();

        if ($existing) {
            if ($existing->REFERENCED_TABLE_NAME === 'productos' && $existing->REFERENCED_COLUMN_NAME === 'id') {
                return;
            }

            throw new RuntimeException('detalle_facturas.id_producto ya tiene una clave foránea hacia otra columna; no se modificó para evitar alterar datos.');
        }

        $orphanCount = DB::table('detalle_facturas as detalle')
            ->leftJoin('productos as producto', 'producto.id', '=', 'detalle.id_producto')
            ->whereNull('producto.id')
            ->count();

        if ($orphanCount > 0) {
            throw new RuntimeException("No se agregó la clave foránea: existen {$orphanCount} detalles con productos inexistentes. No se modificó ningún registro.");
        }

        Schema::table('detalle_facturas', function (Blueprint $table): void {
            $table->foreign('id_producto', self::FOREIGN_KEY)
                ->references('id')
                ->on('productos')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        $exists = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', 'detalle_facturas')
            ->where('CONSTRAINT_NAME', self::FOREIGN_KEY)
            ->where('CONSTRAINT_TYPE', 'FOREIGN KEY')
            ->exists();

        if ($exists) {
            Schema::table('detalle_facturas', function (Blueprint $table): void {
                $table->dropForeign(self::FOREIGN_KEY);
            });
        }
    }
};
