<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contrato_inmueble', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_contrato');
            $table->unsignedBigInteger('id_inmueble');
            $table->timestamps();
            $table->unique(['id_contrato', 'id_inmueble']);
            $table->foreign('id_contrato')->references('id_contrato')->on('contratos')->cascadeOnDelete();
            $table->foreign('id_inmueble')->references('id_inmueble')->on('inmuebles')->cascadeOnDelete();
        });

        Schema::create('acta_contrato', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_acta');
            $table->unsignedBigInteger('id_contrato');
            $table->timestamps();
            $table->unique(['id_acta', 'id_contrato']);
            $table->foreign('id_acta')->references('id')->on('actas')->cascadeOnDelete();
            $table->foreign('id_contrato')->references('id_contrato')->on('contratos')->cascadeOnDelete();
        });

        Schema::create('acta_inmueble', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_acta');
            $table->unsignedBigInteger('id_inmueble');
            $table->timestamps();
            $table->unique(['id_acta', 'id_inmueble']);
            $table->foreign('id_acta')->references('id')->on('actas')->cascadeOnDelete();
            $table->foreign('id_inmueble')->references('id_inmueble')->on('inmuebles')->cascadeOnDelete();
        });

        if (Schema::hasTable('contratos') && Schema::hasTable('contrato_inmueble')) {
            $filas = DB::table('contratos')
                ->whereNotNull('id_inmueble')
                ->select(['id_contrato', 'id_inmueble'])
                ->get();

            foreach ($filas as $fila) {
                DB::table('contrato_inmueble')->insertOrIgnore([
                    'id_contrato' => $fila->id_contrato,
                    'id_inmueble' => $fila->id_inmueble,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (Schema::hasTable('actas') && Schema::hasTable('acta_contrato')) {
            $filas = DB::table('actas')
                ->whereNotNull('id_contrato')
                ->select(['id', 'id_contrato'])
                ->get();

            foreach ($filas as $fila) {
                DB::table('acta_contrato')->insertOrIgnore([
                    'id_acta' => $fila->id,
                    'id_contrato' => $fila->id_contrato,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (Schema::hasTable('actas') && Schema::hasTable('acta_inmueble')) {
            $filas = DB::table('actas')
                ->whereNotNull('inmueble_id')
                ->select(['id', 'inmueble_id'])
                ->get();

            foreach ($filas as $fila) {
                DB::table('acta_inmueble')->insertOrIgnore([
                    'id_acta' => $fila->id,
                    'id_inmueble' => $fila->inmueble_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('acta_inmueble');
        Schema::dropIfExists('acta_contrato');
        Schema::dropIfExists('contrato_inmueble');
    }
};
