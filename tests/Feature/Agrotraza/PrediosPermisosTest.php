<?php

use App\Models\Predio;
use App\Models\User;
use Tests\Support\Datos;

test('solo el administrador crea predios', function (): void {
    $ingeniero = Datos::usuario(User::ROL_INGENIERO);

    $this->actingAs($ingeniero)->get(route('predios.create'))->assertForbidden();
    $this->actingAs($ingeniero)->post(route('predios.store'), [
        'nombre' => 'Predio del ingeniero',
        'propietario' => 'Propietario',
    ])->assertForbidden();

    $administrador = Datos::usuario(User::ROL_ADMINISTRADOR);

    $this->actingAs($administrador)->get(route('predios.create'))->assertOk();
    $this->actingAs($administrador)->post(route('predios.store'), [
        'nombre' => 'Predio permitido',
        'propietario' => 'Propietario',
    ])->assertRedirect(route('predios.index'));

    expect(Predio::query()->where('nombre', 'Predio permitido')->exists())->toBeTrue()
        ->and(Predio::query()->where('nombre', 'Predio del ingeniero')->exists())->toBeFalse();
});

test('el ingeniero gestiona predios existentes pero no los crea', function (): void {
    $ingeniero = Datos::usuario(User::ROL_INGENIERO);
    $predio = Datos::predio();

    $this->actingAs($ingeniero)->get(route('predios.edit', $predio))->assertOk();
    $this->actingAs($ingeniero)->patch(route('predios.update', $predio), [
        'nombre' => 'Predio actualizado por ingeniero',
        'propietario' => 'Propietario',
        'activo' => 1,
    ])->assertRedirect(route('predios.index'));
    $this->actingAs($ingeniero)->patch(route('predios.estado', $predio), ['activo' => 0])->assertRedirect();
    $this->actingAs($ingeniero)->delete(route('predios.destroy', $predio))->assertRedirect(route('predios.index'));
    $this->actingAs($ingeniero)->get(route('predios.create'))->assertForbidden();

    expect($predio->fresh()->nombre)->toBe('Predio actualizado por ingeniero')
        ->and($predio->fresh()->activo)->toBeFalse();
});

test('el ingeniero solo gestiona los predios que tiene asignados', function (): void {
    $ingeniero = Datos::usuario(User::ROL_INGENIERO);
    $propio = Datos::predio();
    $ajeno = Datos::predio();
    $propio->usuariosAsignados()->attach($ingeniero);

    $this->actingAs($ingeniero)->get(route('predios.edit', $propio))->assertOk();
    $this->actingAs($ingeniero)->get(route('predios.edit', $ajeno))->assertForbidden();
    $this->actingAs($ingeniero)->patch(route('predios.estado', $ajeno), ['activo' => 0])->assertForbidden();
    $this->actingAs($ingeniero)->delete(route('predios.destroy', $ajeno))->assertForbidden();
});

test('el propietario solo ve y descarga la informacion de sus predios', function (): void {
    $propietario = Datos::usuario(User::ROL_PROPIETARIO, ['name' => 'Dueño permitido']);
    $otro = Datos::usuario(User::ROL_PROPIETARIO, ['name' => 'Dueño ajeno']);
    $predio = Datos::predio([
        'user_id' => $propietario->id,
        'propietario' => $propietario->name,
    ]);
    $ajeno = Datos::predio([
        'user_id' => $otro->id,
        'propietario' => $otro->name,
    ]);
    $lote = Datos::lote(Datos::sector($predio));
    Datos::actividad($lote, ['observaciones' => 'Información privada del dueño']);

    $this->actingAs($propietario)
        ->get(route('predios.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('predios.meta.total', 1));
    $this->actingAs($propietario)->get(route('predios.show', $predio))->assertOk();
    $this->actingAs($propietario)->get(route('predios.show', $ajeno))->assertForbidden();

    $this->actingAs($propietario)->get(route('predios.create'))->assertForbidden();
    $this->actingAs($propietario)->get(route('predios.edit', $predio))->assertForbidden();
    $this->actingAs($propietario)->patch(route('predios.update', $predio), [
        'nombre' => 'Cambio prohibido',
        'propietario' => $propietario->name,
    ])->assertForbidden();
    $this->actingAs($propietario)->patch(route('predios.estado', $predio), ['activo' => 0])->assertForbidden();
    $this->actingAs($propietario)->delete(route('predios.destroy', $predio))->assertForbidden();

    $csv = $this->actingAs($propietario)
        ->get(route('reportes.csv', ['predio_id' => $predio->id]))
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain('Información privada del dueño');

    $this->actingAs($propietario)
        ->get(route('reportes.imprimir', ['predio_id' => $predio->id]))
        ->assertOk()
        ->assertSee('Información privada del dueño');
});
