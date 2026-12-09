<?php

namespace App\Services;

use App\Models\Respaldo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BackupService
{
    /**
     * Genera una copia física de la base SQLite y registra el evento.
     * Si falla, igualmente queda evidencia del intento en la tabla respaldos.
     */
    public function ejecutar(?User $usuario = null): Respaldo
    {
        $responsable = $usuario === null ? 'Sistema (programado)' : $usuario->name;

        try {
            if (config('database.default') !== 'sqlite') {
                throw new \RuntimeException('El respaldo automático sólo está disponible para SQLite en el MVP.');
            }

            $origen = config('database.connections.sqlite.database');

            if (! is_string($origen) || ! File::exists($origen)) {
                throw new \RuntimeException('No se encontró el archivo de base de datos SQLite.');
            }

            $disco = Storage::disk('local');
            $disco->makeDirectory('backups');

            $nombreArchivo = 'agrotraza_'.now()->format('Y_m_d_His').'.sqlite';
            $destino = $disco->path('backups/'.$nombreArchivo);

            // Sincroniza la WAL antes de copiar para incluir los últimos cambios.
            if (File::exists($origen.'-wal')) {
                DB::connection('sqlite')->statement('PRAGMA wal_checkpoint(TRUNCATE)');
            }

            File::copy($origen, $destino);

            $respaldo = Respaldo::create([
                'fecha' => now(),
                'responsable' => $responsable,
                'estado' => 'completado',
                'ruta_archivo' => 'backups/'.$nombreArchivo,
                'tamano_bytes' => File::size($destino),
                'observaciones' => 'Respaldo completo de la base de datos.',
            ]);

            AuditService::registrar(
                'Generó respaldo',
                'Respaldo',
                $respaldo->id,
                null,
                ['archivo' => $nombreArchivo, 'responsable' => $responsable],
            );

            return $respaldo;
        } catch (Throwable $exception) {
            $respaldo = Respaldo::create([
                'fecha' => now(),
                'responsable' => $responsable,
                'estado' => 'fallido',
                'observaciones' => $exception->getMessage(),
            ]);

            AuditService::registrar(
                'Intento de respaldo fallido',
                'Respaldo',
                $respaldo->id,
                null,
                ['error' => $exception->getMessage()],
            );

            return $respaldo;
        }
    }
}
