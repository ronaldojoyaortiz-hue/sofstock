<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos', function (Blueprint $table): void {
            $table->text('objeto')->nullable()->after('observaciones');
            $table->text('obligaciones')->nullable()->after('objeto');
            $table->text('clausulas')->nullable()->after('obligaciones');
            $table->string('lugar_firma', 150)->nullable()->after('clausulas');
        });
    }

    public function down(): void
    {
        Schema::table('contratos', function (Blueprint $table): void {
            $table->dropColumn(['objeto', 'obligaciones', 'clausulas', 'lugar_firma']);
        });
    }
};
