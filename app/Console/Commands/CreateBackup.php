<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class CreateBackup extends Command
{
    /** @var string */
    protected $signature = 'agrotraza:backup';

    /** @var string */
    protected $description = 'Genera un respaldo de la base de datos y registra el evento';

    public function handle(BackupService $servicio): int
    {
        $respaldo = $servicio->ejecutar();

        if ($respaldo->estado === 'completado') {
            $this->info("Respaldo completado: {$respaldo->ruta_archivo}");

            return self::SUCCESS;
        }

        $this->error("Respaldo fallido: {$respaldo->observaciones}");

        return self::FAILURE;
    }
}
