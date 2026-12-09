<?php

use App\Models\AreaCultivo;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Datos;

test('un gestor puede crear y editar un area de cultivo con auditoria', function (): void {
    $usuario = Datos::usuario(User::ROL_INGENIERO);
    $this->actingAs($usuario);

    $lote = Datos::lote();

    $this->post('/areas-cultivo', [
        'lote_id' => $lote->id,
        'nombre' => 'Área norte',
        'superficie' => '40.50',
        'descripcion' => 'Sector norte del lote',
    ])->assertRedirect('/areas-cultivo');

    $area = AreaCultivo::query()->where('nombre', 'Área norte')->firstOrFail();

    $this->assertDatabaseHas('areas_cultivo', [
        'id' => $area->id,
        'lote_id' => $lote->id,
        'superficie' => 40.50,
    ]);
    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Creó área de cultivo',
        'entidad' => 'AreaCultivo',
        'entidad_id' => $area->id,
    ]);

    $this->put("/areas-cultivo/{$area->id}", [
        'lote_id' => $lote->id,
        'nombre' => 'Área norte actualizada',
        'superficie' => '35.00',
    ])->assertRedirect('/areas-cultivo');

    $this->assertDatabaseHas('areas_cultivo', ['id' => $area->id, 'nombre' => 'Área norte actualizada']);
});

test('el nombre del area debe ser unico dentro del mismo lote', function (): void {
    $this->actingAs(Datos::usuario());

    $lote = Datos::lote();
    Datos::area($lote, ['nombre' => 'Área repetida']);

    $this->post('/areas-cultivo', [
        'lote_id' => $lote->id,
        'nombre' => 'Área repetida',
        'superficie' => '10.00',
    ])->assertSessionHasErrors('nombre');
});

test('un propietario solo ve las areas de sus predios', function (): void {
    $propietario = Datos::usuario(User::ROL_PROPIETARIO);
    $propietarioAjeno = Datos::usuario(User::ROL_PROPIETARIO);

    $propio = Datos::predio(['user_id' => $propietario->id]);
    $ajeno = Datos::predio(['user_id' => $propietarioAjeno->id]);

    $areaPropia = Datos::area(Datos::lote(Datos::sector($propio)), ['nombre' => 'Área visible']);
    $areaAjena = Datos::area(Datos::lote(Datos::sector($ajeno)), ['nombre' => 'Área oculta']);

    $this->actingAs($propietario);

    $this->get('/areas-cultivo')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('agrotraza/Areas/Index')
            ->where('areas.meta.total', 1)
            ->where('areas.data.0.id', $areaPropia->id));

    $this->get("/areas-cultivo/{$areaAjena->id}/edit")->assertForbidden();
    $this->delete("/areas-cultivo/{$areaAjena->id}")->assertForbidden();
});

test('no se puede eliminar un area con ciclos asociados', function (): void {
    $this->actingAs(Datos::usuario());

    $area = Datos::area();
    Datos::ciclo($area->lote, null, ['area_cultivo_id' => $area->id]);

    $this->delete("/areas-cultivo/{$area->id}")->assertRedirect();

    $this->assertDatabaseHas('areas_cultivo', ['id' => $area->id]);
});
