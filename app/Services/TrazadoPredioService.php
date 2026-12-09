<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Predio;
use App\Models\Sector;
use App\Models\User;
use App\Models\VersionMapaLote;
use App\Models\VersionMapaPredio;
use App\Models\VersionMapaSector;
use App\Support\Catalogos;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Orquesta el alta o edición de un predio completo: datos generales, perímetro,
 * sectores, lotes, superficies estimadas, geometrías versionadas y auditoría.
 *
 * Todo se ejecuta en una sola transacción. Las entidades que no aparecen en el
 * trazado se conservan: el asistente nunca elimina sectores ni lotes. Si una
 * entidad con actividades, áreas o ciclos se omite, el guardado se bloquea para
 * evitar dejar registros históricos fuera del trazado visible.
 */
final class TrazadoPredioService
{
    public function __construct(
        private readonly GeoJsonService $geojson,
        private readonly MapaEntidadService $mapas,
        private readonly MapaLoteService $mapaLotes,
    ) {}

    /** @param array<string, mixed> $datos */
    public function crear(array $datos, ?User $user = null): Predio
    {
        return $this->sincronizar(null, $datos, $user);
    }

    /** @param array<string, mixed> $datos */
    public function actualizar(Predio $predio, array $datos, ?User $user = null): Predio
    {
        return $this->sincronizar($predio, $datos, $user);
    }

    public function geojsonActual(Predio $predio): ?string
    {
        $predio->loadMissing(['mapa', 'sectores.mapa', 'sectores.lotes.mapa']);
        $features = [];
        $metadata = $predio->mapa !== null
            ? $this->geojson->metadata($predio->mapa->geojson)
            : $this->geojson->metadata([]);

        if ($predio->mapa !== null) {
            foreach ($this->featuresDe($predio->mapa->geojson) as $indice => $feature) {
                $features[] = $this->conPropiedades($feature, [
                    'tipo' => 'predio',
                    'clave' => $indice === 0 ? 'predio' : "predio-{$predio->id}-{$indice}",
                    'id' => $predio->id,
                    'nombre' => $predio->nombre,
                ], $metadata['crs']);
            }
        }

        foreach ($predio->sectores as $sector) {
            if ($sector->mapa === null) {
                continue;
            }

            foreach ($this->featuresDe($sector->mapa->geojson) as $indice => $feature) {
                $features[] = $this->conPropiedades($feature, [
                    'tipo' => 'sector',
                    'clave' => $indice === 0 ? "sector-{$sector->id}" : "sector-{$sector->id}-{$indice}",
                    'id' => $sector->id,
                    'nombre' => $sector->nombre,
                    'descripcion' => $sector->descripcion,
                ], $metadata['crs']);
            }

            foreach ($sector->lotes as $lote) {
                if ($lote->mapa === null) {
                    continue;
                }

                foreach ($this->featuresDe($lote->mapa->geojson) as $indice => $featureLote) {
                    $features[] = $this->conPropiedades($featureLote, [
                        'tipo' => 'lote',
                        'clave' => $indice === 0 ? "lote-{$lote->id}" : "lote-{$lote->id}-{$indice}",
                        'id' => $lote->id,
                        'sector_clave' => "sector-{$sector->id}",
                        'nombre' => $lote->nombre,
                        'estado' => $lote->estado,
                    ], $metadata['crs']);
                }
            }
        }

        if ($features === []) {
            return null;
        }

        return json_encode([
            'type' => 'FeatureCollection',
            'metadata' => $metadata,
            'features' => $features,
        ], JSON_THROW_ON_ERROR);
    }

