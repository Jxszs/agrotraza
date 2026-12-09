<?php

use App\Models\Actividad;
use App\Models\Lote;
use App\Models\MapaLote;
use App\Models\MapaPredio;
use App\Models\MapaSector;
use App\Models\Predio;
use App\Models\Sector;
use App\Models\User;
use App\Models\VersionMapaLote;
use App\Models\VersionMapaPredio;
use App\Models\VersionMapaSector;
use App\Services\TrazadoPredioService;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Datos;

/**
 * @param  array<int, array<int, float>>  $anillo
 * @return array<string, mixed>
 */
function featureTrazado(string $tipo, string $clave, array $anillo, array $extra = []): array
{
    return [
        'type' => 'Feature',
        'properties' => array_merge([
            'tipo' => $tipo,
            'clave' => $clave,
        ], $extra),
        'geometry' => [
            'type' => 'Polygon',
            'coordinates' => [$anillo],
        ],
    ];
}

/** @return array<string, mixed> */
function datosTrazado(?array $features = null): array
{
    $features ??= [
        featureTrazado('predio', 'predio', [
            [-68.15, -16.50], [-68.10, -16.50], [-68.10, -16.55], [-68.15, -16.55], [-68.15, -16.50],
        ], ['id' => null, 'nombre' => 'Predio trazado']),
        featureTrazado('sector', 'sector-1', [
            [-68.149, -16.501], [-68.125, -16.501], [-68.125, -16.525], [-68.149, -16.525], [-68.149, -16.501],
        ], ['id' => null, 'nombre' => 'Sector Norte', 'descripcion' => 'Sector inicial']),
        featureTrazado('sector', 'sector-2', [
            [-68.124, -16.501], [-68.101, -16.501], [-68.101, -16.525], [-68.124, -16.525], [-68.124, -16.501],
        ], ['id' => null, 'nombre' => 'Sector Sur', 'descripcion' => '']),
        featureTrazado('lote', 'lote-1', [
            [-68.148, -16.502], [-68.140, -16.502], [-68.140, -16.510], [-68.148, -16.510], [-68.148, -16.502],
        ], ['id' => null, 'sector_clave' => 'sector-1', 'nombre' => 'Lote A1', 'estado' => 'disponible']),
        featureTrazado('lote', 'lote-2', [
            [-68.123, -16.502], [-68.115, -16.502], [-68.115, -16.510], [-68.123, -16.510], [-68.123, -16.502],
        ], ['id' => null, 'sector_clave' => 'sector-2', 'nombre' => 'Lote B1', 'estado' => 'disponible']),
    ];

    return [
        'nombre' => 'Predio trazado',
        'propietario' => 'Propietario de prueba',
        'ubicacion' => 'Vereda Central',
        'superficie' => '2500',
        'activo' => 1,
        'motivo' => 'Trazado inicial',
        'geojson' => json_encode([
            'type' => 'FeatureCollection',
            'features' => $features,
        ], JSON_THROW_ON_ERROR),
    ];
}

test('un administrador crea predio, sectores y lotes desde un solo trazado', function (): void {
    $usuario = Datos::usuario(User::ROL_ADMINISTRADOR);
    $this->actingAs($usuario);

    $this->post('/predios', datosTrazado())->assertRedirect('/predios');

    $predio = Predio::query()->where('nombre', 'Predio trazado')->firstOrFail();
    $sector = $predio->sectores()->where('nombre', 'Sector Norte')->firstOrFail();
    $lote = Lote::query()->where('nombre', 'Lote A1')->firstOrFail();

    expect($predio->sectores()->count())->toBe(2)
        ->and($predio->lotes()->count())->toBe(2)
        ->and((float) $predio->superficie)->toBe(2500.0)
        ->and((float) $sector->superficie)->toBeGreaterThan(0)
        ->and((float) $lote->superficie)->toBeGreaterThan(0)
        ->and($lote->sector_id)->toBe($sector->id)
        ->and(MapaPredio::query()->where('predio_id', $predio->id)->exists())->toBeTrue()
        ->and(MapaSector::query()->count())->toBe(2)
        ->and(MapaLote::query()->count())->toBe(2)
        ->and(VersionMapaPredio::query()->count())->toBe(1)
        ->and(VersionMapaSector::query()->count())->toBe(2)
        ->and(VersionMapaLote::query()->count())->toBe(2);

    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Creó predio con trazado',
        'entidad' => 'Predio',
        'entidad_id' => $predio->id,
    ]);

    $this->get("/predios/{$predio->id}/edit")
        ->assertOk()
        ->assertInertia(function (AssertableInertia $pagina) use ($predio): void {
            $pagina
                ->component('agrotraza/Predios/Form')
                ->where('predio.id', $predio->id)
                ->has('versiones', 5);

            $geojson = $pagina->toArray()['props']['trazado']['geojson'] ?? null;

            expect($geojson)->toBeString()->toContain('Lote A1');
        });
});

