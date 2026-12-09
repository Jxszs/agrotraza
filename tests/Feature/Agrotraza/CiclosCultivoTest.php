<?php

use App\Models\Actividad;
use App\Models\AreaCultivo;
use App\Models\Auditoria;
use App\Models\CicloCultivo;
use App\Models\Cultivo;
use App\Models\Lote;
use App\Models\Predio;
use App\Models\Sector;
use App\Models\User;

function crearCiclosEscenario(string $rol = User::ROL_ADMINISTRADOR, float $superficieLote = 10): array
{
    $usuario = User::factory()->create(['role' => $rol]);

    $predio = Predio::query()->create([
        'nombre' => 'Predio ciclos '.fake()->unique()->numberBetween(1, 99999),
        'propietario' => $usuario->name,
        'ubicacion' => null,
        'superficie' => 100,
        'user_id' => $rol === User::ROL_PROPIETARIO ? $usuario->id : null,
        'activo' => true,
    ]);
    $sector = Sector::query()->create(['predio_id' => $predio->id, 'nombre' => 'Sector A']);
    $lote = Lote::query()->create([
        'sector_id' => $sector->id,
        'nombre' => 'Lote A',
        'superficie' => $superficieLote,
        'estado' => 'disponible',
    ]);
    $cultivo = Cultivo::query()->create(['nombre' => 'Tomate '.fake()->unique()->numberBetween(1, 99999), 'estado' => 'activo']);

    return [$usuario, $lote, $cultivo];
}

/** @return array<string, mixed> */
function datosCiclo(Cultivo $cultivo, Lote $lote, array $sobrescribir = []): array
{
    return array_merge([
        'cultivo_id' => $cultivo->id,
        'lote_id' => $lote->id,
        'area_cultivo_id' => '',
        'responsable_id' => '',
        'fecha_inicio' => '2026-01-01',
        'fecha_plantacion' => '2026-01-05',
        'fecha_estimada_cosecha' => '2026-04-15',
        'fecha_finalizacion' => '',
        'superficie' => 4,
        'estado' => 'planificado',
        'observaciones' => null,
    ], $sobrescribir);
}

test('un ciclo puede iniciarse, consultarse y queda auditado', function () {
    [$usuario, $lote, $cultivo] = crearCiclosEscenario();
    $this->actingAs($usuario);

    $respuesta = $this->post(route('ciclos.store'), datosCiclo($cultivo, $lote));

    $respuesta->assertRedirect();

    $ciclo = CicloCultivo::query()->firstOrFail();

    expect($ciclo->cultivo_id)->toBe($cultivo->id)
        ->and($ciclo->lote_id)->toBe($lote->id)
        ->and((float) $ciclo->superficie)->toBe(4.0);

    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'entidad' => 'Ciclo',
        'entidad_id' => $ciclo->id,
    ]);

    $this->get(route('ciclos.show', $ciclo))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('agrotraza/Ciclos/Show')
            ->where('ciclo.id', $ciclo->id));
});

