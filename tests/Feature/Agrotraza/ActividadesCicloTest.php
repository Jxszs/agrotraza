<?php

use App\Models\Actividad;
use App\Models\CicloCultivo;
use App\Models\Cultivo;
use App\Models\Lote;
use App\Models\Predio;
use App\Models\Sector;
use App\Models\User;

function crearActividadCicloEscenario(): array
{
    $usuario = User::factory()->create(['role' => User::ROL_ADMINISTRADOR]);
    $predio = Predio::query()->create([
        'nombre' => 'Predio actividades ciclo '.fake()->unique()->numberBetween(1, 99999),
        'propietario' => 'Pruebas',
        'ubicacion' => null,
        'superficie' => 50,
        'user_id' => null,
        'activo' => true,
    ]);
    $sector = Sector::query()->create(['predio_id' => $predio->id, 'nombre' => 'Sector A']);
    $lote = Lote::query()->create([
        'sector_id' => $sector->id,
        'nombre' => 'Lote A',
        'superficie' => 10,
        'estado' => 'disponible',
    ]);
    $otroLote = Lote::query()->create([
        'sector_id' => $sector->id,
        'nombre' => 'Lote B',
        'superficie' => 10,
        'estado' => 'disponible',
    ]);
    $cultivo = Cultivo::query()->create(['nombre' => 'Café '.fake()->unique()->numberBetween(1, 99999), 'estado' => 'activo']);
    $ciclo = CicloCultivo::query()->create([
        'cultivo_id' => $cultivo->id,
        'lote_id' => $lote->id,
        'fecha_inicio' => '2026-01-01',
        'superficie' => 5,
        'estado' => 'en_curso',
    ]);

    return [$usuario, $lote, $otroLote, $ciclo];
}

/** @return array<string, mixed> */
function datosActividadCiclo(Lote $lote, int|string $cicloId): array
{
    return [
        'lote_id' => $lote->id,
        'ciclo_id' => $cicloId,
        'responsable_id' => '',
        'tipo' => 'cosecha',
        'fecha' => '2026-03-01',
        'operario' => 'Ana López',
        'estado' => 'finalizada',
        'observaciones' => 'Cosecha parcial',
    ];
}

test('una actividad puede vincularse al ciclo correspondiente del lote', function () {
    [$usuario, $lote, , $ciclo] = crearActividadCicloEscenario();
    $this->actingAs($usuario);

    $this->post(route('actividades.store'), datosActividadCiclo($lote, $ciclo->id))->assertRedirect(route('actividades.index'));

    $actividad = Actividad::query()->firstOrFail();

    expect($actividad->ciclo_id)->toBe($ciclo->id);

    $this->get(route('actividades.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('actividades.data.0.ciclo_id', $ciclo->id)
            ->where('actividades.data.0.ciclo_nombre', fn ($valor) => is_string($valor) && str_contains($valor, $ciclo->cultivo->nombre)));
});

test('no se puede asociar una actividad a un ciclo de otro lote', function () {
    [$usuario, , $otroLote, $ciclo] = crearActividadCicloEscenario();
    $this->actingAs($usuario);

    $this->post(route('actividades.store'), datosActividadCiclo($otroLote, $ciclo->id))
        ->assertSessionHasErrors('ciclo_id');

    expect(Actividad::query()->count())->toBe(0);
});

test('el detalle del ciclo muestra las actividades vinculadas', function () {
    [$usuario, $lote, , $ciclo] = crearActividadCicloEscenario();
    $this->actingAs($usuario);

    Actividad::query()->create([
        'lote_id' => $lote->id,
        'ciclo_id' => $ciclo->id,
        'tipo' => 'labor',
        'fecha' => '2026-02-01',
        'operario' => 'Pedro Sánchez',
        'estado' => 'finalizada',
    ]);

    $this->get(route('ciclos.show', $ciclo))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('actividades', 1));
});
