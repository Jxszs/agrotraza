<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo configurable de recursos. No contiene recomendaciones
     * agronómicas: sólo categorías, unidad y un parámetro opcional que el
     * usuario decide cargar.
     */
    public function up(): void
    {
        Schema::create('recursos', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->string('tipo');
            $table->foreignId('unidad_id')->constrained('unidades_medida')->restrictOnDelete();
            $table->decimal('dosis_referencia', 14, 4)->nullable();
            $table->boolean('activo')->default(true);
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['activo', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recursos');
    }
};
