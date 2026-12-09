<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unidades de medida configurables. factor_base convierte una unidad a la
     * unidad base de su tipo (kg para masa, L para volumen, und para unidades).
     * Sólo se permiten conversiones dentro del mismo tipo.
     */
    public function up(): void
    {
        Schema::create('unidades_medida', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->string('simbolo');
            $table->string('tipo');
            $table->decimal('factor_base', 20, 6);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique('simbolo');
            $table->index(['activo', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unidades_medida');
    }
};
