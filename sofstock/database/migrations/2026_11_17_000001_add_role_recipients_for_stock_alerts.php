<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('producto_alerta_stock_rol')) {
            Schema::create('producto_alerta_stock_rol', function (Blueprint $table): void {
                $table->foreignId('id_producto')->constrained('productos')->cascadeOnDelete();
                $table->foreignId('id_rol')->constrained('roles', 'id_rol')->cascadeOnDelete();
                $table->timestamps();
                $table->primary(['id_producto', 'id_rol']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('producto_alerta_stock_rol');
    }
};
