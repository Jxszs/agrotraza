<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reglas configurables por el usuario. Los valores numéricos siempre se
     * introducen explícitamente: el sistema no aporta dosis ni parámetros
     * agronómicos predeterminados.
     */
    public function up(): void
    {
        Schema::create('reglas_plantacion', function (Blueprint $table): void {
            $table->id();
            $table->string('tipo')->unique();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->string('severidad');
            $table->json('parametros')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['activo', 'severidad']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reglas_plantacion');
    }
};
