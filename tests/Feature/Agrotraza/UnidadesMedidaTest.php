<?php

use App\Models\UnidadMedida;
use App\Models\User;
use App\Services\ProduccionService;
use Tests\Support\Datos;

test('un administrador registra edita y desactiva unidades con auditoria', function (): void {
    $usuario = Datos::usuario(User::ROL_ADMINISTRADOR);
    $this->actingAs($usuario);

    $this->post('/unidades-medida', [
        'nombre' => 'Quintal',
        'simbolo' => 'qq',
        'tipo' => 'masa',
        'factor_base' => '100',
        'activo' => true,
    ])->assertRedirect('/unidades-medida');

    $unidad = UnidadMedida::query()->where('simbolo', 'qq')->firstOrFail();

    $this->assertDatabaseHas('unidades_medida', [
        'id' => $unidad->id,
        'factor_base' => 100,
        'activo' => true,
    ]);
    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Creó unidad de medida',
        'entidad_id' => $unidad->id,
    ]);

    $this->put("/unidades-medida/{$unidad->id}", [
        'nombre' => 'Quintal métrico',
        'simbolo' => 'qq',
        'tipo' => 'masa',
        'factor_base' => '100',
    ])->assertRedirect('/unidades-medida');

    $this->assertDatabaseHas('unidades_medida', ['id' => $unidad->id, 'nombre' => 'Quintal métrico']);

    $this->patch("/unidades-medida/{$unidad->id}/estado", ['activo' => false])->assertRedirect();

    expect((bool) $unidad->fresh()->activo)->toBeFalse();
    $this->assertDatabaseHas('auditorias', [
        'accion' => 'Cambió estado de unidad de medida',
        'entidad_id' => $unidad->id,
    ]);
});

test('el simbolo es unico y el factor debe ser mayor que cero', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $existente = Datos::unidad(['simbolo' => 'kg']);

    $this->post('/unidades-medida', [
        'nombre' => 'Otra', 'simbolo' => 'kg', 'tipo' => 'masa', 'factor_base' => 1,
    ])->assertSessionHasErrors('simbolo');

    $this->post('/unidades-medida', [
        'nombre' => 'Invalida', 'simbolo' => 'inv', 'tipo' => 'masa', 'factor_base' => 0,
    ])->assertSessionHasErrors('factor_base');

    expect(UnidadMedida::query()->count())->toBe(1);
    unset($existente);
});

test('ingenieros y propietarios no administran unidades pero pueden consultarlas', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_INGENIERO));
    $this->get('/unidades-medida')->assertOk();
    $this->get('/unidades-medida/create')->assertForbidden();
    $this->post('/unidades-medida', [
        'nombre' => 'No permitido', 'simbolo' => 'np', 'tipo' => 'masa', 'factor_base' => 1,
    ])->assertForbidden();

    $this->actingAs(Datos::usuario(User::ROL_PROPIETARIO));
    $this->get('/unidades-medida')->assertOk();
    $this->get('/unidades-medida/create')->assertForbidden();
});

test('una unidad usada por estimaciones o cosechas no se elimina', function (): void {
    $this->actingAs(Datos::usuario(User::ROL_ADMINISTRADOR));

    $unidad = Datos::unidad();
    $ciclo = Datos::ciclo();

    app(ProduccionService::class)->registrarEstimacion([
        'ciclo_id' => $ciclo->id,
        'unidad_id' => $unidad->id,
        'superficie_ha' => 1,
        'rendimiento' => 1,
    ]);

    $this->delete("/unidades-medida/{$unidad->id}")->assertRedirect();

    expect(UnidadMedida::query()->whereKey($unidad->id)->exists())->toBeTrue();
});
