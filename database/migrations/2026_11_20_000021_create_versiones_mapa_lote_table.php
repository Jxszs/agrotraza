<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historial inmutable de geometrías. Cada versión conserva el GeoJSON que
     * existía antes de una edición, quién la editó y el motivo registrado.
     */
    public function up(): void
    {
        Schema::create('versiones_mapa_lote', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mapa_lote_id')->nullable()->constrained('mapas_lote')->nullOnDelete();
            $table->unsignedInteger('numero_version');
            $table->json('geojson');
            $table->text('geojson_crudo');
            $table->string('motivo');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['mapa_lote_id', 'numero_version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versiones_mapa_lote');
    }
};
