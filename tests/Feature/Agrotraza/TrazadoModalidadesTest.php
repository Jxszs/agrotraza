<?php

use App\Models\Lote;
use App\Models\MapaLote;
use App\Models\Predio;
use App\Models\Sector;
use App\Models\User;
use App\Models\VersionMapaLote;
use App\Services\GeoJsonService;
use App\Services\TrazadoPredioService;
use Tests\Support\Datos;

/**
 * @param  array<int, array<int, float>>  $anillo
 * @return array<string, mixed>
 */
function featureModalidad(string $tipo, string $clave, array $anillo, array $extra = []): array
{
    return [
        'type' => 'Feature',
        'properties' => array_merge(['tipo' => $tipo, 'clave' => $clave], $extra),
        'geometry' => [
            'type' => 'Polygon',
            'coordinates' => [$anillo],
        ],
    ];
}

/** @return array<string, mixed> */
function datosModalidad(array $features, ?array $metadata = null, string $motivo = 'Trazado inicial'): array
{
    return [
        'nombre' => 'Predio en planos',
        'propietario' => 'Propietario de prueba',
        'ubicacion' => 'Vereda Central',
        'superficie' => '2500',
        'activo' => 1,
        'motivo' => $motivo,
        'geojson' => json_encode([
            'type' => 'FeatureCollection',
            'metadata' => $metadata ?? [
                'modalidad' => 'plano',
                'crs' => 'local-m',
                'unidad' => 'm',
                'proveedor' => null,
            ],
            'features' => $features,
        ], JSON_THROW_ON_ERROR),
    ];
}

/** @return list<array<string, mixed>> */
function featuresPlanos(): array
{
    return [
        featureModalidad('predio', 'predio', [
            [0, 0], [200, 0], [200, 200], [0, 200], [0, 0],
        ], ['id' => null, 'nombre' => 'Predio en planos']),
        featureModalidad('sector', 'sector-1', [
            [10, 10], [190, 10], [190, 190], [10, 190], [10, 10],
        ], ['id' => null, 'nombre' => 'Sector plano', 'descripcion' => 'Sector en metros']),
        featureModalidad('lote', 'lote-1', [
            [20, 20], [100, 20], [100, 100], [20, 100], [20, 20],
        ], ['id' => null, 'sector_clave' => 'sector-1', 'nombre' => 'Lote plano', 'estado' => 'disponible']),
    ];
}

test('el trazado en metros calcula areas planares y conserva la metadata al reabrir', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $this->post('/predios', datosModalidad(featuresPlanos()))->assertRedirect('/predios');

    $predio = Predio::query()->where('nombre', 'Predio en planos')->firstOrFail();
    $sector = $predio->sectores()->firstOrFail();
    $lote = Lote::query()->where('nombre', 'Lote plano')->firstOrFail();

    expect((float) $predio->superficie)->toBe(2500.0)
        ->and((float) $sector->superficie)->toBe(3.24)
        ->and((float) $lote->superficie)->toBe(0.64)
        ->and($sector->mapa->geojson['metadata']['crs'])->toBe('local-m')
        ->and($sector->mapa->geojson['metadata']['modalidad'])->toBe('plano');

    $servicio = app(TrazadoPredioService::class);
    $geojson = json_decode($servicio->geojsonActual($predio), true, 512, JSON_THROW_ON_ERROR);

    expect($geojson['metadata']['crs'])->toBe('local-m')
        ->and($geojson['features'])->toHaveCount(3);
});

test('un trazado sin metadata se interpreta como geografico heredado', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $features = featuresPlanos();
    $datos = datosModalidad($features);
    $geojson = json_decode($datos['geojson'], true, 512, JSON_THROW_ON_ERROR);
    unset($geojson['metadata']);
    $datos['geojson'] = json_encode($geojson, JSON_THROW_ON_ERROR);

    $this->post('/predios', $datos)->assertSessionHasErrors('geojson');

    $predio = Predio::query()->where('nombre', 'Predio en planos')->first();

    expect($predio)->toBeNull()
        ->and(app(GeoJsonService::class)->metadata([])['crs'])->toBe(GeoJsonService::CRS_GEOGRAFICO);
});

