<?php

use App\Models\MapaLote;
use App\Models\User;
use App\Models\VersionMapaLote;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Datos;

/** @return array<string, mixed> */
function datosMapa(): array
{
    $geojson = [
        'type' => 'FeatureCollection',
        'features' => [[
            'type' => 'Feature',
            'properties' => [],
            'geometry' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [-68.15, -16.5],
                    [-68.14, -16.5],
                    [-68.14, -16.51],
                    [-68.15, -16.5],
                ]],
            ],
        ]],
    ];

    return [
        'nombre' => 'Mapa manual del lote',
        'descripcion' => 'Referencia dibujada en campo',
        'activo' => 1,
        'motivo' => 'Registro inicial',
        'geojson' => json_encode($geojson, JSON_THROW_ON_ERROR),
    ];
}

test('un gestor guarda un mapa manual sin modificar la superficie del lote', function (): void {
    $usuario = Datos::usuario(User::ROL_INGENIERO);
    $this->actingAs($usuario);

    $lote = Datos::lote(null, ['superficie' => 100]);
    $datos = datosMapa();

    $this->put("/lotes/{$lote->id}/mapa", $datos)->assertRedirect();

    $mapa = MapaLote::query()->firstOrFail();

    expect($mapa->lote_id)->toBe($lote->id)
        ->and($mapa->nombre)->toBe('Mapa manual del lote')
        ->and($mapa->geojson['type'])->toBe('FeatureCollection')
        ->and((float) $lote->fresh()->superficie)->toBe(100.0)
        ->and(VersionMapaLote::query()->count())->toBe(0);

    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Registró mapa de lote',
        'entidad' => 'MapaLote',
        'entidad_id' => $mapa->id,
    ]);

    $this->get("/lotes/{$lote->id}/mapa")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('agrotraza/Mapas/Index')
            ->where('mapa.id', $mapa->id)
            ->has('versiones', 0));
});

test('cada cambio de geometria conserva la version anterior', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $lote = Datos::lote();
    $inicial = datosMapa();

    $this->put("/lotes/{$lote->id}/mapa", $inicial)->assertRedirect();
    $geojsonInicial = json_decode($inicial['geojson'], true, 512, JSON_THROW_ON_ERROR);

    $cambio = datosMapa();
    $geojsonCambio = $geojsonInicial;
    $geojsonCambio['features'][0]['geometry']['coordinates'][0][1][0] = -68.12;
    $cambio['geojson'] = json_encode($geojsonCambio, JSON_THROW_ON_ERROR);
    $cambio['motivo'] = 'Ajuste observado en campo';

    $this->put("/lotes/{$lote->id}/mapa", $cambio)->assertRedirect();

    expect(VersionMapaLote::query()->count())->toBe(1);

    $version = VersionMapaLote::query()->firstOrFail();

    expect($version->numero_version)->toBe(1)
        ->and($version->motivo)->toBe('Ajuste observado en campo')
        ->and($version->geojson)->toEqual($geojsonInicial)
        ->and($version->geojson_crudo)->toBe($inicial['geojson'])
        ->and($version->user_id)->not->toBeNull()
        ->and($lote->fresh()->mapa->geojson)->toEqual($geojsonCambio);
});

test('se rechaza geojson invalido', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_INGENIERO));

    $lote = Datos::lote();
    $datos = datosMapa();
    $datos['geojson'] = '{"type":"FeatureCollection","features":[{"type":"Feature","geometry":{"type":"Polygon","coordinates":[[[999,999]]]}}]}';

    $this->put("/lotes/{$lote->id}/mapa", $datos)->assertSessionHasErrors('geojson');

    expect(MapaLote::query()->count())->toBe(0);
});

test('el propietario ve el mapa pero no puede editarlo', function (): void {
    $usuario = Datos::usuario(User::ROL_PROPIETARIO);
    $this->actingAs($usuario);

    $predio = Datos::predio(['user_id' => $usuario->id]);
    $lote = Datos::lote(Datos::sector($predio));

    $this->get("/lotes/{$lote->id}/mapa")->assertOk();
    $this->put("/lotes/{$lote->id}/mapa", datosMapa())->assertForbidden();
    $this->delete("/lotes/{$lote->id}/mapa")->assertForbidden();
});

test('al eliminar el mapa se conserva la ultima geometria en el historial', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $lote = Datos::lote();
    $this->put("/lotes/{$lote->id}/mapa", datosMapa())->assertRedirect();

    $cambio = datosMapa();
    $geojson = json_decode($cambio['geojson'], true, 512, JSON_THROW_ON_ERROR);
    $geojson['features'][0]['geometry']['coordinates'][0][1][0] = -68.12;
    $cambio['geojson'] = json_encode($geojson, JSON_THROW_ON_ERROR);
    $this->put("/lotes/{$lote->id}/mapa", $cambio)->assertRedirect();

    $this->delete("/lotes/{$lote->id}/mapa", ['motivo' => 'Mapa sustituido'])->assertRedirect();

    expect(MapaLote::query()->where('lote_id', $lote->id)->exists())->toBeFalse()
        ->and(VersionMapaLote::query()->count())->toBe(2)
        ->and(VersionMapaLote::query()->whereNull('mapa_lote_id')->count())->toBe(2)
        ->and(VersionMapaLote::query()->where('motivo', 'Mapa sustituido')->exists())->toBeTrue()
        ->and((float) $lote->fresh()->superficie)->toBe(100.0);
});
