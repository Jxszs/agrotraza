<?php

use App\Models\EstimacionProduccion;
use App\Models\ProduccionReal;
use App\Models\User;
use App\Services\ProduccionService;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Datos;

test('la estimacion calcula superficie por rendimiento y queda auditada', function (): void {
    $usuario = Datos::usuario(User::ROL_INGENIERO);
    $this->actingAs($usuario);

    $ciclo = Datos::ciclo();
    $tonelada = Datos::unidad(['simbolo' => 't', 'factor_base' => 1000]);

    $this->post('/produccion/estimaciones', [
        'ciclo_id' => $ciclo->id,
        'unidad_id' => $tonelada->id,
        'superficie_ha' => '3',
        'rendimiento' => '12',
    ])->assertRedirect("/produccion/{$ciclo->id}");

    $estimacion = EstimacionProduccion::query()->firstOrFail();

    expect((float) $estimacion->produccion_estimada)->toBe(36.0)
        ->and((float) $estimacion->produccion_base)->toBe(36000.0)
        ->and((float) $estimacion->factor_base)->toBe(1000.0)
        ->and($estimacion->user_id)->toBe($usuario->id);

    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Registró estimación de producción',
        'entidad' => 'Estimacion',
        'entidad_id' => $estimacion->id,
    ]);

    $this->get("/produccion/{$ciclo->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('agrotraza/Produccion/Show')
            ->where('comparacion.estimada_base', 36000)
            ->where('comparacion.unidad_base', 'kg')
            ->has('estimaciones', 1));
});

test('una nueva estimacion se guarda como snapshot sin sobrescribir la anterior', function (): void {
    $this->actingAs(Datos::usuario());

    $ciclo = Datos::ciclo();
    $unidad = Datos::unidad();

    $this->post('/produccion/estimaciones', [
        'ciclo_id' => $ciclo->id,
        'unidad_id' => $unidad->id,
        'superficie_ha' => '3',
        'rendimiento' => '10',
    ])->assertRedirect();

    $this->post('/produccion/estimaciones', [
        'ciclo_id' => $ciclo->id,
        'unidad_id' => $unidad->id,
        'superficie_ha' => '3',
        'rendimiento' => '12',
    ])->assertRedirect();

    expect(EstimacionProduccion::query()->count())->toBe(2);

    $this->get("/produccion/{$ciclo->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->where('comparacion.estimada_base', 36)
            ->where('comparacion.estimaciones_count', 2)
            ->has('estimaciones', 2));
});

test('el servicio convierte dentro del mismo tipo y rechaza mezclar unidades', function (): void {
    $servicio = app(ProduccionService::class);
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);
    $tonelada = Datos::unidad(['simbolo' => 't', 'factor_base' => 1000]);
    $litro = Datos::unidad(['simbolo' => 'L', 'tipo' => 'volumen', 'factor_base' => 1]);

    expect($servicio->convertir(1000, $kg, $tonelada))->toBe(1.0)
        ->and($servicio->convertir(1, $tonelada, $kg))->toBe(1000.0)
        ->and($servicio->aBase(12, $tonelada))->toBe(12000.0);

    expect(fn () => $servicio->convertir(1, $kg, $litro))->toThrow(ValidationException::class);
});

test('las cosechas parciales se suman y se comparan con la produccion proyectada', function (): void {
    $this->actingAs(Datos::usuario());

    $ciclo = Datos::ciclo();
    $tonelada = Datos::unidad(['simbolo' => 't', 'factor_base' => 1000]);
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);

    $this->post('/produccion/estimaciones', [
        'ciclo_id' => $ciclo->id,
        'unidad_id' => $tonelada->id,
        'superficie_ha' => '3',
        'rendimiento' => '12',
    ])->assertRedirect();

    foreach ([['cantidad' => '10000', 'fecha' => '2026-06-01'], ['cantidad' => '5000', 'fecha' => '2026-06-15']] as $cosecha) {
        $this->post('/produccion/reales', [
            'ciclo_id' => $ciclo->id,
            'unidad_id' => $kg->id,
            'cantidad' => $cosecha['cantidad'],
            'fecha' => $cosecha['fecha'],
        ])->assertRedirect();
    }

    expect(ProduccionReal::query()->count())->toBe(2);

    $this->get("/produccion/{$ciclo->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->where('comparacion.estimada_base', 36000)
            ->where('comparacion.real_base', 15000)
            ->where('comparacion.diferencia', -21000)
            ->where('comparacion.porcentaje', -58.33)
            ->where('comparacion.comparable', true)
            ->has('reales', 2));
});

test('una cosecha se puede corregir y la correccion queda auditada', function (): void {
    $usuario = Datos::usuario();
    $this->actingAs($usuario);

    $ciclo = Datos::ciclo();
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);

    $this->post('/produccion/reales', [
        'ciclo_id' => $ciclo->id,
        'unidad_id' => $kg->id,
        'cantidad' => '100',
        'fecha' => '2026-06-01',
    ])->assertRedirect();

    $real = ProduccionReal::query()->firstOrFail();

    $this->put("/produccion/reales/{$real->id}", [
        'ciclo_id' => $ciclo->id,
        'unidad_id' => $kg->id,
        'cantidad' => '150',
        'fecha' => '2026-06-02',
    ])->assertRedirect();

    expect((float) $real->fresh()->cantidad)->toBe(150.0)
        ->and((float) $real->fresh()->cantidad_base)->toBe(150.0);

    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Actualizó producción real',
        'entidad_id' => $real->id,
    ]);
});

