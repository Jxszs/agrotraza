<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predio_usuario', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('predio_id')->constrained('predios')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['predio_id', 'user_id'], 'predio_usuario_unique');
        });

        // Backfill no destructivo: conserva las asignaciones actuales de dueño
        // y mantiene el acceso operativo de los agrónomos ya existentes.
        $now = now()->toDateTimeString();

        $predios = DB::table('predios')->select('id', 'user_id')->get();

        foreach ($predios as $predio) {
            if ($predio->user_id !== null) {
                DB::table('predio_usuario')->insertOrIgnore([
                    'predio_id' => $predio->id,
                    'user_id' => $predio->user_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $ingenieros = DB::table('users')->where('role', 'ingeniero')->where('activo', true)->pluck('id');

        foreach ($predios as $predio) {
            foreach ($ingenieros as $userId) {
                DB::table('predio_usuario')->insertOrIgnore([
                    'predio_id' => $predio->id,
                    'user_id' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('predio_usuario');
    }
};
