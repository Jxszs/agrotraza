<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ciclos_cultivo', function (Blueprint $table): void {
            $table->string('temporada')->nullable()->after('fecha_inicio');

            $table->index(['lote_id', 'cultivo_id', 'temporada'], 'ciclos_temporada_index');
        });
    }

    public function down(): void
    {
        Schema::table('ciclos_cultivo', function (Blueprint $table): void {
            $table->dropIndex('ciclos_temporada_index');
            $table->dropColumn('temporada');
        });
    }
};
