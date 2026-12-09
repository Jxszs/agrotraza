<?php

use App\Models\Cultivo;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Datos;

test('la etapa uno crea las tablas de cultivos areas y ciclos sin alterar las existentes', function (): void {
    expect(Schema::hasTable('cultivos'))->toBeTrue()
        ->and(Schema::hasTable('areas_cultivo'))->toBeTrue()
        ->and(Schema::hasTable('ciclos_cultivo'))->toBeTrue()
        ->and(Schema::hasColumn('actividades', 'ciclo_id'))->toBeTrue();

    $columna = DB::selectOne(
        "SELECT `notnull`, `dflt_value` FROM pragma_table_info('actividades') WHERE name = 'ciclo_id'",
    );

    expect($columna->notnull)->toBe(0)
        ->and($columna->dflt_value)->toBeNull();
});

test('un gestor puede crear editar y cambiar el estado de un cultivo con auditoria', function (): void {
    $usuario = Datos::usuario(User::ROL_ADMINISTRADOR);
    $this->actingAs($usuario);

    $respuesta = $this->post('/cultivos', [
        'nombre' => 'Tomate',
        'nombre_cientifico' => 'Solanum lycopersicum',
        'variedad' => 'Cherry',
        'descripcion' => 'Cultivo de prueba',
        'estado' => 'activo',
        'informacion_adicional' => '{"origen": "interno"}',
    ]);

    $respuesta->assertRedirect('/cultivos');
    $this->assertDatabaseHas('cultivos', ['nombre' => 'Tomate', 'variedad' => 'Cherry']);
    $this->assertDatabaseHas('auditorias', [
        'user_id' => $usuario->id,
        'accion' => 'Creó cultivo',
        'entidad' => 'Cultivo',
    ]);

    $cultivo = Cultivo::query()->where('nombre', 'Tomate')->firstOrFail();

    expect($cultivo->informacion_adicional)->toBe(['origen' => 'interno']);

    $this->patch("/cultivos/{$cultivo->id}/estado", ['estado' => 'inactivo'])
        ->assertRedirect();

    $this->assertDatabaseHas('cultivos', ['id' => $cultivo->id, 'estado' => 'inactivo']);
    $this->assertDatabaseHas('auditorias', ['accion' => 'Cambió estado de cultivo', 'entidad_id' => $cultivo->id]);

    $this->put("/cultivos/{$cultivo->id}", [
        'nombre' => 'Tomate actualizado',
        'estado' => 'activo',
    ])->assertRedirect('/cultivos');

    $this->assertDatabaseHas('cultivos', ['id' => $cultivo->id, 'nombre' => 'Tomate actualizado']);
});

test('la informacion adicional del cultivo debe ser json valido', function (): void {
    $this->actingAs(Datos::usuario());

    $this->post('/cultivos', [
        'nombre' => 'Cultivo inválido',
        'estado' => 'activo',
        'informacion_adicional' => '{no es json',
    ])->assertSessionHasErrors('informacion_adicional');

    $this->assertDatabaseMissing('cultivos', ['nombre' => 'Cultivo inválido']);
});

test('un propietario puede consultar cultivos pero no modificarlos', function (): void {
    $propietario = Datos::usuario(User::ROL_PROPIETARIO);
    $this->actingAs($propietario);

    $this->get('/cultivos')->assertOk();
    $this->get('/cultivos/create')->assertForbidden();
    $this->post('/cultivos', ['nombre' => 'No permitido', 'estado' => 'activo'])->assertForbidden();
});

test('no se puede eliminar un cultivo que tiene ciclos registrados', function (): void {
    $this->actingAs(Datos::usuario());

    $cultivo = Datos::cultivo();
    Datos::ciclo(null, $cultivo);

    $this->delete("/cultivos/{$cultivo->id}")->assertRedirect();

    $this->assertDatabaseHas('cultivos', ['id' => $cultivo->id]);
});
