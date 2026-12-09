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
        Schema::table('actividades', function (Blueprint $table): void {
            $table->foreignId('ciclo_id')
                ->nullable()
                ->after('lote_id')
                ->constrained('ciclos_cultivo')
                ->restrictOnDelete();

            $table->index(['ciclo_id', 'fecha']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('actividades', function (Blueprint $table): void {
            $table->dropIndex(['ciclo_id', 'fecha']);
            $table->dropForeign(['ciclo_id']);
        });

        Schema::table('actividades', function (Blueprint $table): void {
            $table->dropColumn('ciclo_id');
        });
    }
};
