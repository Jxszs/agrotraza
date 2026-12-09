<?php

use App\Models\CicloCultivo;
use App\Models\ReglaPlantacion;
use App\Models\ReglaPlantacionAplicada;
use App\Models\User;
use App\Services\ReglasPlantacionService;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Datos;

/** @return array<string, mixed> */
function datosCicloReglas(int $loteId, int $cultivoId): array
{
    return [
        'cultivo_id' => $cultivoId,
        'lote_id' => $loteId,
        'fecha_inicio' => '2026-03-01',
        'fecha_plantacion' => '2026-03-10',
        'fecha_estimada_cosecha' => '2026-06-15',
        'superficie' => '10.00',
        'estado' => 'planificado',
    ];
}

test('un administrador configura reglas sin valores agronomicos inventados', function (): void {
    $usuario = Datos::usuario(User::ROL_ADMINISTRADOR);
    $this->actingAs($usuario);

    $this->post('/reglas-plantacion', [
        'tipo' => 'superficie_minima',
        'nombre' => 'Superficie mínima interna',
        'descripcion' => 'Umbral definido por la organización.',
        'severidad' => 'error',
        'activo' => true,
    ])->assertSessionHasErrors('parametros.valor');

    $this->post('/reglas-plantacion', [
        'tipo' => 'superficie_minima',
        'nombre' => 'Superficie mínima interna',
        'descripcion' => 'Umbral definido por la organización.',
        'severidad' => 'error',
        'activo' => true,
        'parametros' => ['valor' => '5'],
    ])->assertRedirect('/reglas-plantacion');

    $regla = ReglaPlantacion::query()->where('tipo', 'superficie_minima')->firstOrFail();

    expect($regla->parametros)->toBe(['valor' => '5']);

    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Creó regla de plantación',
        'entidad' => 'ReglaPlantacion',
        'entidad_id' => $regla->id,
    ]);

    $this->get('/reglas-plantacion/create')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('agrotraza/Reglas/Form')
            ->where('regla', null));

    $this->put("/reglas-plantacion/{$regla->id}", [
        'tipo' => 'superficie_minima',
        'nombre' => 'Superficie mínima revisada',
        'severidad' => 'advertencia',
        'activo' => true,
        'parametros' => ['valor' => '6'],
    ])->assertRedirect('/reglas-plantacion');

    expect((float) $regla->fresh()->parametros['valor'])->toBe(6.0)
        ->and($regla->fresh()->severidad)->toBe('advertencia');
});

test('una regla con severidad error bloquea el ciclo con mensaje en el campo correspondiente', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_INGENIERO));

    Datos::reglaPlantacion([
        'tipo' => 'superficie_maxima',
        'nombre' => 'Superficie máxima interna',
        'severidad' => 'error',
        'parametros' => ['valor' => 8],
    ]);

    $lote = Datos::lote();
    $cultivo = Datos::cultivo();

    $this->post('/ciclos', datosCicloReglas($lote->id, $cultivo->id))
        ->assertSessionHasErrors('superficie');

    expect(CicloCultivo::query()->count())->toBe(0)
        ->and(ReglaPlantacionAplicada::query()->count())->toBe(0);

    $this->assertDatabaseHas('auditorias', [
        'accion' => 'Rechazó ciclo por reglas de plantación',
        'entidad' => 'ReglaPlantacion',
    ]);
});

test('una advertencia permite guardar y queda registrada en el historial del ciclo', function (): void {
    $usuario = Datos::usuario(User::ROL_INGENIERO);
    $this->actingAs($usuario);

    Datos::reglaPlantacion([
        'tipo' => 'requiere_responsable',
        'nombre' => 'Responsable asignado',
        'severidad' => 'advertencia',
        'parametros' => null,
    ]);

    $lote = Datos::lote();
    $cultivo = Datos::cultivo();

    $this->post('/ciclos', datosCicloReglas($lote->id, $cultivo->id))
        ->assertRedirect();

    $ciclo = CicloCultivo::query()->firstOrFail();

    expect(ReglaPlantacionAplicada::query()->count())->toBe(1);

    $aplicacion = ReglaPlantacionAplicada::query()->firstOrFail();

    expect($aplicacion->ciclo_id)->toBe($ciclo->id)
        ->and($aplicacion->resultado)->toBe('advertencia')
        ->and($aplicacion->regla_nombre)->toBe('Responsable asignado')
        ->and($aplicacion->user_id)->toBe($usuario->id);

    $this->assertDatabaseHas('auditorias', [
        'accion' => 'Aplicó reglas de plantación',
        'entidad' => 'Ciclo',
        'entidad_id' => $ciclo->id,
    ]);

    $this->get("/ciclos/{$ciclo->id}")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->component('agrotraza/Ciclos/Show')
            ->has('reglas_aplicadas', 1)
            ->where('reglas_aplicadas.0.resultado', 'advertencia'));

    $this->get("/ciclos/{$ciclo->id}/edit")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $pagina) => $pagina
            ->has('reglas', 1)
            ->where('reglas.0.tipo', 'requiere_responsable'));
});

test('cambiar una regla no altera la configuracion registrada en ciclos anteriores', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $regla = Datos::reglaPlantacion([
        'tipo' => 'superficie_minima',
        'severidad' => 'advertencia',
        'parametros' => ['valor' => 2],
    ]);

    $lote = Datos::lote();
    $cultivo = Datos::cultivo();

    $this->post('/ciclos', datosCicloReglas($lote->id, $cultivo->id))->assertRedirect();

    $nombreOriginal = $regla->nombre;

    $regla->update([
        'nombre' => 'Regla modificada',
        'parametros' => ['valor' => 99],
    ]);

    $aplicacion = ReglaPlantacionAplicada::query()->firstOrFail();

    expect($aplicacion->regla_nombre)->toBe($nombreOriginal)
        ->and((float) $aplicacion->parametros['valor'])->toBe(2.0);
});

test('el propietario consulta reglas pero no las administra', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_PROPIETARIO));
    $regla = Datos::reglaPlantacion();

    $this->get('/reglas-plantacion')->assertOk();
    $this->get('/reglas-plantacion/create')->assertForbidden();
    $this->get("/reglas-plantacion/{$regla->id}/edit")->assertForbidden();
    $this->post('/reglas-plantacion', [])->assertForbidden();
});

test('no se elimina una regla ya aplicada ni un ciclo con reglas registradas', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $regla = Datos::reglaPlantacion([
        'tipo' => 'requiere_responsable',
        'severidad' => 'advertencia',
    ]);

    $ciclo = Datos::ciclo(Datos::lote(Datos::sector(Datos::predio())), null, [
        'responsable_id' => null,
    ]);

    app(ReglasPlantacionService::class)->registrar(
        $ciclo,
        [[
            'regla_id' => $regla->id,
            'regla_tipo' => $regla->tipo,
            'regla_nombre' => $regla->nombre,
            'severidad' => $regla->severidad,
            'resultado' => 'advertencia',
            'mensaje' => 'Sin responsable',
            'campo' => 'responsable_id',
            'parametros' => [],
            'valores_evaluados' => [],
        ]],
    );

    $this->delete("/reglas-plantacion/{$regla->id}")->assertRedirect();
    $this->delete("/ciclos/{$ciclo->id}")->assertRedirect();

    expect(ReglaPlantacion::query()->whereKey($regla->id)->exists())->toBeTrue()
        ->and(CicloCultivo::query()->whereKey($ciclo->id)->exists())->toBeTrue();
});
