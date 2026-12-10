<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notificacion_usuario', function (Blueprint $table): void {
            $table->dateTime('oculta_at')->nullable()->after('leida_at');
            $table->index(['id_usuario', 'oculta_at']);
        });
    }

    public function down(): void
    {
        Schema::table('notificacion_usuario', function (Blueprint $table): void {
            $table->dropIndex('notificacion_usuario_id_usuario_oculta_at_index');
            $table->dropColumn('oculta_at');
        });
    }
};
