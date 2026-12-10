<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actas', function (Blueprint $table) {
            $table->unsignedBigInteger('id_contrato')->nullable()->after('inmueble_id');
            $table->foreign('id_contrato')
                ->references('id_contrato')
                ->on('contratos')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('actas', function (Blueprint $table) {
            $table->dropForeign(['id_contrato']);
            $table->dropColumn('id_contrato');
        });
    }
};
