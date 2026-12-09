<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Predio;
use App\Models\Sector;

/**
 * Límites de superficie de la grilla predio → sector → lote.
 * Los valores nulos significan "sin límite registrado" y no bloquean el alta.
 */
final class SuperficieService
{
    private const TOLERANCIA = 0.0001;

    public static function cabeSector(int $predioId, float $superficie, ?int $sectorId = null): bool
    {
        $predio = Predio::query()->find($predioId);

        if ($predio === null || $predio->superficie === null) {
            return true;
        }

        $comprometida = (float) Sector::query()
            ->where('predio_id', $predioId)
            ->when($sectorId !== null, fn ($query) => $query->whereKeyNot($sectorId))
            ->sum('superficie');

        return $comprometida + $superficie <= (float) $predio->superficie + self::TOLERANCIA;
    }

    public static function cabeLote(int $sectorId, float $superficie, ?int $loteId = null): bool
    {
        $sector = Sector::query()->find($sectorId);

        if ($sector === null || $sector->superficie === null) {
            return true;
        }

        $comprometida = (float) Lote::query()
            ->where('sector_id', $sectorId)
            ->when($loteId !== null, fn ($query) => $query->whereKeyNot($loteId))
            ->sum('superficie');

        return $comprometida + $superficie <= (float) $sector->superficie + self::TOLERANCIA;
    }
}
