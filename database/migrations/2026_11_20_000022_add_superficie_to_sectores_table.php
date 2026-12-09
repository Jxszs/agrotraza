<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La superficie del sector se calcula desde su geometría en el asistente
     * de trazado. Se conserva como estimación, nunca como medición certificada.
     */
    public function up(): void
    {
        Schema::table('sectores', function (Blueprint $table): void {
            $table->decimal('superficie', 12, 2)->nullable()->after('descripcion');
        });
    }

    public function down(): void
    {
        Schema::table('sectores', function (Blueprint $table): void {
            $table->dropColumn('superficie');
        });
    }
};