    /** @return list<array<string, mixed>> */
    public function versiones(Predio $predio): array
    {
        $elementos = [];

        foreach (VersionMapaPredio::query()
            ->whereHas('mapa', fn ($query) => $query->where('predio_id', $predio->id))
            ->with('usuario')
            ->get() as $version) {
            $elementos[] = $this->version(
                'Predio',
                $version->numero_version,
                $version->motivo,
                $version->geojson,
                $version->usuario->name ?? 'Sistema',
                (int) $version->created_at->timestamp,
                $version->created_at->format('d/m/Y H:i'),
            );
        }

        foreach (VersionMapaSector::query()
            ->whereHas('mapa.sector', fn ($query) => $query->where('predio_id', $predio->id))
            ->with('usuario')
            ->get() as $version) {
            $elementos[] = $this->version(
                'Sector',
                $version->numero_version,
                $version->motivo,
                $version->geojson,
                $version->usuario->name ?? 'Sistema',
                (int) $version->created_at->timestamp,
                $version->created_at->format('d/m/Y H:i'),
            );
        }

        foreach (VersionMapaLote::query()
            ->whereHas('mapa.lote.sector', fn ($query) => $query->where('predio_id', $predio->id))
            ->with('usuario')
            ->get() as $version) {
            $elementos[] = $this->version(
                'Lote',
                $version->numero_version,
                $version->motivo,
                $version->geojson,
                $version->usuario->name ?? 'Sistema',
                (int) $version->created_at->timestamp,
                $version->created_at->format('d/m/Y H:i'),
            );
        }

        usort($elementos, fn (array $a, array $b): int => $b['orden'] <=> $a['orden']);

        return array_map(
            fn (array $elemento): array => Arr::except($elemento, ['orden']),
            $elementos,
        );
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function sincronizar(?Predio $predio, array $datos, ?User $user): Predio
    {
        $crudo = is_string($datos['geojson'] ?? null) ? trim($datos['geojson']) : '';
        $trazado = $this->prepararTrazado($crudo);
        $this->validarReferencias($predio, $trazado);
        $this->asegurarEliminables($predio, $trazado);

        $usuario = $user ?? Auth::user();
        $motivo = is_string($datos['motivo'] ?? null) && trim($datos['motivo']) !== ''
            ? trim($datos['motivo'])
            : ($predio === null ? 'Trazado inicial del predio' : 'Actualización del trazado del predio');

        $camposPredio = Arr::only($datos, ['nombre', 'propietario', 'ubicacion', 'superficie', 'user_id', 'activo']);
        $camposPredio['activo'] = (bool) ($datos['activo'] ?? true);

        return DB::transaction(function () use ($predio, $camposPredio, $trazado, $motivo, $usuario): Predio {
            if ($predio !== null) {
                $predio = Predio::query()->lockForUpdate()->findOrFail($predio->id);
            }

            $soloSubdivision = $usuario instanceof User && $usuario->esAgronomo();
            if ($soloSubdivision) {
                $mapa = $predio?->mapa;
                $guardado = $mapa === null ? null : ($this->featuresDe($mapa->geojson)[0] ?? null);
                abort_unless(
                    $mapa !== null && $guardado !== null
                    && $this->geometria($guardado) == $this->geometria($trazado['perimetro']['feature'])
                    && $this->geojson->metadata($mapa->geojson) == $trazado['metadata'],
                    403,
                    'El perímetro del predio solo puede modificarlo un administrador.',
                );
            }

            if (! $soloSubdivision) {
                $anteriores = $predio !== null ? AuditService::valoresAnteriores($predio, array_keys($camposPredio)) : null;

                if ($predio === null) {
                    $predio = Predio::query()->create($camposPredio);
                    $accion = 'Creó predio con trazado';
                } else {
                    $predio->update($camposPredio);
                    $accion = 'Actualizó predio con trazado';
                }

                AuditService::registrar($accion, 'Predio', $predio->id, $anteriores, $camposPredio);

                $mapaPredio = $this->mapas->guardarPredio(
                    $predio,
                    $trazado['perimetro']['feature'],
                    $motivo,
                    $usuario,
                    true,
                    $trazado['metadata'],
                );
                AuditService::registrar('Registró perímetro del predio', 'MapaPredio', $mapaPredio->id, null, [
                    'predio_id' => $predio->id,
                    'area_estimada_ha' => $trazado['perimetro']['area'],
                ]);
            }

            abort_if($predio === null, 403);

            /** @var array<string, Sector> $sectoresPorClave */
            $sectoresPorClave = [];

            foreach ($trazado['sectores'] as $sectorTrazado) {
                $sector = $sectorTrazado['id'] !== null
                    ? Sector::query()->findOrFail($sectorTrazado['id'])
                    : new Sector;
                $sectorAnteriores = $sector->exists
                    ? AuditService::valoresAnteriores($sector, ['nombre', 'descripcion', 'superficie'])
                    : null;

                $sector->fill([
                    'predio_id' => $predio->id,
                    'nombre' => $sectorTrazado['nombre'],
                    'descripcion' => $sectorTrazado['descripcion'],
                    'superficie' => $sectorTrazado['area'],
                ])->save();

                AuditService::registrar(
                    $sector->wasRecentlyCreated ? 'Creó sector desde trazado' : 'Actualizó sector desde trazado',
                    'Sector',
                    $sector->id,
                    $sectorAnteriores,
                    $sector->only(['predio_id', 'nombre', 'descripcion', 'superficie']),
                );

                $mapaSector = $this->mapas->guardarSector(
                    $sector,
                    $sectorTrazado['feature'],
                    $motivo,
                    $usuario,
                    true,
                    $trazado['metadata'],
                );
                AuditService::registrar('Registró geometría del sector', 'MapaSector', $mapaSector->id, null, [
                    'sector_id' => $sector->id,
                    'area_estimada_ha' => $sectorTrazado['area'],
                ]);

                $sectoresPorClave[$sectorTrazado['clave']] = $sector;
            }

            foreach ($trazado['lotes'] as $loteTrazado) {
                $sector = $sectoresPorClave[$loteTrazado['sector_clave']] ?? null;

                if ($sector === null) {
                    throw ValidationException::withMessages([
                        'geojson' => 'Cada lote debe estar asociado a un sector dibujado.',
                    ]);
                }

                $lote = $loteTrazado['id'] !== null
                    ? Lote::query()->findOrFail($loteTrazado['id'])
                    : new Lote;
                $loteAnteriores = $lote->exists
                    ? AuditService::valoresAnteriores($lote, ['sector_id', 'nombre', 'superficie', 'estado'])
                    : null;

                $lote->fill([
                    'sector_id' => $sector->id,
                    'nombre' => $loteTrazado['nombre'],
                    'superficie' => $loteTrazado['area'],
                    'estado' => $loteTrazado['estado'],
                ])->save();

                AuditService::registrar(
                    $lote->wasRecentlyCreated ? 'Creó lote desde trazado' : 'Actualizó lote desde trazado',
                    'Lote',
                    $lote->id,
                    $loteAnteriores,
                    $lote->only(['sector_id', 'nombre', 'superficie', 'estado']),
                );

                $mapaLote = $this->mapaLotes->guardar($lote, [
                    'geojson' => $this->geojson->envoltorio($loteTrazado['feature'], $trazado['metadata']),
                    'nombre' => "Mapa de {$lote->nombre}",
                    'descripcion' => 'Geometría creada en el asistente de trazado del predio.',
                    'activo' => true,
                    'motivo' => $motivo,
                ], $usuario, true);

                AuditService::registrar('Registró geometría del lote', 'MapaLote', $mapaLote->id, null, [
                    'lote_id' => $lote->id,
                    'area_estimada_ha' => $loteTrazado['area'],
                ]);
            }

            return $predio->refresh();
        });
    }

    /**
     * @return array{
     *     metadata: array{modalidad: string, crs: string, unidad: string|null, proveedor: string|null, escala_visual?: array{px_por_m: float}},
     *     perimetro: array{feature: array<string, mixed>, area: float, id: int|null},
     *     sectores: list<array{clave: string, id: int|null, nombre: string, descripcion: string|null, feature: array<string, mixed>, area: float}>,
     *     lotes: list<array{clave: string, id: int|null, sector_clave: string, nombre: string, estado: string, feature: array<string, mixed>, area: float}>
     * }
     */
    private function prepararTrazado(string $crudo): array
    {
        $geojson = $this->geojson->parsear($crudo, 'geojson', ['Polygon']);
        /** @var array{modalidad: string, crs: string, unidad: string|null, proveedor: string|null, escala_visual?: array{px_por_m: float}} $metadata */
        $metadata = $this->geojson->metadata($geojson, 'geojson');
        $features = $geojson['features'];

        if (! is_array($features)) {
            throw ValidationException::withMessages(['geojson' => 'El trazado no contiene geometrías válidas.']);
        }

        $perimetro = null;
        $sectores = [];
        $lotes = [];
        $claves = [];
        $ids = [];

        foreach ($features as $indice => $feature) {
            if (! is_array($feature)) {
                throw ValidationException::withMessages(['geojson' => 'El trazado contiene una geometría inválida.']);
            }

            $propiedades = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
            $tipo = $propiedades['tipo'] ?? null;
            $clave = is_string($propiedades['clave'] ?? null) && trim($propiedades['clave']) !== ''
                ? trim($propiedades['clave'])
                : "auto-{$indice}";

            if (isset($claves[$clave])) {
                throw ValidationException::withMessages([
                    'geojson' => 'Las claves de las subdivisiones deben ser únicas.',
                ]);
            }
            $claves[$clave] = true;

            $geometria = $feature['geometry'] ?? null;
            $geometria = is_array($geometria) ? $geometria : [];
            $area = $this->geojson->calcularAreaHa($geometria, $metadata['crs']);

            if ($area <= 0) {
                throw ValidationException::withMessages([
                    'geojson' => 'Todas las geometrías deben representar un área mayor a cero.',
                ]);
            }

            $feature = $this->conPropiedades($feature, [
                'clave' => $clave,
                'area_ha' => $area,
            ], $metadata['crs']);

            if ($tipo === 'predio') {
                if ($perimetro !== null) {
                    throw ValidationException::withMessages([
                        'geojson' => 'Solo puede dibujarse un perímetro de predio.',
                    ]);
                }

                $id = $this->idEntidad($propiedades, 'predio');
                $this->registrarId($ids, $id, 'predio');
                $perimetro = ['feature' => $feature, 'area' => $area, 'id' => $id];

                continue;
            }

            if ($tipo === 'sector') {
                $nombre = $this->texto($propiedades, 'nombre', 'sector');
                $descripcion = is_string($propiedades['descripcion'] ?? null) && trim($propiedades['descripcion']) !== ''
                    ? trim($propiedades['descripcion'])
                    : null;
                $id = $this->idEntidad($propiedades, 'sector');
                $this->registrarId($ids, $id, 'sector');

                $feature = $this->conPropiedades($feature, ['nombre' => $nombre, 'descripcion' => $descripcion], $metadata['crs']);
                $sectores[] = [
                    'clave' => $clave,
                    'id' => $id,
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'feature' => $feature,
                    'area' => $area,
                ];

                continue;
            }

            if ($tipo === 'lote') {
                $sectorClave = is_string($propiedades['sector_clave'] ?? null)
                    ? trim($propiedades['sector_clave'])
                    : '';
                $nombre = $this->texto($propiedades, 'nombre', 'lote');
                $estado = is_string($propiedades['estado'] ?? null) ? $propiedades['estado'] : 'disponible';

                if (! array_key_exists($estado, Catalogos::ESTADOS_LOTE)) {
                    throw ValidationException::withMessages([
                        'geojson' => 'Uno de los lotes tiene un estado no válido.',
                    ]);
                }

                $id = $this->idEntidad($propiedades, 'lote');
                $this->registrarId($ids, $id, 'lote');

                $feature = $this->conPropiedades($feature, [
                    'nombre' => $nombre,
                    'estado' => $estado,
                    'sector_clave' => $sectorClave,
                ], $metadata['crs']);
                $lotes[] = [
                    'clave' => $clave,
                    'id' => $id,
                    'sector_clave' => $sectorClave,
                    'nombre' => $nombre,
                    'estado' => $estado,
                    'feature' => $feature,
                    'area' => $area,
                ];

                continue;
            }

            throw ValidationException::withMessages([
                'geojson' => 'Cada geometría debe identificarse como predio, sector o lote.',
            ]);
        }

        if ($perimetro === null) {
            throw ValidationException::withMessages([
                'geojson' => 'Debe dibujar el perímetro completo del predio.',
            ]);
        }

        $this->validarNombres($sectores, $lotes);
        $this->validarContencion($perimetro, $sectores, $lotes);

        return [
            'metadata' => $metadata,
            'perimetro' => [
                'feature' => $perimetro['feature'],
                'area' => $perimetro['area'],
                'id' => $perimetro['id'],
            ],
            'sectores' => $sectores,
            'lotes' => $lotes,
        ];
    }

    /** @param array<string, mixed> $propiedades */
    private function idEntidad(array $propiedades, string $tipo): ?int
    {
        $valor = $propiedades['id'] ?? null;

        if ($valor === null || $valor === '') {
            return null;
        }

        if (! is_numeric($valor) || (int) $valor <= 0) {
            throw ValidationException::withMessages([
                'geojson' => "El identificador del {$tipo} no es válido.",
            ]);
        }

        return (int) $valor;
    }

    /**
     * @param  array<string, bool>  $ids
     */
    private function registrarId(array &$ids, ?int $id, string $tipo): void
    {
        if ($id === null) {
            return;
        }

        $clave = "{$tipo}:{$id}";

        if (isset($ids[$clave])) {
            throw ValidationException::withMessages([
                'geojson' => 'Una misma entidad no puede repetirse en el trazado.',
            ]);
        }

        $ids[$clave] = true;
    }

    /**
     * @param  array<string, mixed>  $propiedades
     */
    private function texto(array $propiedades, string $campo, string $etiqueta): string
    {
        $valor = $propiedades[$campo] ?? null;

        if (! is_string($valor) || trim($valor) === '') {
            throw ValidationException::withMessages([
                'geojson' => "El nombre del {$etiqueta} es obligatorio.",
            ]);
        }

        $valor = trim($valor);

        if (mb_strlen($valor) > 120) {
            throw ValidationException::withMessages([
                'geojson' => "El nombre del {$etiqueta} no puede superar 120 caracteres.",
            ]);
        }

        return $valor;
    }

    /**
     * @param  list<array<string, mixed>>  $sectores
     * @param  list<array<string, mixed>>  $lotes
     */
    private function validarNombres(array $sectores, array $lotes): void
    {
        $vistos = [];

        foreach ($sectores as $sector) {
            $clave = mb_strtolower($sector['nombre']);

            if (isset($vistos[$clave])) {
                throw ValidationException::withMessages([
                    'geojson' => 'No pueden repetirse nombres de sectores dentro del predio.',
                ]);
            }
            $vistos[$clave] = true;
        }

        $vistos = [];

        foreach ($lotes as $lote) {
            $clave = $lote['sector_clave'].'|'.mb_strtolower($lote['nombre']);

            if (isset($vistos[$clave])) {
                throw ValidationException::withMessages([
                    'geojson' => 'No pueden repetirse nombres de lotes dentro de un sector.',
                ]);
            }
            $vistos[$clave] = true;
        }
    }

    /**
     * @param  array{feature: array<string, mixed>, area: float, id: int|null}  $perimetro
     * @param  list<array<string, mixed>>  $sectores
     * @param  list<array<string, mixed>>  $lotes
     */
    private function validarContencion(array $perimetro, array $sectores, array $lotes): void
    {
        $perimetroGeometry = $this->geometria($perimetro['feature']);
        $sectoresPorClave = [];

        foreach ($sectores as $sector) {
            $sectoresPorClave[$sector['clave']] = $sector;

            if (! $this->geojson->contienePoligono($perimetroGeometry, $this->geometria($sector['feature']))) {
                throw ValidationException::withMessages([
                    'geojson' => "El sector «{$sector['nombre']}» queda fuera de los límites del predio.",
                ]);
            }
        }

        foreach ($lotes as $lote) {
            $sector = $sectoresPorClave[$lote['sector_clave']] ?? null;

            if ($sector === null) {
                throw ValidationException::withMessages([
                    'geojson' => "El lote «{$lote['nombre']}» debe asignarse a un sector dibujado.",
                ]);
            }

            if (! $this->geojson->contienePoligono($this->geometria($sector['feature']), $this->geometria($lote['feature']))) {
                throw ValidationException::withMessages([
                    'geojson' => "El lote «{$lote['nombre']}» queda fuera de los límites de su sector.",
                ]);
            }

            if (! $this->geojson->contienePoligono($perimetroGeometry, $this->geometria($lote['feature']))) {
                throw ValidationException::withMessages([
                    'geojson' => "El lote «{$lote['nombre']}» queda fuera de los límites del predio.",
                ]);
            }
        }
    }

    /**
     * @param  array{
     *     perimetro: array{feature: array<string, mixed>, area: float, id: int|null},
     *     sectores: list<array<string, mixed>>,
     *     lotes: list<array<string, mixed>>
     * }  $trazado
     */
    private function validarReferencias(?Predio $predio, array $trazado): void
    {
        if ($predio === null) {
            if ($trazado['perimetro']['id'] !== null || $this->tieneIds($trazado)) {
                throw ValidationException::withMessages([
                    'geojson' => 'No se pueden referenciar entidades existentes al crear un predio.',
                ]);
            }

            return;
        }

        $idPerimetro = $trazado['perimetro']['id'];
        $this->validarId($idPerimetro, $idPerimetro === $predio->id, 'predio');

        foreach ($trazado['sectores'] as $sector) {
            $id = $sector['id'];
            $existe = $id !== null && Sector::query()
                ->whereKey($id)
                ->where('predio_id', $predio->id)
                ->exists();
            $this->validarId($id, $existe, 'sector');
        }

        foreach ($trazado['lotes'] as $lote) {
            $id = $lote['id'];
            $existe = $id !== null && Lote::query()
                ->whereKey($id)
                ->whereHas('sector', fn ($query) => $query->where('predio_id', $predio->id))
                ->exists();
            $this->validarId($id, $existe, 'lote');
        }

        $nombresSectores = array_column($trazado['sectores'], 'nombre');
        $idsSectores = array_values(array_filter(
            array_column($trazado['sectores'], 'id'),
            fn ($id): bool => $id !== null,
        ));

        if ($nombresSectores !== []
            && Sector::query()
                ->where('predio_id', $predio->id)
                ->whereIn('nombre', $nombresSectores)
                ->whereNotIn('id', $idsSectores)
                ->exists()) {
            throw ValidationException::withMessages([
                'geojson' => 'Ya existe un sector con ese nombre en el predio.',
            ]);
        }

        $idsSectoresPorClave = [];

        foreach ($trazado['sectores'] as $sector) {
            $idsSectoresPorClave[$sector['clave']] = $sector['id'];
        }

        $idsLotes = array_values(array_filter(
            array_column($trazado['lotes'], 'id'),
            fn ($id): bool => $id !== null,
        ));

        foreach ($trazado['lotes'] as $lote) {
            $idSector = $idsSectoresPorClave[$lote['sector_clave']] ?? null;

            if ($idSector === null) {
                continue;
            }

            if (Lote::query()
                ->where('sector_id', $idSector)
                ->where('nombre', $lote['nombre'])
                ->whereNotIn('id', $idsLotes)
                ->exists()) {
                throw ValidationException::withMessages([
                    'geojson' => 'Ya existe un lote con ese nombre en el sector.',
                ]);
            }
        }
    }

    /**
     * @param  array{
     *     perimetro: array{feature: array<string, mixed>, area: float, id: int|null},
     *     sectores: list<array<string, mixed>>,
     *     lotes: list<array<string, mixed>>
     * }  $trazado
     */
    private function tieneIds(array $trazado): bool
    {
        foreach (array_merge($trazado['sectores'], $trazado['lotes']) as $entidad) {
            if ($entidad['id'] !== null) {
                return true;
            }
        }

        return false;
    }

    private function validarId(?int $id, bool $existe, string $entidad): void
    {
        if ($id !== null && ! $existe) {
            throw ValidationException::withMessages([
                'geojson' => "El {$entidad} referenciado no pertenece al predio.",
            ]);
        }
    }

    /**
     * @param  array{
     *     perimetro: array{feature: array<string, mixed>, area: float, id: int|null},
     *     sectores: list<array<string, mixed>>,
     *     lotes: list<array<string, mixed>>
     * }  $trazado
     */
    private function asegurarEliminables(?Predio $predio, array $trazado): void
    {
        if ($predio === null) {
            return;
        }

        $idsSectores = array_column($trazado['sectores'], 'id');
        $idsLotes = array_column($trazado['lotes'], 'id');

        foreach ($predio->lotes as $lote) {
            if (in_array($lote->id, $idsLotes, true)) {
                continue;
            }

            if ($lote->actividades()->exists() || $lote->areasCultivo()->exists() || $lote->ciclos()->exists()) {
                throw ValidationException::withMessages([
                    'geojson' => "El lote «{$lote->nombre}» tiene actividades, áreas o ciclos registrados; no puede retirarse del trazado.",
                ]);
            }
        }

        foreach ($predio->sectores as $sector) {
            if (in_array($sector->id, $idsSectores, true)) {
                continue;
            }

            $conRegistros = $sector->lotes()
                ->where(function ($query): void {
                    $query->whereHas('actividades')
                        ->orWhereHas('areasCultivo')
                        ->orWhereHas('ciclos');
                })
                ->exists();

            if ($conRegistros) {
                throw ValidationException::withMessages([
                    'geojson' => "El sector «{$sector->nombre}» tiene lotes con registros asociados; no puede retirarse del trazado.",
                ]);
            }
        }
    }

    /**
     * Devuelve todas las geometrías almacenadas en un mapa. Los mapas creados
     * desde el editor clásico pueden contener más de una Feature; descartar las
     * adicionales al reabrir el asistente provocaría pérdida de información.
     *
     * @param  array<string, mixed>  $geojson
     * @return list<array<string, mixed>>
     */
    private function featuresDe(array $geojson): array
    {
        $features = $geojson['features'] ?? null;

        if (! is_array($features)) {
            return [];
        }

        return array_values(array_filter($features, 'is_array'));
    }

    /**
     * @param  array<string, mixed>  $feature
     * @param  array<string, mixed>  $propiedades
     * @return array<string, mixed>
     */
    private function conPropiedades(array $feature, array $propiedades, string $crs = GeoJsonService::CRS_GEOGRAFICO): array
    {
        $existentes = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
        $geometry = $feature['geometry'] ?? null;
        $feature['type'] = 'Feature';
        $feature['properties'] = array_merge($existentes, $propiedades);
        $feature['geometry'] = is_array($geometry) ? $geometry : [];

        if (isset($propiedades['area_ha'])) {
            return $feature;
        }

        $feature['properties']['area_ha'] = $this->geojson->calcularAreaHa($this->geometria($feature), $crs);

        return $feature;
    }

    /**
     * @param  array<string, mixed>  $feature
     * @return array<string, mixed>
     */
    private function geometria(array $feature): array
    {
        $geometry = $feature['geometry'] ?? null;

        return is_array($geometry) ? $geometry : [];
    }

    /**
     * @param  array<string, mixed>  $geojson
     * @return array<string, mixed>
     */
    private function version(string $tipo, int $numero, string $motivo, array $geojson, string $usuario, int $orden, string $fecha): array
    {
        $features = $geojson['features'] ?? null;

        return [
            'tipo' => $tipo,
            'numero_version' => $numero,
            'motivo' => $motivo,
            'geometrias' => is_array($features) ? count($features) : 0,
            'usuario' => $usuario,
            'fecha' => $fecha,
            'orden' => $orden,
        ];
    }
}
