<?php

namespace App\Services;

use App\Models\MapaPredio;
use App\Models\MapaSector;
use App\Models\Predio;
use App\Models\Sector;
use App\Models\User;
use App\Models\VersionMapaPredio;
use App\Models\VersionMapaSector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Persistencia y versionado de las geometrías del asistente de predios.
 *
 * Cada entidad tiene una única geometría activa. Antes de sobrescribirla se
 * guarda una versión inmutable con el GeoJSON, el motivo y el usuario.
 */
final class MapaEntidadService
{
    public function __construct(private readonly GeoJsonService $geojson) {}

    /**
     * @param  array<string, mixed>  $geojson
     * @param  array<string, mixed>|null  $metadata
     */
    public function guardarPredio(
        Predio $predio,
        array $geojson,
        string $motivo,
        ?User $user = null,
        bool $versionarCreacion = true,
        ?array $metadata = null,
    ): MapaPredio {
        /** @var MapaPredio $mapa */
        $mapa = $this->guardar('predio', $predio, $geojson, $motivo, $user, $versionarCreacion, $metadata);

        return $mapa;
    }

    /**
     * @param  array<string, mixed>  $geojson
     * @param  array<string, mixed>|null  $metadata
     */
    public function guardarSector(
        Sector $sector,
        array $geojson,
        string $motivo,
        ?User $user = null,
        bool $versionarCreacion = true,
        ?array $metadata = null,
    ): MapaSector {
        /** @var MapaSector $mapa */
        $mapa = $this->guardar('sector', $sector, $geojson, $motivo, $user, $versionarCreacion, $metadata);

        return $mapa;
    }

    /**
     * @param  array<string, mixed>  $geojson
     * @param  array<string, mixed>|null  $metadata
     */
    private function guardar(
        string $tipo,
        Model $entidad,
        array $geojson,
        string $motivo,
        ?User $user,
        bool $versionarCreacion,
        ?array $metadata,
    ): Model {
        $configuracion = $this->configuracion($tipo);
        $coleccion = $this->geojson->coleccion($geojson, $metadata);
        $crudo = json_encode($coleccion, JSON_THROW_ON_ERROR);
        $userId = ($user ?? Auth::user())?->id;

        return DB::transaction(function () use ($configuracion, $entidad, $coleccion, $crudo, $motivo, $userId, $versionarCreacion): Model {
            $relacion = $configuracion['relacion'];
            $mapa = $entidad->{$relacion};

            if (! $mapa instanceof Model) {
                $mapa = $configuracion['mapa']::query()->create([
                    $configuracion['foranea'] => $entidad->getKey(),
                    'nombre' => $configuracion['prefijo'].$this->nombreEntidad($entidad),
                    'descripcion' => null,
                    'geojson' => $coleccion,
                    'geojson_crudo' => $crudo,
                    'activo' => true,
                ]);

                if ($versionarCreacion) {
                    $this->crearVersion($configuracion, $mapa, $motivo, $userId);
                }

                return $mapa;
            }

            $crudoAnterior = (string) $mapa->getAttribute('geojson_crudo');

            if ($this->geojson->huella($crudoAnterior) !== $this->geojson->huella($crudo)) {
                $this->crearVersion($configuracion, $mapa, $motivo, $userId);
            }

            $mapa->update([
                'geojson' => $coleccion,
                'geojson_crudo' => $crudo,
                'activo' => true,
            ]);

            return $mapa;
        });
    }

    /**
     * @param  array<string, mixed>  $configuracion
     */
    private function crearVersion(array $configuracion, Model $mapa, string $motivo, ?int $userId): void
    {
        $numero = (int) $configuracion['version']::query()
            ->where($configuracion['foranea_version'], $mapa->getKey())
            ->max('numero_version') + 1;

        $configuracion['version']::query()->create([
            $configuracion['foranea_version'] => $mapa->getKey(),
            'numero_version' => $numero,
            'geojson' => $mapa->getAttribute('geojson'),
            'geojson_crudo' => (string) $mapa->getAttribute('geojson_crudo'),
            'motivo' => $motivo,
            'user_id' => $userId,
        ]);
    }

    private function nombreEntidad(Model $entidad): string
    {
        $nombre = $entidad->getAttribute('nombre');

        return is_string($nombre) && $nombre !== '' ? $nombre : 'entidad';
    }

    /**
     * @return array{
     *     mapa: class-string<Model>,
     *     version: class-string<Model>,
     *     relacion: string,
     *     foranea: string,
     *     foranea_version: string,
     *     prefijo: string
     * }
     */
    private function configuracion(string $tipo): array
    {
        return match ($tipo) {
            'predio' => [
                'mapa' => MapaPredio::class,
                'version' => VersionMapaPredio::class,
                'relacion' => 'mapa',
                'foranea' => 'predio_id',
                'foranea_version' => 'mapa_predio_id',
                'prefijo' => 'Perímetro de ',
            ],
            'sector' => [
                'mapa' => MapaSector::class,
                'version' => VersionMapaSector::class,
                'relacion' => 'mapa',
                'foranea' => 'sector_id',
                'foranea_version' => 'mapa_sector_id',
                'prefijo' => 'Geometría de ',
            ],
            default => throw new \InvalidArgumentException("Tipo de mapa no soportado: {$tipo}"),
        };
    }
}
