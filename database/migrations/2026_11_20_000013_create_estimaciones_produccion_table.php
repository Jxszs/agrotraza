<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada estimación es un snapshot inmutable: se conserva la superficie, el
     * rendimiento, la unidad y el factor de conversión usados en su momento.
     * Una nueva estimación crea un registro nuevo, nunca sobrescribe otra.
     */
    public function up(): void
    {
        Schema::create('estimaciones_produccion', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ciclo_id')->constrained('ciclos_cultivo')->restrictOnDelete();
            $table->foreignId('unidad_id')->constrained('unidades_medida')->restrictOnDelete();
            $table->decimal('superficie_ha', 12, 2);
            $table->decimal('rendimiento', 14, 4);
            $table->decimal('produccion_estimada', 18, 4);
            $table->decimal('factor_base', 20, 6);
            $table->decimal('produccion_base', 18, 4);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['ciclo_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estimaciones_produccion');
    }
};