test('se rechazan geometrias con un sistema de coordenadas distinto al del sobre', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $features = featuresPlanos();
    $features[1]['crs'] = GeoJsonService::CRS_GEOGRAFICO;

    $this->post('/predios', datosModalidad($features))->assertSessionHasErrors('geojson');

    expect(Predio::query()->count())->toBe(0);
});

test('cambiar el sistema de coordenadas genera una version nueva', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));
    $geojsonService = app(GeoJsonService::class);

    $geojson = json_decode(datosModalidad(featuresPlanos())['geojson'], true, 512, JSON_THROW_ON_ERROR);
    $plano = json_encode($geojson, JSON_THROW_ON_ERROR);

    $geojson['metadata'] = [
        'modalidad' => 'geografico',
        'crs' => 'CRS84',
        'unidad' => null,
        'proveedor' => 'osm',
    ];
    $geojson['features'] = [
        featureModalidad('predio', 'predio', [
            [-68.15, -16.50], [-68.10, -16.50], [-68.10, -16.55], [-68.15, -16.55], [-68.15, -16.50],
        ], ['id' => null, 'nombre' => 'Predio en planos']),
    ];
    $geografico = json_encode($geojson, JSON_THROW_ON_ERROR);

    expect($geojsonService->huella($plano))->not->toBe($geojsonService->huella($geografico));

    $geojson['metadata']['escala_visual'] = ['px_por_m' => 7.5];
    $conEscala = json_encode($geojson, JSON_THROW_ON_ERROR);

    expect($geojsonService->huella($geografico))->toBe($geojsonService->huella($conEscala));
});

test('la escala visual no altera las coordenadas guardadas', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $this->post('/predios', datosModalidad(featuresPlanos()))->assertRedirect();

    $predio = Predio::query()->where('nombre', 'Predio en planos')->firstOrFail();
    $servicio = app(TrazadoPredioService::class);
    $geojson = json_decode($servicio->geojsonActual($predio), true, 512, JSON_THROW_ON_ERROR);
    $geojson['metadata']['escala_visual'] = ['px_por_m' => 3.25];
    $datos = datosModalidad(featuresPlanos(), $geojson['metadata']);
    $datos['geojson'] = json_encode($geojson, JSON_THROW_ON_ERROR);

    $this->put("/predios/{$predio->id}", $datos)->assertRedirect('/predios');
    $predio->refresh();

    expect(VersionMapaLote::query()->count())->toBe(1)
        ->and($predio->mapa->geojson['metadata']['escala_visual']['px_por_m'])->toBe(3.25)
        ->and($predio->mapa->geojson['features'][0]['geometry']['coordinates'][0][1])->toBe([200, 0]);
});

test('reabrir el asistente conserva todas las geometrias de un mapa de lote', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $this->post('/predios', datosModalidad(featuresPlanos()))->assertRedirect();

    $predio = Predio::query()->where('nombre', 'Predio en planos')->firstOrFail();
    $lote = Lote::query()->where('nombre', 'Lote plano')->firstOrFail();
    $geojson = $lote->mapa->geojson;
    $geojson['features'][] = featureModalidad('lote', 'lote-extra', [
        [30, 30], [60, 30], [60, 60], [30, 60], [30, 30],
    ], ['sector_clave' => 'sector-1']);
    $lote->mapa->update(['geojson' => $geojson]);

    $servicio = app(TrazadoPredioService::class);
    $actual = json_decode($servicio->geojsonActual($predio), true, 512, JSON_THROW_ON_ERROR);
    $claves = array_column(array_column($actual['features'], 'properties'), 'clave');

    expect($claves)->toContain('lote-'.$lote->id)
        ->toContain('lote-'.$lote->id.'-1')
        ->toHaveCount(4);

    expect(MapaLote::query()->whereKey($lote->mapa->id)->exists())->toBeTrue()
        ->and(Sector::query()->count())->toBe(1);
});
