<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campos adicionales de los eventos del MVP. Todas las columnas son
 * nullable para conservar las actividades históricas sin reescribirlas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actividades', function (Blueprint $table): void {
            $table->foreignId('operario_id')->nullable()->after('operario')->constrained('operarios')->nullOnDelete();
            $table->time('hora')->nullable()->after('fecha');
            $table->decimal('cantidad', 18, 4)->nullable()->after('observaciones');
            $table->foreignId('unidad_id')->nullable()->after('cantidad')->constrained('unidades_medida')->nullOnDelete();
            $table->foreignId('cosecha_id')->nullable()->after('unidad_id')->constrained('actividades')->nullOnDelete();
            $table->foreignId('evaluado_por_id')->nullable()->after('cosecha_id')->constrained('users')->nullOnDelete();
            $table->string('resultado')->nullable()->after('evaluado_por_id');

            $table->index('operario_id');
            $table->index('cosecha_id');
        });
    }

    public function down(): void
    {
        Schema::table('actividades', function (Blueprint $table): void {
            $table->dropIndex(['operario_id']);
            $table->dropIndex(['cosecha_id']);
            $table->dropForeign(['operario_id']);
            $table->dropForeign(['unidad_id']);
            $table->dropForeign(['cosecha_id']);
            $table->dropForeign(['evaluado_por_id']);
            $table->dropColumn([
                'operario_id',
                'hora',
                'cantidad',
                'unidad_id',
                'cosecha_id',
                'evaluado_por_id',
                'resultado',
            ]);
        });
    }
};
