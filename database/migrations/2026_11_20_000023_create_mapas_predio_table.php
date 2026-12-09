<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perímetro 2D del predio dibujado en el asistente de registro.
     */
    public function up(): void
    {
        Schema::create('mapas_predio', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('predio_id')->unique()->constrained('predios')->cascadeOnDelete();
            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->json('geojson');
            $table->text('geojson_crudo');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mapas_predio');
    }
};
