<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\MapaLote;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Guarda mapas 2D dibujados manualmente. El servicio valida GeoJSON antes de
 * persistirlo y crea una versión inmutable con cada cambio de geometría. La
 * superficie del lote nunca se modifica desde este módulo.
 */
class MapaLoteService
{
    public function __construct(private readonly GeoJsonService $geojson) {}

    /**
     * @param  array<string, mixed>  $datos
     */
    public function guardar(Lote $lote, array $datos, ?User $user = null, bool $versionarCreacion = false): MapaLote
    {
        $geojsonCrudo = is_string($datos['geojson'] ?? null) ? trim($datos['geojson']) : '';
        $geojson = $this->geojson->parsear($geojsonCrudo);

        $normalizado = [
            'nombre' => is_string($datos['nombre'] ?? null) ? trim($datos['nombre']) : '',
            'descripcion' => is_string($datos['descripcion'] ?? null) && trim($datos['descripcion']) !== ''
                ? trim($datos['descripcion'])
                : null,
            'geojson' => $geojson,
            'geojson_crudo' => $geojsonCrudo,
            'activo' => (bool) ($datos['activo'] ?? true),
        ];

        $userId = ($user ?? Auth::user())?->id;
        $motivo = is_string($datos['motivo'] ?? null) && trim($datos['motivo']) !== ''
            ? trim($datos['motivo'])
            : 'Geometría registrada manualmente';

        return DB::transaction(function () use ($lote, $normalizado, $userId, $motivo, $versionarCreacion): MapaLote {
            $mapa = $lote->mapa;

            if ($mapa === null) {
                $mapa = MapaLote::query()->create($normalizado + ['lote_id' => $lote->id]);

                if ($versionarCreacion) {
                    $this->crearVersion($mapa, $motivo, $userId);
                }
            } else {
                if ($this->geojson->huella($this->geojsonCrudo($mapa)) !== $this->geojson->huella($normalizado['geojson_crudo'])) {
                    $this->crearVersion($mapa, $motivo, $userId);
                }
                $mapa->update($normalizado);
            }

            return $mapa->refresh();
        });
    }

    /** @param array<string, mixed> $datos */
    public function eliminar(Lote $lote, array $datos = [], ?User $user = null): void
    {
        $mapa = $lote->mapa;

        if ($mapa === null) {
            return;
        }

        $motivo = is_string($datos['motivo'] ?? null) && trim($datos['motivo']) !== ''
            ? trim($datos['motivo'])
            : 'Mapa eliminado manualmente';

        DB::transaction(function () use ($mapa, $motivo, $user): void {
            $this->crearVersion($mapa, $motivo, ($user ?? Auth::user())?->id);
            $mapa->delete();
        });
    }

    /** @return array<string, mixed> */
    private function crearVersion(MapaLote $mapa, string $motivo, ?int $userId): array
    {
        $numero = (int) $mapa->versiones()->max('numero_version') + 1;

        return $mapa->versiones()->create([
            'numero_version' => $numero,
            'geojson' => $this->geojson($mapa),
            'geojson_crudo' => $this->geojsonCrudo($mapa),
            'motivo' => $motivo,
            'user_id' => $userId,
        ])->only([
            'id',
            'numero_version',
            'motivo',
            'user_id',
        ]);
    }

    /** @return array<string, mixed> */
    private function geojson(MapaLote $mapa): array
    {
        return $mapa->geojson;
    }

    private function geojsonCrudo(MapaLote $mapa): string
    {
        return $mapa->geojson_crudo;
    }
}
