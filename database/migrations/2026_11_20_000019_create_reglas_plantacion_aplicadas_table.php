<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historial de las reglas evaluadas al guardar un ciclo. Se guarda una
     * copia de la configuración para que cambios posteriores no alteren el
     * resultado registrado en el pasado.
     */
    public function up(): void
    {
        Schema::create('reglas_plantacion_aplicadas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ciclo_id')->constrained('ciclos_cultivo')->restrictOnDelete();
            $table->foreignId('regla_id')->nullable()->constrained('reglas_plantacion')->nullOnDelete();
            $table->string('regla_tipo');
            $table->string('regla_nombre');
            $table->string('severidad');
            $table->string('resultado');
            $table->text('mensaje');
            $table->json('parametros')->nullable();
            $table->json('valores_evaluados')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['ciclo_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglas_plantacion_aplicadas');
    }
};
