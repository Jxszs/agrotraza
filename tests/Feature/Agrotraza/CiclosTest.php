<?php

use App\Models\CicloCultivo;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Datos;

test('un gestor puede iniciar un ciclo y la operacion queda auditada', function (): void {
    $usuario = Datos::usuario(User::ROL_ADMINISTRADOR);
    $this->actingAs($usuario);

    $lote = Datos::lote();
    $cultivo = Datos::cultivo();

    $this->post('/ciclos', [
        'cultivo_id' => $cultivo->id,
        'lote_id' => $lote->id,
        'fecha_inicio' => '2026-03-01',
        'fecha_estimada_cosecha' => '2026-06-15',
        'superficie' => '40.00',
        'estado' => 'planificado',
    ])->assertRedirect();

    $ciclo = CicloCultivo::query()->firstOrFail();

    expect($ciclo->lote_id)->toBe($lote->id)
        ->and($ciclo->cultivo_id)->toBe($cultivo->id)
        ->and((float) $ciclo->superficie)->toBe(40.0);

    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Inició ciclo de cultivo',
        'entidad' => 'Ciclo',
        'entidad_id' => $ciclo->id,
    ]);

    $this->get("/ciclos/{$ciclo->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('agrotraza/Ciclos/Show')
            ->where('ciclo.id', $ciclo->id)
            ->where('ciclo.superficie', 40));
});

test('las fechas del ciclo deben ser cronologicas', function (): void {
    $this->actingAs(Datos::usuario());

    $lote = Datos::lote();

    $this->post('/ciclos', [
        'cultivo_id' => Datos::cultivo()->id,
        'lote_id' => $lote->id,
        'fecha_inicio' => '2026-03-01',
        'fecha_plantacion' => '2026-02-20',
        'superficie' => '10.00',
        'estado' => 'planificado',
    ])->assertSessionHasErrors('fecha_plantacion');

    $this->assertDatabaseCount('ciclos_cultivo', 0);
});

test('el area de cultivo debe pertenecer al lote del ciclo', function (): void {
    $this->actingAs(Datos::usuario());

    $areaAjena = Datos::area();

    $this->post('/ciclos', [
        'cultivo_id' => Datos::cultivo()->id,
        'lote_id' => Datos::lote()->id,
        'area_cultivo_id' => $areaAjena->id,
        'fecha_inicio' => '2026-03-01',
        'superficie' => '10.00',
        'estado' => 'planificado',
    ])->assertSessionHasErrors('area_cultivo_id');
});

test('la superficie del ciclo no puede superar la superficie del area', function (): void {
    $this->actingAs(Datos::usuario());

    $area = Datos::area(null, ['superficie' => 20]);

    $this->post('/ciclos', [
        'cultivo_id' => Datos::cultivo()->id,
        'lote_id' => $area->lote_id,
        'area_cultivo_id' => $area->id,
        'fecha_inicio' => '2026-03-01',
        'superficie' => '25.00',
        'estado' => 'planificado',
    ])->assertSessionHasErrors('superficie');
});

test('se rechaza un ciclo simultaneo que excede la superficie disponible del lote', function (): void {
    $this->actingAs(Datos::usuario());

    $lote = Datos::lote(null, ['superficie' => 100]);
    Datos::ciclo($lote, null, ['superficie' => 80, 'fecha_inicio' => '2026-01-01', 'fecha_estimada_cosecha' => '2026-12-31']);

    $this->post('/ciclos', [
        'cultivo_id' => Datos::cultivo()->id,
        'lote_id' => $lote->id,
        'fecha_inicio' => '2026-04-01',
        'fecha_estimada_cosecha' => '2026-07-01',
        'superficie' => '30.00',
        'estado' => 'planificado',
    ])->assertSessionHasErrors('superficie');

    $this->assertDatabaseCount('ciclos_cultivo', 1);
});

test('se permiten ciclos simultaneos en areas distintas del mismo lote', function (): void {
    $this->actingAs(Datos::usuario());

    $lote = Datos::lote(null, ['superficie' => 100]);
    $areaUno = Datos::area($lote, ['superficie' => 40]);
    $areaDos = Datos::area($lote, ['superficie' => 40]);
    $cultivo = Datos::cultivo();

    Datos::ciclo($lote, $cultivo, ['area_cultivo_id' => $areaUno->id, 'superficie' => 40, 'fecha_inicio' => '2026-03-01']);

    $this->post('/ciclos', [
        'cultivo_id' => $cultivo->id,
        'lote_id' => $lote->id,
        'area_cultivo_id' => $areaDos->id,
        'fecha_inicio' => '2026-03-01',
        'superficie' => '40.00',
        'estado' => 'en_curso',
    ])->assertRedirect();

    $this->assertDatabaseCount('ciclos_cultivo', 2);
});

