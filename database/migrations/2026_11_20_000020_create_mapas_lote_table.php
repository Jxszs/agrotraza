<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mapa 2D manual por lote. Se guarda GeoJSON validado en columnas JSON y
     * texto; nunca se usa para modificar la superficie original del lote.
     */
    public function up(): void
    {
        Schema::create('mapas_lote', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lote_id')->unique()->constrained('lotes')->cascadeOnDelete();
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
        Schema::dropIfExists('mapas_lote');
    }
};
