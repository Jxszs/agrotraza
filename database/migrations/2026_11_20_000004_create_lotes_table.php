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
        Schema::create('lotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sector_id')->constrained('sectores')->cascadeOnDelete();
            $table->string('nombre');
            $table->decimal('superficie', 12, 2)->nullable();
            $table->string('estado')->default('disponible');
            $table->timestamps();

            $table->unique(['sector_id', 'nombre']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lotes');
    }
};
