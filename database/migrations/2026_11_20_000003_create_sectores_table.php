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
        Schema::create('sectores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('predio_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->string('descripcion')->nullable();
            $table->timestamps();

            $table->unique(['predio_id', 'nombre']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sectores');
    }
};
