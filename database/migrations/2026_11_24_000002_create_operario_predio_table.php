<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operario_predio', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('operario_id')->constrained('operarios')->cascadeOnDelete();
            $table->foreignId('predio_id')->constrained('predios')->cascadeOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->timestamps();

            $table->unique(['operario_id', 'predio_id', 'fecha_inicio'], 'operario_predio_vigencia_unique');
            $table->index(['predio_id', 'fecha_inicio', 'fecha_fin'], 'operario_predio_vigencia_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operario_predio');
    }
};
