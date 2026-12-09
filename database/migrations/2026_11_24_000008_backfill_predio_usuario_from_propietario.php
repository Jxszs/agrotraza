<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Conserva el acceso histórico de los dueños cuyo nombre era único. Los
     * nombres repetidos no se asignan: requieren identificación explícita.
     */
    public function up(): void
    {
        $nombresUnicos = $this->nombresUnicos();

        if ($nombresUnicos->isEmpty()) {
            return;
        }

        $ahora = now()->toDateTimeString();

        DB::table('predios')
            ->join('users', 'users.name', '=', 'predios.propietario')
            ->where('users.role', 'propietario')
            ->whereIn('predios.propietario', $nombresUnicos)
            ->whereNull('predios.user_id')
            ->select('predios.id as predio_id', 'users.id as user_id')
            ->orderBy('predios.id')
            ->get()
            ->each(function (object $asignacion) use ($ahora): void {
                DB::table('predio_usuario')->insertOrIgnore([
                    'predio_id' => $asignacion->predio_id,
                    'user_id' => $asignacion->user_id,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            });
    }

    public function down(): void
    {
        $nombresUnicos = $this->nombresUnicos();

        if ($nombresUnicos->isEmpty()) {
            return;
        }

        $ids = DB::table('predio_usuario')
            ->join('users', 'users.id', '=', 'predio_usuario.user_id')
            ->join('predios', 'predios.id', '=', 'predio_usuario.predio_id')
            ->where('users.role', 'propietario')
            ->whereNull('predios.user_id')
            ->whereColumn('users.name', 'predios.propietario')
            ->whereIn('predios.propietario', $nombresUnicos)
            ->pluck('predio_usuario.id');

        DB::table('predio_usuario')->whereIn('id', $ids)->delete();
    }

    /** @return Collection<int, string> */
    private function nombresUnicos(): Collection
    {
        return DB::table('users')
            ->where('role', 'propietario')
            ->select('name')
            ->groupBy('name')
            ->havingRaw('COUNT(*) = 1')
            ->pluck('name');
    }
};
