<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historial inmutable del perímetro del predio.
     */
    public function up(): void
    {
        Schema::create('versiones_mapa_predio', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('mapa_predio_id')->nullable()->constrained('mapas_predio')->nullOnDelete();
            $table->unsignedInteger('numero_version');
            $table->json('geojson');
            $table->text('geojson_crudo');
            $table->string('motivo');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['mapa_predio_id', 'numero_version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versiones_mapa_predio');
    }
};
