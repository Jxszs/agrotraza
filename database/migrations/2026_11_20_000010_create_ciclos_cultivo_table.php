<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('ciclos_cultivo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cultivo_id')->constrained()->restrictOnDelete();
            $table->foreignId('lote_id')->constrained()->restrictOnDelete();
            $table->foreignId('area_cultivo_id')->nullable()->constrained('areas_cultivo')->restrictOnDelete();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_plantacion')->nullable();
            $table->date('fecha_estimada_cosecha')->nullable();
            $table->date('fecha_finalizacion')->nullable();
            $table->decimal('superficie', 12, 2);
            $table->string('estado')->default('planificado');
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['lote_id', 'estado']);
            $table->index(['cultivo_id', 'fecha_inicio']);
            $table->index('area_cultivo_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ciclos_cultivo');
    }
};
