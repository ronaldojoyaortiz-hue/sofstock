<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table): void {
            $table->foreignId('id_arrendatario')
                ->nullable()
                ->after('id_inmueble')
                ->constrained('usuarios')
                ->nullOnDelete();
        });

        Schema::create('espacios_inmueble', function (Blueprint $table): void {
            $table->id('id_espacio');
            $table->foreignId('id_inmueble')
                ->constrained('inmuebles', 'id_inmueble')
                ->restrictOnDelete();
            $table->string('nombre', 100);
            $table->text('descripcion')->nullable();
            $table->timestamps();
            $table->unique(['id_inmueble', 'nombre']);
        });

        Schema::create('inventario_arrendamiento', function (Blueprint $table): void {
            $table->id('id_inventario');
            $table->foreignId('id_contrato')
                ->constrained('contratos', 'id_contrato')
                ->restrictOnDelete();
            $table->foreignId('id_espacio')
                ->nullable()
                ->constrained('espacios_inmueble', 'id_espacio')
                ->restrictOnDelete();
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->decimal('cantidad', 12, 2)->default(1);
            $table->string('unidad', 30)->nullable();
            $table->string('estado', 30)->default('Bueno');
            $table->text('observaciones')->nullable();
            $table->timestamps();
            $table->index(['id_contrato', 'id_espacio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventario_arrendamiento');
        Schema::dropIfExists('espacios_inmueble');

        Schema::table('contratos', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('id_arrendatario');
        });
    }
};
