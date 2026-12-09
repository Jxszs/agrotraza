<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Producción real registrada. Se permiten varias cosechas parciales por
     * ciclo; el total es la suma convertida a la unidad base del tipo.
     */
    public function up(): void
    {
        Schema::create('producciones_reales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ciclo_id')->constrained('ciclos_cultivo')->restrictOnDelete();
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
        Schema::dropIfExists('producciones_reales');
    }
};