test('se rechaza un sector que queda fuera del perimetro del predio', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $features = datosTrazado()['geojson'];
    $geojson = json_decode($features, true, 512, JSON_THROW_ON_ERROR);
    $geojson['features'][1]['geometry']['coordinates'][0] = [
        [-67.50, -15.50], [-67.45, -15.50], [-67.45, -15.55], [-67.50, -15.55], [-67.50, -15.50],
    ];

    $datos = datosTrazado();
    $datos['geojson'] = json_encode($geojson, JSON_THROW_ON_ERROR);

    $this->post('/predios', $datos)->assertSessionHasErrors('geojson');

    expect(Predio::query()->count())->toBe(0)
        ->and(MapaPredio::query()->count())->toBe(0);
});

test('editar una geometria conserva versiones y no elimina lotes con actividades', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $this->post('/predios', datosTrazado())->assertRedirect();

    $predio = Predio::query()->where('nombre', 'Predio trazado')->firstOrFail();
    $lote = Lote::query()->where('nombre', 'Lote A1')->firstOrFail();
    $actividad = Datos::actividad($lote);

    $servicio = app(TrazadoPredioService::class);
    $geojson = json_decode($servicio->geojsonActual($predio), true, 512, JSON_THROW_ON_ERROR);

    foreach ($geojson['features'] as &$feature) {
        if ($feature['properties']['clave'] === 'lote-1') {
            $feature['geometry']['coordinates'][0][1][0] = -68.142;
        }
    }
    unset($feature);

    $datos = datosTrazado();
    $datos['geojson'] = json_encode($geojson, JSON_THROW_ON_ERROR);
    $datos['motivo'] = 'Ajuste de límite interno';

    $this->put("/predios/{$predio->id}", $datos)->assertRedirect('/predios');

    expect(Actividad::query()->whereKey($actividad->id)->exists())->toBeTrue()
        ->and(Lote::query()->whereKey($lote->id)->exists())->toBeTrue()
        ->and((float) $predio->fresh()->superficie)->toBe(2500.0)
        ->and(VersionMapaPredio::query()->count())->toBe(1)
        ->and(VersionMapaSector::query()->count())->toBe(2)
        ->and(VersionMapaLote::query()->count())->toBe(3)
        ->and(VersionMapaLote::query()->where('motivo', 'Ajuste de límite interno')->exists())->toBeTrue();
});

test('no se puede retirar del trazado un lote con registros asociados', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $this->post('/predios', datosTrazado())->assertRedirect();

    $predio = Predio::query()->where('nombre', 'Predio trazado')->firstOrFail();
    $lote = Lote::query()->where('nombre', 'Lote A1')->firstOrFail();
    $actividad = Datos::actividad($lote);

    $servicio = app(TrazadoPredioService::class);
    $geojson = json_decode($servicio->geojsonActual($predio), true, 512, JSON_THROW_ON_ERROR);
    $geojson['features'] = array_values(array_filter(
        $geojson['features'],
        fn (array $feature): bool => ($feature['properties']['clave'] ?? null) !== 'lote-1',
    ));

    $datos = datosTrazado();
    $datos['geojson'] = json_encode($geojson, JSON_THROW_ON_ERROR);

    $this->put("/predios/{$predio->id}", $datos)->assertSessionHasErrors('geojson');

    expect(Lote::query()->whereKey($lote->id)->exists())->toBeTrue()
        ->and(Actividad::query()->whereKey($actividad->id)->exists())->toBeTrue();
});

test('editar el trazado conserva sectores y lotes sin geometria que no aparecen', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $this->post('/predios', datosTrazado())->assertRedirect();

    $predio = Predio::query()->where('nombre', 'Predio trazado')->firstOrFail();
    $sector = $predio->sectores()->where('nombre', 'Sector Norte')->firstOrFail();
    $extra = Datos::lote($sector, ['nombre' => 'Lote sin geometría']);

    $servicio = app(TrazadoPredioService::class);
    $datos = datosTrazado();
    $datos['geojson'] = $servicio->geojsonActual($predio);

    $this->put("/predios/{$predio->id}", $datos)->assertRedirect('/predios');

    expect(Lote::query()->whereKey($extra->id)->exists())->toBeTrue()
        ->and($predio->lotes()->count())->toBe(3)
        ->and(Sector::query()->whereKey($sector->id)->exists())->toBeTrue();
});

test('un propietario no puede iniciar el asistente de trazado', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_PROPIETARIO));

    $this->get('/predios/create')->assertForbidden();
    $this->post('/predios', datosTrazado())->assertForbidden();
});
