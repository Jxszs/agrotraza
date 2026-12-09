<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Snapshot inmutable de la dosis estimada por recurso y ciclo. Guarda
     * superficie, dosis, unidad y factor para no alterar el histórico.
     */
    public function up(): void
    {
        Schema::create('estimaciones_recurso', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ciclo_id')->constrained('ciclos_cultivo')->restrictOnDelete();
            $table->foreignId('recurso_id')->constrained('recursos')->restrictOnDelete();
            $table->foreignId('unidad_id')->constrained('unidades_medida')->restrictOnDelete();
            $table->decimal('superficie_ha', 12, 2);
            $table->decimal('dosis', 14, 4);
            $table->decimal('cantidad_estimada', 18, 4);
            $table->decimal('factor_base', 20, 6);
            $table->decimal('cantidad_base', 18, 4);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['ciclo_id', 'recurso_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estimaciones_recurso');
    }
};
