<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

/**
 * Validación y cálculos geométricos compartidos por los mapas manuales.
 *
 * Los cálculos son estimaciones esféricas de referencia: no son mediciones
 * certificadas ni sustituyen un levantamiento topográfico.
 */
final class GeoJsonService
{
    private const RADIO_TIERRA_METROS = 6378137.0;

    public const CRS_GEOGRAFICO = 'CRS84';

    public const CRS_LOCAL = 'local-m';

    private const LIMITE_COORDENADA_LOCAL = 10000000.0;

    /**
     * @param  list<string>  $tiposPermitidos
     * @return array<string, mixed>
     */
    public function parsear(string $crudo, string $campo = 'geojson', array $tiposPermitidos = ['Polygon', 'LineString', 'Point']): array
    {
        if (trim($crudo) === '') {
            throw ValidationException::withMessages([
                $campo => 'El mapa debe contener al menos una geometría dibujada.',
            ]);
        }

        try {
            $geojson = json_decode($crudo, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw ValidationException::withMessages([
                $campo => 'El GeoJSON no tiene un formato válido.',
            ]);
        }

        if (! is_array($geojson)) {
            throw ValidationException::withMessages([
                $campo => 'El GeoJSON debe ser un objeto FeatureCollection.',
            ]);
        }

        $features = $geojson['features'] ?? null;

        if (($geojson['type'] ?? null) !== 'FeatureCollection' || ! is_array($features) || $features === []) {
            throw ValidationException::withMessages([
                $campo => 'El GeoJSON debe ser una FeatureCollection con al menos una geometría.',
            ]);
        }

        $metadata = $this->metadata($geojson, $campo);

        foreach ($features as $indice => $feature) {
            $this->validarFeature($feature, (int) $indice, $campo, $tiposPermitidos, $metadata['crs']);
        }

        /** @var array<string, mixed> $geojson */
        return $geojson;
    }

    /**
     * Normaliza la metadata del trazado. La ausencia de metadata representa
     * geometrías georreferenciadas históricas en CRS84.
     *
     * @param  array<string, mixed>  $geojson
     * @return array{modalidad: string, crs: string, unidad: string|null, proveedor: string|null, escala_visual?: array{px_por_m: float}}
     */
    public function metadata(array $geojson, string $campo = 'geojson'): array
    {
        $crudo = is_array($geojson['metadata'] ?? null) ? $geojson['metadata'] : [];
        $crs = is_string($crudo['crs'] ?? null) ? trim($crudo['crs']) : self::CRS_GEOGRAFICO;
        $modalidad = is_string($crudo['modalidad'] ?? null) ? trim($crudo['modalidad']) : 'geografico';

        if (! in_array($crs, [self::CRS_GEOGRAFICO, self::CRS_LOCAL], true)) {
            throw ValidationException::withMessages([
                $campo => 'El sistema de coordenadas del trazado no es compatible.',
            ]);
        }

        if (! in_array($modalidad, ['geografico', 'plano'], true)) {
            throw ValidationException::withMessages([
                $campo => 'La modalidad del trazado no es válida.',
            ]);
        }

        if ($crs === self::CRS_LOCAL && $modalidad !== 'plano') {
            throw ValidationException::withMessages([
                $campo => 'Las coordenadas en metros requieren la modalidad de plano 2D.',
            ]);
        }

        $features = is_array($geojson['features'] ?? null) ? $geojson['features'] : [];

        foreach ($features as $feature) {
            $crsFeature = is_array($feature) ? ($feature['crs'] ?? null) : null;

            if ($crsFeature !== null && $crsFeature !== $crs) {
                throw ValidationException::withMessages([
                    $campo => 'Todas las geometrías del trazado deben usar el mismo sistema de coordenadas.',
                ]);
            }
        }

        $proveedor = is_string($crudo['proveedor'] ?? null) && trim($crudo['proveedor']) !== ''
            ? trim($crudo['proveedor'])
            : null;

        $escalaCruda = is_array($crudo['escala_visual'] ?? null) ? $crudo['escala_visual'] : [];
        $pxPorMetro = $escalaCruda['px_por_m'] ?? null;
        $escala = is_numeric($pxPorMetro) && (float) $pxPorMetro > 0 && is_finite((float) $pxPorMetro)
            ? ['px_por_m' => (float) $pxPorMetro]
            : null;

        return [
            'modalidad' => $modalidad,
            'crs' => $crs,
            'unidad' => $crs === self::CRS_LOCAL ? 'm' : null,
            'proveedor' => $proveedor,
            ...($escala === null ? [] : ['escala_visual' => $escala]),
        ];
    }

    /**
     * @param  array<string, mixed>  $geometry
     */
    public function calcularAreaHa(array $geometry, string $crs = self::CRS_GEOGRAFICO): float
    {
        $anillo = $this->anillo($geometry);

        if ($anillo === null || count($anillo) < 4) {
            return 0.0;
        }

        if ($crs === self::CRS_LOCAL) {
            return $this->areaPlanarHa($anillo);
        }

        $total = count($anillo) - 1;
        $suma = 0.0;

        for ($i = 0; $i < $total; $i++) {
            $actual = $anillo[$i];
            $siguiente = $anillo[$i + 1];

            if (! $this->esPunto($actual) || ! $this->esPunto($siguiente)) {
                return 0.0;
            }

            $latitudActual = deg2rad((float) $actual[1]);
            $latitudSiguiente = deg2rad((float) $siguiente[1]);
            $longitudActual = deg2rad((float) $actual[0]);
            $longitudSiguiente = deg2rad((float) $siguiente[0]);

            $suma += ($longitudSiguiente - $longitudActual)
                * (2 + sin($latitudActual) + sin($latitudSiguiente));
        }

        $areaMetrosCuadrados = abs($suma) * self::RADIO_TIERRA_METROS ** 2 / 2;

        return round($areaMetrosCuadrados / 10000, 2);
    }

    /**
     * @param  array<int, mixed>  $anillo
     */
    private function areaPlanarHa(array $anillo): float
    {
        $suma = 0.0;
        $total = count($anillo) - 1;

        for ($i = 0; $i < $total; $i++) {
            $actual = $anillo[$i];
            $siguiente = $anillo[$i + 1];

            if (! $this->esPunto($actual) || ! $this->esPunto($siguiente)) {
                return 0.0;
            }

            $suma += ((float) $actual[0] * (float) $siguiente[1])
                - ((float) $siguiente[0] * (float) $actual[1]);
        }

        return round(abs($suma) / 2 / 10000, 2);
    }

    /**
     * Comprueba que todos los vértices y los puntos medios de los lados del
     * polígono hijo estén dentro del polígono contenedor.
     *
     * @param  array<string, mixed>  $contenedor
     * @param  array<string, mixed>  $contenido
     */
    public function contienePoligono(array $contenedor, array $contenido): bool
    {
        $anilloContenedor = $this->anillo($contenedor);
        $anilloContenido = $this->anillo($contenido);

        if ($anilloContenedor === null || $anilloContenido === null || count($anilloContenedor) < 4 || count($anilloContenido) < 4) {
            return false;
        }

        $total = count($anilloContenido) - 1;

        for ($i = 0; $i < $total; $i++) {
            $actual = $anilloContenido[$i];
            $siguiente = $anilloContenido[$i + 1];

            if (! $this->esPunto($actual) || ! $this->esPunto($siguiente)) {
                return false;
            }

            $puntoMedio = [
                ((float) $actual[0] + (float) $siguiente[0]) / 2,
                ((float) $actual[1] + (float) $siguiente[1]) / 2,
            ];

            if (! $this->puntoEnPoligono($actual, $anilloContenedor)
                || ! $this->puntoEnPoligono($puntoMedio, $anilloContenedor)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $tiposPermitidos
     */
    private function validarFeature(mixed $feature, int $indice, string $campo, array $tiposPermitidos, string $crs): void
    {
        if (! is_array($feature) || ($feature['type'] ?? null) !== 'Feature') {
            throw ValidationException::withMessages([
                $campo => sprintf('La geometría %d no es una Feature válida.', $indice + 1),
            ]);
        }

        $geometry = $feature['geometry'] ?? null;

        if (! is_array($geometry) || ! in_array($geometry['type'] ?? null, $tiposPermitidos, true)) {
            throw ValidationException::withMessages([
                $campo => sprintf('La geometría %d no tiene un tipo permitido.', $indice + 1),
            ]);
        }

        $coordinates = $geometry['coordinates'] ?? null;

        if (! is_array($coordinates) || $coordinates === []) {
            throw ValidationException::withMessages([
                $campo => sprintf('La geometría %d no tiene coordenadas válidas.', $indice + 1),
            ]);
        }

        if ($geometry['type'] === 'Polygon' && ! $this->anilloCerrado($coordinates)) {
            throw ValidationException::withMessages([
                $campo => sprintf('El polígono %d debe estar cerrado y tener al menos cuatro puntos.', $indice + 1),
            ]);
        }

        foreach ($this->aplanarCoordenadas($coordinates) as $punto) {
            if (! $this->esPunto($punto)) {
                throw ValidationException::withMessages([
                    $campo => sprintf('La geometría %d tiene coordenadas inválidas.', $indice + 1),
                ]);
            }

            $latitud = (float) $punto[1];
            $longitud = (float) $punto[0];

            $fueraDeRango = $crs === self::CRS_LOCAL
                ? abs($longitud) > self::LIMITE_COORDENADA_LOCAL || abs($latitud) > self::LIMITE_COORDENADA_LOCAL
                : $latitud < -90 || $latitud > 90 || $longitud < -180 || $longitud > 180;

            if ($fueraDeRango) {
                throw ValidationException::withMessages([
                    $campo => sprintf('La geometría %d tiene coordenadas fuera de rango.', $indice + 1),
                ]);
            }
        }
    }

    /** @param  array<int, mixed>  $coordinates */
    private function anilloCerrado(array $coordinates): bool
    {
        $anillo = $coordinates[0] ?? null;

        if (! is_array($anillo) || count($anillo) < 4) {
            return false;
        }

        $primero = $anillo[0] ?? null;
        $ultimo = $anillo[count($anillo) - 1] ?? null;

        if (! $this->esPunto($primero) || ! $this->esPunto($ultimo)) {
            return false;
        }

        return (float) $primero[0] === (float) $ultimo[0]
            && (float) $primero[1] === (float) $ultimo[1];
    }

    /**
     * @param  array<string, mixed>  $geometry
     * @return array<int, mixed>|null
     */
    private function anillo(array $geometry): ?array
    {
        if (($geometry['type'] ?? null) !== 'Polygon') {
            return null;
        }

        $coordinates = $geometry['coordinates'] ?? null;
        $anillo = is_array($coordinates) ? ($coordinates[0] ?? null) : null;

        return is_array($anillo) ? $anillo : null;
    }

    private function esPunto(mixed $punto): bool
    {
        return is_array($punto)
            && array_is_list($punto)
            && count($punto) >= 2
            && is_numeric($punto[0])
            && is_numeric($punto[1]);
    }

    /**
     * @param  array<int, mixed>  $punto
     * @param  array<int, mixed>  $anillo
     */
    private function puntoEnPoligono(array $punto, array $anillo): bool
    {
        $dentro = false;
        $total = count($anillo) - 1;
        $x = (float) $punto[0];
        $y = (float) $punto[1];

        for ($i = 0, $j = $total; $i < $total; $j = $i++) {
            $actual = $anillo[$i];
            $anterior = $anillo[$j];

            if (! $this->esPunto($actual) || ! $this->esPunto($anterior)) {
                return false;
            }

            $xi = (float) $actual[0];
            $yi = (float) $actual[1];
            $xj = (float) $anterior[0];
            $yj = (float) $anterior[1];

            if (($yi > $y) !== ($yj > $y)
                && $x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: PHP_FLOAT_EPSILON) + $xi) {
                $dentro = ! $dentro;
            }
        }

        return $dentro;
    }

    /**
     * @param  array<int, mixed>  $coordinates
     * @return iterable<int, mixed>
     */
    private function aplanarCoordenadas(array $coordinates): iterable
    {
        foreach ($coordinates as $valor) {
            if ($this->esPunto($valor)) {
                yield $valor;

                continue;
            }

            if (is_array($valor)) {
                yield from $this->aplanarCoordenadas($valor);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $feature
     * @param  array<string, mixed>|null  $metadata
     * @return array<string, mixed>
     */
    public function coleccion(array $feature, ?array $metadata = null): array
    {
        $coleccion = [
            'type' => 'FeatureCollection',
            'features' => [$feature],
        ];

        if ($metadata !== null && $metadata !== []) {
            $coleccion['metadata'] = $metadata;
        }

        return $coleccion;
    }

    /**
     * Huella canonical de las geometrías de un GeoJSON. Permite versionar cambios
     * reales del dibujo (incluido el CRS), no cambios de nombres u otros metadatos.
     */
    public function huella(string $crudo): string
    {
        try {
            $geojson = json_decode($crudo, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $crudo;
        }

        $geometrias = [];
        $features = is_array($geojson) ? ($geojson['features'] ?? []) : [];
        $metadataCrudo = is_array($geojson) ? ($geojson['metadata'] ?? []) : [];
        $metadata = is_array($metadataCrudo) ? $metadataCrudo : [];

        foreach (is_array($features) ? $features : [] as $feature) {
            if (is_array($feature) && is_array($feature['geometry'] ?? null)) {
                $geometrias[] = $feature['geometry'];
            }
        }

        return json_encode([
            'crs' => $metadata['crs'] ?? self::CRS_GEOGRAFICO,
            'modalidad' => $metadata['modalidad'] ?? 'geografico',
            'geometrias' => $geometrias,
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $feature
     * @param  array<string, mixed>|null  $metadata
     */
    public function envoltorio(array $feature, ?array $metadata = null): string
    {
        return json_encode($this->coleccion($feature, $metadata), JSON_THROW_ON_ERROR);
    }
}
