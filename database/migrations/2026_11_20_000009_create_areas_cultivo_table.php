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
        Schema::create('areas_cultivo', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lote_id')->constrained()->restrictOnDelete();
            $table->string('nombre');
            $table->decimal('superficie', 12, 2)->nullable();
            $table->text('descripcion')->nullable();
            $table->timestamps();

            $table->unique(['lote_id', 'nombre']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('areas_cultivo');
    }
};
