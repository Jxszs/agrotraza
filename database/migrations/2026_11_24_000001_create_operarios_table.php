<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operarios', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre');
            $table->string('documento')->nullable();
            $table->string('telefono')->nullable();
            $table->string('email')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique('documento');
            $table->index('activo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operarios');
    }
};
