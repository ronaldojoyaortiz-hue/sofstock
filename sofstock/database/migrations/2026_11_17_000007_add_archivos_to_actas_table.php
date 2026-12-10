<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('actas') && ! Schema::hasColumn('actas', 'archivos')) {
            Schema::table('actas', function (Blueprint $table): void {
                $table->longText('archivos')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('actas') && Schema::hasColumn('actas', 'archivos')) {
            Schema::table('actas', function (Blueprint $table): void {
                $table->dropColumn('archivos');
            });
        }
    }
};
