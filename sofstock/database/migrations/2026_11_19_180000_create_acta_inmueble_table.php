<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('acta_inmueble')) {
            Schema::create('acta_inmueble', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('id_acta');
                $table->unsignedBigInteger('id_inmueble');
                $table->timestamps();
                $table->unique(['id_acta', 'id_inmueble']);
                $table->foreign('id_acta')->references('id')->on('actas')->cascadeOnDelete();
                $table->foreign('id_inmueble')->references('id_inmueble')->on('inmuebles')->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('acta_inmueble') && Schema::hasTable('actas')) {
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
    }
};
