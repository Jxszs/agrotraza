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
        Schema::create('respaldos', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('fecha')->useCurrent();
            $table->string('responsable');
            $table->string('estado')->default('completado');
            $table->string('ruta_archivo')->nullable();
            $table->unsignedBigInteger('tamano_bytes')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index('fecha');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('respaldos');
    }
};
