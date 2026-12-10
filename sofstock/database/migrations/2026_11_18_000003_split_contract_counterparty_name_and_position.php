<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table): void {
            $table->renameColumn('contraparte', 'nombre_contraparte');
        });

        Schema::table('contratos', function (Blueprint $table): void {
            $table->string('cargo_contraparte', 150)->nullable()->after('nombre_contraparte');
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table): void {
            $table->dropColumn('cargo_contraparte');
        });

        Schema::table('contratos', function (Blueprint $table): void {
            $table->renameColumn('nombre_contraparte', 'contraparte');
        });
    }
};
