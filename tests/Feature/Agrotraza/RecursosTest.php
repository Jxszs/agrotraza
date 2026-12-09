<?php

use App\Models\EstimacionRecurso;
use App\Models\Recurso;
use App\Models\UnidadMedida;
use App\Models\User;
use App\Models\UsoRecurso;
use App\Services\RecursoService;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Datos;

test('un administrador gestiona el catalogo de recursos con auditoria', function (): void {
    $usuario = Datos::usuario(User::ROL_ADMINISTRADOR);
    $this->actingAs($usuario);

    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);

    $this->post('/recursos', [
        'nombre' => 'Compost',
        'tipo' => 'fertilizante',
        'unidad_id' => $kg->id,
        'dosis_referencia' => '2',
        'activo' => true,
    ])->assertRedirect('/recursos');

    $recurso = Recurso::query()->where('nombre', 'Compost')->firstOrFail();

    $this->assertDatabaseHas('recursos', [
        'id' => $recurso->id,
        'tipo' => 'fertilizante',
        'dosis_referencia' => 2,
    ]);
    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Creó recurso',
        'entidad' => 'Recurso',
        'entidad_id' => $recurso->id,
    ]);

    $this->put("/recursos/{$recurso->id}", [
        'nombre' => 'Compost orgánico',
        'tipo' => 'fertilizante',
        'unidad_id' => $kg->id,
        'dosis_referencia' => '3',
    ])->assertRedirect('/recursos');

    $this->assertDatabaseHas('recursos', [
        'id' => $recurso->id,
        'nombre' => 'Compost orgánico',
        'dosis_referencia' => 3,
    ]);

    $this->patch("/recursos/{$recurso->id}/estado", ['activo' => false])->assertRedirect();

    expect((bool) $recurso->fresh()->activo)->toBeFalse();
    $this->assertDatabaseHas('auditorias', [
        'accion' => 'Cambió estado de recurso',
        'entidad_id' => $recurso->id,
    ]);
});

test('la estimacion de recurso calcula superficie por dosis y queda auditada', function (): void {
    $usuario = Datos::usuario(User::ROL_INGENIERO);
    $this->actingAs($usuario);

    $ciclo = Datos::ciclo();
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);
    $recurso = Datos::recurso($kg);

    $this->post('/recursos/planificacion/estimaciones', [
        'ciclo_id' => $ciclo->id,
        'recurso_id' => $recurso->id,
        'unidad_id' => $kg->id,
        'superficie_ha' => '3',
        'dosis' => '2.5',
    ])->assertRedirect("/recursos/planificacion/{$ciclo->id}");

    $estimacion = EstimacionRecurso::query()->firstOrFail();

    expect((float) $estimacion->cantidad_estimada)->toBe(7.5)
        ->and((float) $estimacion->cantidad_base)->toBe(7.5)
        ->and($estimacion->user_id)->toBe($usuario->id);

    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Registró estimación de recurso',
        'entidad' => 'EstimacionRecurso',
        'entidad_id' => $estimacion->id,
    ]);

    $this->get("/recursos/planificacion/{$ciclo->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('agrotraza/Recursos/Planificacion/Show')
            ->has('filas', 1)
            ->where('filas.0.estimada_base', 7.5)
            ->where('filas.0.usada_base', 0)
            ->where('filas.0.unidad_base', 'kg')
            ->has('estimaciones', 1));
});

test('una nueva estimacion de recurso se guarda como snapshot sin sobrescribir la anterior', function (): void {
    $this->actingAs(Datos::usuario());

    $ciclo = Datos::ciclo();
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);
    $recurso = Datos::recurso($kg);

    foreach (['2', '3'] as $dosis) {
        $this->post('/recursos/planificacion/estimaciones', [
            'ciclo_id' => $ciclo->id,
            'recurso_id' => $recurso->id,
            'unidad_id' => $kg->id,
            'superficie_ha' => '4',
            'dosis' => $dosis,
        ])->assertRedirect();
    }

    expect(EstimacionRecurso::query()->count())->toBe(2);

    $this->get("/recursos/planificacion/{$ciclo->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->where('filas.0.estimada_base', 12)
            ->where('filas.0.estimaciones_count', 2)
            ->has('estimaciones', 2));
});

test('los usos parciales se suman y se comparan con la estimacion convertida', function (): void {
    $this->actingAs(Datos::usuario());

    $ciclo = Datos::ciclo();
    $tonelada = Datos::unidad(['simbolo' => 't', 'factor_base' => 1000]);
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);
    $recurso = Datos::recurso($tonelada);

    $this->post('/recursos/planificacion/estimaciones', [
        'ciclo_id' => $ciclo->id,
        'recurso_id' => $recurso->id,
        'unidad_id' => $tonelada->id,
        'superficie_ha' => '3',
        'dosis' => '0.012',
    ])->assertRedirect();

    foreach ([['cantidad' => '20', 'fecha' => '2026-05-01'], ['cantidad' => '10', 'fecha' => '2026-05-15']] as $uso) {
        $this->post('/recursos/planificacion/usos', [
            'ciclo_id' => $ciclo->id,
            'recurso_id' => $recurso->id,
            'unidad_id' => $kg->id,
            'cantidad' => $uso['cantidad'],
            'fecha' => $uso['fecha'],
        ])->assertRedirect();
    }

    expect(UsoRecurso::query()->count())->toBe(2);

    $this->get("/recursos/planificacion/{$ciclo->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->where('filas.0.estimada_base', 36)
            ->where('filas.0.usada_base', 30)
            ->where('filas.0.diferencia', -6)
            ->where('filas.0.porcentaje', -16.67)
            ->where('filas.0.comparable', true)
            ->has('usos', 2));
});

