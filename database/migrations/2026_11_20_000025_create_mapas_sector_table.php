<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Geometría 2D de cada sector dibujado dentro del perímetro del predio.
     */
    public function up(): void
    {
        Schema::create('mapas_sector', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sector_id')->unique()->constrained('sectores')->cascadeOnDelete();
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
        Schema::dropIfExists('mapas_sector');
    }
};
