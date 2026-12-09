<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Consumo real de recursos. Se permiten varios usos por recurso y ciclo;
     * la comparación siempre normaliza a la unidad base del mismo tipo.
     */
    public function up(): void
    {
        Schema::create('usos_recurso', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ciclo_id')->constrained('ciclos_cultivo')->restrictOnDelete();
            $table->foreignId('recurso_id')->constrained('recursos')->restrictOnDelete();
            $table->foreignId('unidad_id')->constrained('unidades_medida')->restrictOnDelete();
            $table->decimal('cantidad', 18, 4);
            $table->decimal('factor_base', 20, 6);
            $table->decimal('cantidad_base', 18, 4);
            $table->date('fecha');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['ciclo_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usos_recurso');
    }
};