test('no se permite registrar un uso con unidad de tipo distinto al del recurso', function (): void {
    $this->actingAs(Datos::usuario());

    $ciclo = Datos::ciclo();
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);
    $litro = Datos::unidad(['simbolo' => 'L', 'tipo' => 'volumen', 'factor_base' => 1]);
    $recurso = Datos::recurso($kg);

    $this->post('/recursos/planificacion/usos', [
        'ciclo_id' => $ciclo->id,
        'recurso_id' => $recurso->id,
        'unidad_id' => $litro->id,
        'cantidad' => '5',
        'fecha' => '2026-05-01',
    ])->assertSessionHasErrors('unidad_id');

    expect(UsoRecurso::query()->count())->toBe(0);
});

test('un uso de recurso se puede corregir y la correccion queda auditada', function (): void {
    $usuario = Datos::usuario();
    $this->actingAs($usuario);

    $ciclo = Datos::ciclo();
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);
    $recurso = Datos::recurso($kg);

    $this->post('/recursos/planificacion/usos', [
        'ciclo_id' => $ciclo->id,
        'recurso_id' => $recurso->id,
        'unidad_id' => $kg->id,
        'cantidad' => '10',
        'fecha' => '2026-05-01',
    ])->assertRedirect();

    $uso = UsoRecurso::query()->firstOrFail();

    $this->put("/recursos/planificacion/usos/{$uso->id}", [
        'ciclo_id' => $ciclo->id,
        'recurso_id' => $recurso->id,
        'unidad_id' => $kg->id,
        'cantidad' => '15',
        'fecha' => '2026-05-02',
    ])->assertRedirect();

    expect((float) $uso->fresh()->cantidad)->toBe(15.0)
        ->and((float) $uso->fresh()->cantidad_base)->toBe(15.0);

    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Actualizó uso de recurso',
        'entidad' => 'UsoRecurso',
        'entidad_id' => $uso->id,
    ]);
});

test('recursos y unidades usados por historial no se eliminan', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);
    $recurso = Datos::recurso($kg);
    $ciclo = Datos::ciclo();

    app(RecursoService::class)->registrarEstimacion([
        'ciclo_id' => $ciclo->id,
        'recurso_id' => $recurso->id,
        'unidad_id' => $kg->id,
        'superficie_ha' => 1,
        'dosis' => 1,
    ]);

    $this->delete("/recursos/{$recurso->id}")->assertRedirect();
    $this->delete("/unidades-medida/{$kg->id}")->assertRedirect();

    expect(Recurso::query()->whereKey($recurso->id)->exists())->toBeTrue()
        ->and(UnidadMedida::query()->whereKey($kg->id)->exists())->toBeTrue();
});

test('el propietario consulta planificacion pero no registra ni ve ciclos ajenos', function (): void {
    $propietario = Datos::usuario(User::ROL_PROPIETARIO);
    $this->actingAs($propietario);

    $cicloPropio = Datos::ciclo(Datos::lote(Datos::sector(Datos::predio([
        'user_id' => $propietario->id,
        'propietario' => $propietario->name,
    ]))));
    $cicloAjeno = Datos::ciclo();
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);
    $recurso = Datos::recurso($kg);

    $this->get('/recursos/planificacion')->assertOk();
    $this->get("/recursos/planificacion/{$cicloPropio->id}")->assertOk();
    $this->get("/recursos/planificacion/{$cicloAjeno->id}")->assertForbidden();
    $this->get('/recursos/planificacion/estimaciones/create')->assertForbidden();
    $this->get('/recursos/planificacion/usos/create')->assertForbidden();
    $this->get('/recursos/create')->assertForbidden();

    $this->post('/recursos/planificacion/estimaciones', [
        'ciclo_id' => $cicloPropio->id, 'recurso_id' => $recurso->id, 'unidad_id' => $kg->id,
        'superficie_ha' => '1', 'dosis' => '1',
    ])->assertForbidden();

    $this->post('/recursos/planificacion/usos', [
        'ciclo_id' => $cicloPropio->id, 'recurso_id' => $recurso->id, 'unidad_id' => $kg->id,
        'cantidad' => '1', 'fecha' => '2026-05-01',
    ])->assertForbidden();
});

test('el servicio rechaza recursos inactivos y ciclos no visibles', function (): void {
    $servicio = app(RecursoService::class);
    $propietario = Datos::usuario(User::ROL_PROPIETARIO);
    $otro = Datos::usuario(User::ROL_PROPIETARIO);
    $this->actingAs($propietario);

    $cicloPropio = Datos::ciclo(Datos::lote(Datos::sector(Datos::predio([
        'user_id' => $propietario->id,
        'propietario' => $propietario->name,
    ]))));
    $cicloAjeno = Datos::ciclo(Datos::lote(Datos::sector(Datos::predio([
        'user_id' => $otro->id,
        'propietario' => $otro->name,
    ]))));
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);
    $recursoActivo = Datos::recurso($kg);
    $recursoInactivo = Datos::recurso($kg, ['activo' => false]);

    expect(fn () => $servicio->registrarEstimacion([
        'ciclo_id' => $cicloAjeno->id, 'recurso_id' => $recursoActivo->id, 'unidad_id' => $kg->id,
        'superficie_ha' => 1, 'dosis' => 1,
    ]))->toThrow(ValidationException::class);

    expect(fn () => $servicio->registrarEstimacion([
        'ciclo_id' => $cicloPropio->id, 'recurso_id' => $recursoInactivo->id, 'unidad_id' => $kg->id,
        'superficie_ha' => 1, 'dosis' => 1,
    ]))->toThrow(ValidationException::class);

    expect(EstimacionRecurso::query()->count())->toBe(0);
});
