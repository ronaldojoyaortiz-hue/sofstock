<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('productos', 'precio_compra')) {
            Schema::table('productos', function (Blueprint $table): void {
                $table->decimal('precio_compra', 12, 2)->nullable()->after('precio_base');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('productos', 'precio_compra')) {
            Schema::table('productos', function (Blueprint $table): void {
                $table->dropColumn('precio_compra');
            });
        }
    }
};