test('las estadisticas agrupan por cultivo sin mezclar tipos de unidad', function (): void {
    $this->actingAs(Datos::usuario());

    $cicloMasa = Datos::ciclo();
    $cicloVolumen = Datos::ciclo();
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);
    $litro = Datos::unidad(['simbolo' => 'L', 'tipo' => 'volumen', 'factor_base' => 1]);

    $this->post('/produccion/estimaciones', [
        'ciclo_id' => $cicloMasa->id, 'unidad_id' => $kg->id,
        'superficie_ha' => '2', 'rendimiento' => '10',
    ])->assertRedirect();

    $this->post('/produccion/reales', [
        'ciclo_id' => $cicloVolumen->id, 'unidad_id' => $litro->id,
        'cantidad' => '50', 'fecha' => '2026-06-01',
    ])->assertRedirect();

    $this->get('/produccion?dimension=cultivo')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('agrotraza/Produccion/Index')
            ->has('estadisticas', 2)
            ->where('estadisticas.0.unidad_base', fn ($valor) => in_array($valor, ['kg', 'L'], true)));

    $this->get('/produccion?dimension=lote')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina->has('estadisticas', 2));
});

test('un propietario consulta produccion pero no puede registrarla ni ver ciclos ajenos', function (): void {
    $propietario = Datos::usuario(User::ROL_PROPIETARIO);
    $this->actingAs($propietario);

    $cicloPropio = Datos::ciclo(Datos::lote(Datos::sector(Datos::predio(['user_id' => $propietario->id]))));
    $cicloAjeno = Datos::ciclo();
    $unidad = Datos::unidad();

    $this->get('/produccion')->assertOk();
    $this->get("/produccion/{$cicloPropio->id}")->assertOk();
    $this->get("/produccion/{$cicloAjeno->id}")->assertForbidden();
    $this->get('/produccion/estimaciones/create')->assertForbidden();
    $this->get('/produccion/reales/create')->assertForbidden();

    $this->post('/produccion/estimaciones', [
        'ciclo_id' => $cicloPropio->id, 'unidad_id' => $unidad->id,
        'superficie_ha' => '1', 'rendimiento' => '1',
    ])->assertForbidden();

    $this->post('/produccion/reales', [
        'ciclo_id' => $cicloPropio->id, 'unidad_id' => $unidad->id,
        'cantidad' => '1', 'fecha' => '2026-06-01',
    ])->assertForbidden();
});

test('el servicio rechaza ciclos no visibles y unidades inactivas', function (): void {
    $servicio = app(ProduccionService::class);
    $propietario = Datos::usuario(User::ROL_PROPIETARIO);
    $otroPropietario = Datos::usuario(User::ROL_PROPIETARIO);
    $this->actingAs($propietario);

    $cicloAjeno = Datos::ciclo(Datos::lote(Datos::sector(Datos::predio([
        'user_id' => $otroPropietario->id,
        'propietario' => $otroPropietario->name,
    ]))));
    $cicloPropio = Datos::ciclo(Datos::lote(Datos::sector(Datos::predio([
        'user_id' => $propietario->id,
        'propietario' => $propietario->name,
    ]))));
    $unidad = Datos::unidad(['activo' => false]);
    $unidadActiva = Datos::unidad();

    expect(fn () => $servicio->registrarEstimacion([
        'ciclo_id' => $cicloAjeno->id, 'unidad_id' => $unidadActiva->id,
        'superficie_ha' => '1', 'rendimiento' => '1',
    ]))->toThrow(ValidationException::class);

    expect(fn () => $servicio->registrarEstimacion([
        'ciclo_id' => $cicloPropio->id, 'unidad_id' => $unidad->id,
        'superficie_ha' => '1', 'rendimiento' => '1',
    ]))->toThrow(ValidationException::class);

    expect(EstimacionProduccion::query()->count())->toBe(0);
});

test('el detalle senala cuando estimacion y cosecha usan unidades de tipos distintos', function (): void {
    $this->actingAs(Datos::usuario());

    $ciclo = Datos::ciclo();
    $kg = Datos::unidad(['simbolo' => 'kg', 'factor_base' => 1]);
    $litro = Datos::unidad(['simbolo' => 'L', 'tipo' => 'volumen', 'factor_base' => 1]);

    $this->post('/produccion/estimaciones', [
        'ciclo_id' => $ciclo->id, 'unidad_id' => $kg->id,
        'superficie_ha' => '1', 'rendimiento' => '10',
    ])->assertRedirect();

    $this->post('/produccion/reales', [
        'ciclo_id' => $ciclo->id, 'unidad_id' => $litro->id,
        'cantidad' => '5', 'fecha' => '2026-06-01',
    ])->assertRedirect();

    $this->get("/produccion/{$ciclo->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->where('comparacion.comparable', false)
            ->where('comparacion.diferencia', null));
});

test('una estimacion requiere valores positivos', function (): void {
    $this->actingAs(Datos::usuario());

    $ciclo = Datos::ciclo();
    $unidad = Datos::unidad();

    $this->post('/produccion/estimaciones', [
        'ciclo_id' => $ciclo->id, 'unidad_id' => $unidad->id,
        'superficie_ha' => '0', 'rendimiento' => '0',
    ])->assertSessionHasErrors(['superficie_ha', 'rendimiento']);

    expect(EstimacionProduccion::query()->count())->toBe(0);
    unset($ciclo);
});
