<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auditorias', function (Blueprint $table): void {
            $table->unsignedBigInteger('actividad_id')->nullable()->after('entidad_id');
            $table->unsignedBigInteger('lote_id')->nullable()->after('actividad_id');
            $table->text('motivo')->nullable()->after('lote_id');

            $table->index(['actividad_id', 'fecha'], 'auditorias_actividad_fecha_index');
            $table->index(['lote_id', 'fecha'], 'auditorias_lote_fecha_index');
        });
    }

    public function down(): void
    {
        Schema::table('auditorias', function (Blueprint $table): void {
            $table->dropIndex('auditorias_actividad_fecha_index');
            $table->dropIndex('auditorias_lote_fecha_index');
            $table->dropColumn(['actividad_id', 'lote_id', 'motivo']);
        });
    }
};