test('los ciclos históricos se conservan al iniciar uno nuevo en la misma temporada posterior', function () {
    [$usuario, $lote, $cultivo] = crearCiclosEscenario();
    $this->actingAs($usuario);

    $this->post(route('ciclos.store'), datosCiclo($cultivo, $lote, [
        'fecha_inicio' => '2026-01-01',
        'fecha_finalizacion' => '2026-05-01',
        'estado' => 'finalizado',
    ]))->assertRedirect();

    $this->post(route('ciclos.store'), datosCiclo($cultivo, $lote, [
        'fecha_inicio' => '2027-01-01',
        'fecha_plantacion' => '2027-01-10',
        'fecha_estimada_cosecha' => '2027-04-20',
        'superficie' => 4,
    ]))->assertRedirect();

    expect(CicloCultivo::query()->count())->toBe(2);

    $this->get(route('ciclos.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('ciclos.data', 2));
});

test('no se duplica la superficie contabilizada entre cultivos simultáneos del mismo lote', function () {
    [$usuario, $lote, $cultivo] = crearCiclosEscenario();
    $otroCultivo = Cultivo::query()->create(['nombre' => 'Maíz '.fake()->unique()->numberBetween(1, 99999), 'estado' => 'activo']);
    $this->actingAs($usuario);

    $this->post(route('ciclos.store'), datosCiclo($cultivo, $lote, ['superficie' => 6]))->assertRedirect();

    $this->post(route('ciclos.store'), datosCiclo($otroCultivo, $lote, [
        'superficie' => 5,
        'fecha_inicio' => '2026-02-01',
        'fecha_plantacion' => '2026-02-05',
    ]))->assertSessionHasErrors('superficie');

    $this->post(route('ciclos.store'), datosCiclo($otroCultivo, $lote, [
        'superficie' => 4,
        'fecha_inicio' => '2026-02-01',
        'fecha_plantacion' => '2026-02-05',
    ]))->assertRedirect();

    expect(CicloCultivo::query()->count())->toBe(2);
});

test('la superficie de un área limita el ciclo aunque el lote sea más grande', function () {
    [$usuario, $lote, $cultivo] = crearCiclosEscenario();
    $area = AreaCultivo::query()->create(['lote_id' => $lote->id, 'nombre' => 'Franja norte', 'superficie' => 3]);
    $this->actingAs($usuario);

    $this->post(route('ciclos.store'), datosCiclo($cultivo, $lote, [
        'area_cultivo_id' => $area->id,
        'superficie' => 4,
    ]))->assertSessionHasErrors('superficie');

    $this->post(route('ciclos.store'), datosCiclo($cultivo, $lote, [
        'area_cultivo_id' => $area->id,
        'superficie' => 3,
    ]))->assertRedirect();
});

test('un área de otro lote no puede asociarse al ciclo', function () {
    [$usuario, $lote, $cultivo] = crearCiclosEscenario();
    $otroSector = Sector::query()->create(['predio_id' => $lote->sector->predio_id, 'nombre' => 'Sector B']);
    $otroLote = Lote::query()->create([
        'sector_id' => $otroSector->id,
        'nombre' => 'Lote B',
        'superficie' => 10,
        'estado' => 'disponible',
    ]);
    $area = AreaCultivo::query()->create(['lote_id' => $otroLote->id, 'nombre' => 'Franja sur', 'superficie' => 5]);
    $this->actingAs($usuario);

    $this->post(route('ciclos.store'), datosCiclo($cultivo, $lote, [
        'area_cultivo_id' => $area->id,
        'superficie' => 2,
    ]))->assertSessionHasErrors('area_cultivo_id');
});

test('las fechas incoherentes y los cultivos inactivos se rechazan', function () {
    [$usuario, $lote, $cultivo] = crearCiclosEscenario();
    $this->actingAs($usuario);

    $this->post(route('ciclos.store'), datosCiclo($cultivo, $lote, [
        'fecha_plantacion' => '2025-12-01',
    ]))->assertSessionHasErrors('fecha_plantacion');

    $cultivo->update(['estado' => 'inactivo']);

    $this->post(route('ciclos.store'), datosCiclo($cultivo, $lote))->assertSessionHasErrors('cultivo_id');
});

test('finalizar un ciclo libera superficie y conserva el registro', function () {
    [$usuario, $lote, $cultivo] = crearCiclosEscenario();
    $this->actingAs($usuario);

    $this->post(route('ciclos.store'), datosCiclo($cultivo, $lote, ['superficie' => 10]))->assertRedirect();
    $ciclo = CicloCultivo::query()->firstOrFail();

    $this->patch(route('ciclos.finalizar', $ciclo))->assertRedirect();

    expect($ciclo->fresh()->estado)->toBe('finalizado')
        ->and($ciclo->fresh()->fecha_finalizacion)->not->toBeNull();

    $otroCultivo = Cultivo::query()->create(['nombre' => 'Soya '.fake()->unique()->numberBetween(1, 99999), 'estado' => 'activo']);
    $this->post(route('ciclos.store'), datosCiclo($otroCultivo, $lote, ['superficie' => 10]))->assertRedirect();

    expect(CicloCultivo::query()->count())->toBe(2);
});

test('un ciclo con actividades no se elimina', function () {
    [$usuario, $lote, $cultivo] = crearCiclosEscenario();
    $this->actingAs($usuario);

    $ciclo = CicloCultivo::query()->create([
        'cultivo_id' => $cultivo->id,
        'lote_id' => $lote->id,
        'fecha_inicio' => '2026-01-01',
        'superficie' => 2,
        'estado' => 'en_curso',
    ]);
    Actividad::query()->create([
        'lote_id' => $lote->id,
        'ciclo_id' => $ciclo->id,
        'tipo' => 'labor',
        'fecha' => '2026-01-10',
        'operario' => 'Juan Pérez',
        'estado' => 'finalizada',
    ]);

    $this->delete(route('ciclos.destroy', $ciclo))->assertSessionHas('inertia.flash_data.toast');

    expect(CicloCultivo::query()->whereKey($ciclo->id)->exists())->toBeTrue();
});

test('un propietario no puede iniciar ciclos ni ver ciclos de otros predios', function () {
    [$propietario, $lote, $cultivo] = crearCiclosEscenario(User::ROL_PROPIETARIO);
    $this->actingAs($propietario);

    $this->get(route('ciclos.create'))->assertForbidden();
    $this->post(route('ciclos.store'), datosCiclo($cultivo, $lote))->assertForbidden();

    $otroUsuario = User::factory()->create(['role' => User::ROL_ADMINISTRADOR]);
    $otroPredio = Predio::query()->create([
        'nombre' => 'Predio ajeno',
        'propietario' => 'Otro',
        'ubicacion' => null,
        'superficie' => 10,
        'user_id' => null,
        'activo' => true,
    ]);
    $otroSector = Sector::query()->create(['predio_id' => $otroPredio->id, 'nombre' => 'Sector B']);
    $otroLote = Lote::query()->create([
        'sector_id' => $otroSector->id,
        'nombre' => 'Lote B',
        'superficie' => 5,
        'estado' => 'disponible',
    ]);
    $cicloAjeno = CicloCultivo::query()->create([
        'cultivo_id' => $cultivo->id,
        'lote_id' => $otroLote->id,
        'fecha_inicio' => '2026-01-01',
        'superficie' => 2,
        'estado' => 'en_curso',
    ]);

    $this->get(route('ciclos.show', $cicloAjeno))->assertForbidden();
    expect(Auditoria::query()->where('entidad', 'Ciclo')->count())->toBe(0);
    unset($otroUsuario);
});
