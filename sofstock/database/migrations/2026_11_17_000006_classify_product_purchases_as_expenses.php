<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('egresos_mensuales')) {
            DB::table('egresos_mensuales')
                ->where('tipo', 'inversion_producto')
                ->update(['tipo' => 'gasto']);
        }
    }

    public function down(): void
    {
        // Keep purchases classified as expenses; reversing this could misstate reports.
    }
};