test('si el lote no tiene superficie registrada se permite el ciclo y se documenta la limitacion', function (): void {
    $this->actingAs(Datos::usuario());

    $lote = Datos::lote(null, ['superficie' => null]);
    Datos::ciclo($lote, null, ['superficie' => 50, 'fecha_inicio' => '2026-01-01', 'fecha_estimada_cosecha' => '2026-12-31']);

    $this->post('/ciclos', [
        'cultivo_id' => Datos::cultivo()->id,
        'lote_id' => $lote->id,
        'fecha_inicio' => '2026-05-01',
        'superficie' => '50.00',
        'estado' => 'planificado',
    ])->assertRedirect();

    $this->assertDatabaseCount('ciclos_cultivo', 2);
});

test('un ciclo puede finalizarse y no puede finalizarse dos veces', function (): void {
    $usuario = Datos::usuario();
    $this->actingAs($usuario);

    $ciclo = Datos::ciclo();

    $this->patch("/ciclos/{$ciclo->id}/finalizar")->assertRedirect();

    $this->assertDatabaseHas('ciclos_cultivo', [
        'id' => $ciclo->id,
        'estado' => 'finalizado',
    ]);
    $this->assertDatabaseHas('auditorias', [
        'accion' => 'Finalizó ciclo de cultivo',
        'entidad_id' => $ciclo->id,
    ]);

    $this->patch("/ciclos/{$ciclo->id}/finalizar")->assertRedirect();

    $this->assertDatabaseHas('ciclos_cultivo', ['id' => $ciclo->id, 'estado' => 'finalizado']);
});

test('no se puede eliminar un ciclo con actividades pero si uno sin ellas', function (): void {
    $this->actingAs(Datos::usuario());

    $conActividades = Datos::ciclo();
    Datos::actividad($conActividades->lote, ['ciclo_id' => $conActividades->id]);

    $this->delete("/ciclos/{$conActividades->id}")->assertRedirect();
    $this->assertDatabaseHas('ciclos_cultivo', ['id' => $conActividades->id]);

    $sinActividades = Datos::ciclo();

    $this->delete("/ciclos/{$sinActividades->id}")->assertRedirect();
    $this->assertDatabaseMissing('ciclos_cultivo', ['id' => $sinActividades->id]);
    $this->assertDatabaseHas('auditorias', [
        'accion' => 'Eliminó ciclo de cultivo',
        'entidad_id' => $sinActividades->id,
    ]);
});

test('un propietario solo ve los ciclos de sus predios', function (): void {
    $propietario = Datos::usuario(User::ROL_PROPIETARIO);
    $ajeno = Datos::usuario(User::ROL_PROPIETARIO);

    $cicloPropio = Datos::ciclo(Datos::lote(Datos::sector(Datos::predio(['user_id' => $propietario->id]))));
    $cicloAjeno = Datos::ciclo(Datos::lote(Datos::sector(Datos::predio(['user_id' => $ajeno->id]))));

    $this->actingAs($propietario);

    $this->get('/ciclos')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('agrotraza/Ciclos/Index')
            ->where('ciclos.meta.total', 1)
            ->where('ciclos.data.0.id', $cicloPropio->id));

    $this->get("/ciclos/{$cicloAjeno->id}")->assertForbidden();
    $this->get('/ciclos/create')->assertForbidden();
});

test('una actividad solo puede vincularse a un ciclo de su lote y se muestra en el listado', function (): void {
    $this->actingAs(Datos::usuario());

    $lote = Datos::lote();
    $otroLote = Datos::lote();
    $ciclo = Datos::ciclo($lote);

    $datosBase = [
        'tipo' => 'labor',
        'fecha' => '2026-03-10',
        'operario' => 'Operario de prueba',
        'estado' => 'registrada',
    ];

    $this->post('/actividades', $datosBase + [
        'lote_id' => $otroLote->id,
        'ciclo_id' => $ciclo->id,
    ])->assertSessionHasErrors('ciclo_id');

    $this->post('/actividades', $datosBase + [
        'lote_id' => $lote->id,
        'ciclo_id' => $ciclo->id,
    ])->assertRedirect('/actividades');

    $this->assertDatabaseHas('actividades', [
        'lote_id' => $lote->id,
        'ciclo_id' => $ciclo->id,
    ]);

    $this->get('/actividades')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('agrotraza/Actividades/Index')
            ->where('actividades.data.0.ciclo_id', $ciclo->id)
            ->etc());
});
