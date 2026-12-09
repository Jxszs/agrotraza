<?php

use App\Models\Actividad;
use App\Models\Auditoria;
use App\Models\Lote;
use App\Models\Operario;
use App\Models\Sector;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\Datos;

/**
 * Prueba integral del MVP: dos predios con dueños distintos, riego registrado
 * por el agrónomo, consulta/exportación aislada por dueño y corrección
 * administrativa conservada en el historial y en la auditoría.
 */
function escenarioDosPredios(): array
{
    $ingeniero = Datos::usuario(User::ROL_INGENIERO, ['name' => 'Ingeniera Riego']);
    $administrador = Datos::usuario(User::ROL_ADMINISTRADOR, ['name' => 'Admin Correcciones']);
    $duenoUno = Datos::usuario(User::ROL_PROPIETARIO, ['name' => 'Dueño Uno']);
    $duenoDos = Datos::usuario(User::ROL_PROPIETARIO, ['name' => 'Dueño Dos']);

    $predioUno = Datos::predio([
        'nombre' => 'Finca Uno',
        'propietario' => 'Dueño Uno',
        'user_id' => $duenoUno->id,
        'superficie' => 100,
    ]);
    $predioDos = Datos::predio([
        'nombre' => 'Finca Dos',
        'propietario' => 'Dueño Dos',
        'user_id' => $duenoDos->id,
        'superficie' => 100,
    ]);

    $sectorUno = Datos::sector($predioUno, ['nombre' => 'Sector Uno']);
    $sectorDos = Datos::sector($predioDos, ['nombre' => 'Sector Dos']);
    $loteUno = Datos::lote($sectorUno, ['nombre' => 'Lote Uno', 'superficie' => 20]);
    $loteDos = Datos::lote($sectorDos, ['nombre' => 'Lote Dos', 'superficie' => 20]);

    $ejecutorOriginal = Operario::query()->create(['nombre' => 'Juan Ejecutor', 'documento' => 'CC-1', 'activo' => true]);
    $ejecutorOriginal->asignaciones()->create([
        'predio_id' => $predioUno->id,
        'fecha_inicio' => '2026-01-01',
        'fecha_fin' => '2026-06-30',
    ]);
    $ejecutorCorrecto = Operario::query()->create(['nombre' => 'Ana Correctora', 'documento' => 'CC-2', 'activo' => true]);
    $ejecutorCorrecto->asignaciones()->create([
        'predio_id' => $predioUno->id,
        'fecha_inicio' => '2026-01-01',
    ]);

    $unidad = Datos::unidad(['nombre' => 'Litro', 'simbolo' => 'L', 'tipo' => 'volumen', 'factor_base' => 1]);

    return [
        $ingeniero, $administrador, $duenoUno, $duenoDos,
        $predioUno, $predioDos, $loteUno, $loteDos,
        $ejecutorOriginal, $ejecutorCorrecto, $unidad,
    ];
}

/** @return array<string, mixed> */
function datosRiego(Lote $lote, Operario $operario, $unidad, string $fecha = '2026-03-15'): array
{
    return [
        'lote_id' => $lote->id,
        'ciclo_id' => '',
        'responsable_id' => '',
        'tipo' => 'riego',
        'fecha' => $fecha,
        'hora' => '08:30',
        'operario' => $operario->etiqueta(),
        'operario_id' => $operario->id,
        'cantidad' => '1200',
        'unidad_id' => $unidad->id,
        'estado' => 'finalizada',
        'observaciones' => 'Riego por goteo',
    ];
}

test('el agrónomo registra el riego y el dueño del predio ve y exporta solo sus datos', function () {
    [
        $ingeniero, , $duenoUno, $duenoDos, , , $loteUno, $loteDos, $ejecutorOriginal, , $unidad,
    ] = escenarioDosPredios();

    $otraActividad = Datos::actividad($loteDos, [
        'tipo' => 'labor',
        'operario' => 'Operario ajeno',
        'observaciones' => 'Secreto del otro predio',
    ]);

    $this->actingAs($ingeniero)
        ->post(route('actividades.store'), datosRiego($loteUno, $ejecutorOriginal, $unidad))
        ->assertRedirect(route('actividades.index'));

    $actividad = Actividad::query()->where('tipo', 'riego')->firstOrFail();

    expect((int) $actividad->user_id)->toBe($ingeniero->id)
        ->and($actividad->operario)->toBe('Juan Ejecutor (CC-1)')
        ->and((int) $actividad->operario_id)->toBe($ejecutorOriginal->id)
        ->and($actividad->hora)->toBe('08:30');

    $this->actingAs($duenoUno)
        ->get(route('historial.index', ['lote_id' => $loteUno->id]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('actividades.meta.total', 1)
            ->where('actividades.data.0.registrado_por', 'Ingeniera Riego')
            ->where('actividades.data.0.operario', 'Juan Ejecutor (CC-1)')
            ->where('actividades.data.0.cantidad', 1200)
            ->where('actividades.data.0.unidad_simbolo', 'L'));

    $csv = $this->actingAs($duenoUno)
        ->get(route('reportes.csv', ['lote_id' => $loteUno->id]))
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain('Ingeniera Riego')
        ->toContain('Juan Ejecutor (CC-1)')
        ->toContain('1200')
        ->toContain('Riego')
        ->not->toContain('Operario ajeno');

    $this->actingAs($duenoUno)
        ->get(route('reportes.imprimir', ['lote_id' => $loteUno->id]))
        ->assertOk()
        ->assertSee('Registrado por')
        ->assertSee('Juan Ejecutor (CC-1)')
        ->assertDontSee('Secreto del otro predio');

    $this->actingAs($duenoDos)
        ->get(route('historial.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('actividades.meta.total', 1)
            ->where('actividades.data.0.id', $otraActividad->id));

    $csvDos = $this->actingAs($duenoDos)
        ->get(route('reportes.csv'))
        ->assertOk()
        ->streamedContent();

    expect($csvDos)->toContain('Operario ajeno')
        ->not->toContain('Juan Ejecutor (CC-1)')
        ->not->toContain('Riego');

    $this->actingAs($duenoDos)
        ->get(route('reportes.imprimir'))
        ->assertOk()
        ->assertDontSee('Juan Ejecutor (CC-1)');
});

test('un administrador corrige el ejecutor con motivo y la auditoria conserva el valor anterior', function () {
    [
        $ingeniero, $administrador, , , , , $loteUno, , $ejecutorOriginal, $ejecutorCorrecto, $unidad,
    ] = escenarioDosPredios();

    $this->actingAs($ingeniero)
        ->post(route('actividades.store'), datosRiego($loteUno, $ejecutorOriginal, $unidad))
        ->assertRedirect();

    $actividad = Actividad::query()->where('tipo', 'riego')->firstOrFail();
    $registradorOriginal = $actividad->user_id;

    $this->actingAs($administrador)
        ->patch(route('actividades.corregir', $actividad), [
            'operario' => $ejecutorCorrecto->etiqueta(),
            'operario_id' => $ejecutorCorrecto->id,
            'observaciones' => 'Ejecutor corregido según planilla de riego.',
            'motivo' => 'La planilla identificó a Ana, no a Juan.',
        ])
        ->assertRedirect(route('historial.index', ['lote_id' => $loteUno->id]));

    $actividad->refresh();

    expect($actividad->operario)->toBe('Ana Correctora (CC-2)')
        ->and((int) $actividad->operario_id)->toBe($ejecutorCorrecto->id)
        ->and((int) $actividad->user_id)->toBe($registradorOriginal)
        ->and((int) $actividad->evaluado_por_id)->toBe($administrador->id);

    $auditoria = Auditoria::query()
        ->where('accion', 'Corrigió actividad')
        ->where('actividad_id', $actividad->id)
        ->firstOrFail();

    expect($auditoria->motivo)->toBe('La planilla identificó a Ana, no a Juan.')
        ->and((int) $auditoria->user_id)->toBe($administrador->id)
        ->and($auditoria->valores_anteriores['operario'])->toBe('Juan Ejecutor (CC-1)')
        ->and($auditoria->valores_nuevos['operario'])->toBe('Ana Correctora (CC-2)')
        ->and((int) $auditoria->lote_id)->toBe($loteUno->id);

    $this->actingAs($ingeniero)
        ->get(route('historial.index', ['lote_id' => $loteUno->id]))
        ->assertInertia(fn ($page) => $page
            ->where('actividades.data.0.operario', 'Ana Correctora (CC-2)'));
});

test('la corrección sin motivo es rechazada y no modifica la actividad', function () {
    [
        $ingeniero, $administrador, , , , , $loteUno, , $ejecutorOriginal, $ejecutorCorrecto, $unidad,
    ] = escenarioDosPredios();

    $this->actingAs($ingeniero)
        ->post(route('actividades.store'), datosRiego($loteUno, $ejecutorOriginal, $unidad));

    $actividad = Actividad::query()->firstOrFail();

    $this->actingAs($administrador)
        ->patch(route('actividades.corregir', $actividad), [
            'operario' => $ejecutorCorrecto->etiqueta(),
            'operario_id' => $ejecutorCorrecto->id,
        ])
        ->assertSessionHasErrors('motivo');

    expect($actividad->fresh()->operario)->toBe('Juan Ejecutor (CC-1)')
        ->and(Auditoria::query()->where('accion', 'Corrigió actividad')->count())->toBe(0);
});

test('el ejecutor debe estar vigente en el predio y en la fecha del riego', function () {
    [
        $ingeniero, , , , , , $loteUno, , $ejecutorOriginal, , $unidad,
    ] = escenarioDosPredios();

    $this->actingAs($ingeniero)
        ->post(route('actividades.store'), datosRiego($loteUno, $ejecutorOriginal, $unidad, '2026-08-15'))
        ->assertSessionHasErrors('operario_id');

    expect(Actividad::query()->count())->toBe(0);

    $this->actingAs($ingeniero)
        ->post(route('actividades.store'), datosRiego($loteUno, $ejecutorOriginal, $unidad, '2026-03-15'))
        ->assertRedirect();

    expect(Actividad::query()->count())->toBe(1);
});

test('el riego requiere cantidad y unidad', function () {
    [$ingeniero, , , , , , $loteUno, , $ejecutorOriginal, , $unidad] = escenarioDosPredios();
    $datos = datosRiego($loteUno, $ejecutorOriginal, $unidad);
    unset($datos['cantidad'], $datos['unidad_id']);

    $this->actingAs($ingeniero)
        ->post(route('actividades.store'), $datos)
        ->assertSessionHasErrors(['cantidad', 'unidad_id']);
});

test('la suma de superficies no puede superar la del predio ni la del sector', function () {
    $gestor = Datos::usuario(User::ROL_ADMINISTRADOR);
    $predio = Datos::predio(['superficie' => 100]);

    $this->actingAs($gestor)
        ->post(route('sectores.store'), [
            'predio_id' => $predio->id,
            'nombre' => 'Sector A',
            'descripcion' => '',
            'superficie' => '60.00',
        ])
        ->assertRedirect(route('sectores.index'));

    $this->actingAs($gestor)
        ->post(route('sectores.store'), [
            'predio_id' => $predio->id,
            'nombre' => 'Sector B',
            'descripcion' => '',
            'superficie' => '60.00',
        ])
        ->assertSessionHasErrors('superficie');

    $sector = Sector::query()->where('predio_id', $predio->id)->firstOrFail();
    $sector->update(['superficie' => 10]);

    $this->actingAs($gestor)
        ->post(route('lotes.store'), [
            'sector_id' => $sector->id,
            'nombre' => 'Lote A',
            'superficie' => '6.00',
            'estado' => 'disponible',
        ])
        ->assertRedirect(route('lotes.index'));

    $this->actingAs($gestor)
        ->post(route('lotes.store'), [
            'sector_id' => $sector->id,
            'nombre' => 'Lote B',
            'superficie' => '6.00',
            'estado' => 'disponible',
        ])
        ->assertSessionHasErrors('superficie');
});

test('un inició de sesión exitoso limpia el contador compartido de intentos fallidos', function () {
    $usuario = Datos::usuario(User::ROL_INGENIERO, ['email' => 'login-mvp@agrotraza.test']);
    $clave = md5('login'.$usuario->email.'|127.0.0.1');

    foreach ([1, 2] as $intento) {
        $this->post(route('login.store'), [
            'email' => $usuario->email,
            'password' => 'incorrecta',
        ])->assertRedirect()->assertSessionHasErrors('email');
    }

    expect(RateLimiter::attempts($clave))->toBe(2);

    $this->post(route('login.store'), [
        'email' => $usuario->email,
        'password' => 'password',
    ])->assertRedirect();

    expect(RateLimiter::attempts($clave))->toBe(0);

    $this->post(route('logout'));

    foreach ([1, 2, 3, 4, 5] as $intento) {
        $this->post(route('login.store'), [
            'email' => $usuario->email,
            'password' => 'incorrecta',
        ])->assertRedirect()->assertSessionHasErrors('email');
    }

    $this->post(route('login.store'), [
        'email' => $usuario->email,
        'password' => 'incorrecta',
    ])->assertTooManyRequests();
});

test('el mismo cultivo puede repetirse en otra temporada sin borrar el ciclo anterior', function () {
    [$ingeniero, , , , , , $loteUno] = escenarioDosPredios();
    $cultivo = Datos::cultivo(['nombre' => 'Café MVP']);

    $primero = Datos::ciclo($loteUno, $cultivo, [
        'temporada' => '2025/2026',
        'fecha_inicio' => '2025-01-01',
        'fecha_finalizacion' => '2025-12-31',
        'estado' => 'finalizado',
        'superficie' => 10,
    ]);
    $segundo = Datos::ciclo($loteUno, $cultivo, [
        'temporada' => '2026/2027',
        'fecha_inicio' => '2026-01-01',
        'estado' => 'planificado',
        'superficie' => 10,
    ]);

    expect($segundo->id)->not->toBe($primero->id)
        ->and($primero->fresh()->estado)->toBe('finalizado');
});

test('dos propietarios homonimos no comparten acceso por el nombre', function () {
    $nombre = 'Juan Pérez Homónimo';
    $primero = Datos::usuario(User::ROL_PROPIETARIO, ['name' => $nombre]);
    $segundo = Datos::usuario(User::ROL_PROPIETARIO, ['name' => $nombre]);

    $predioPorId = Datos::predio([
        'nombre' => 'Predio del primero',
        'propietario' => $nombre,
        'user_id' => $primero->id,
    ]);
    $predioAsignado = Datos::predio([
        'nombre' => 'Predio del segundo',
        'propietario' => $nombre,
        'user_id' => null,
    ]);
    $predioAsignado->usuariosAsignados()->attach($segundo);

    $actividadUno = Datos::actividad(Datos::lote(Datos::sector($predioPorId)), [
        'operario' => 'Ejecutor primero',
        'observaciones' => 'Registro privado del primero',
    ]);
    $actividadDos = Datos::actividad(Datos::lote(Datos::sector($predioAsignado)), [
        'operario' => 'Ejecutor segundo',
        'observaciones' => 'Registro privado del segundo',
    ]);

    $this->actingAs($primero)->get(route('predios.show', $predioPorId))->assertOk();
    $this->actingAs($primero)->get(route('predios.show', $predioAsignado))->assertForbidden();
    $this->actingAs($segundo)->get(route('predios.show', $predioAsignado))->assertOk();
    $this->actingAs($segundo)->get(route('predios.show', $predioPorId))->assertForbidden();

    $this->actingAs($primero)
        ->get(route('historial.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('actividades.meta.total', 1)
            ->where('actividades.data.0.id', $actividadUno->id));

    $this->actingAs($segundo)
        ->get(route('historial.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('actividades.meta.total', 1)
            ->where('actividades.data.0.id', $actividadDos->id));

    $csvPrimero = $this->actingAs($primero)
        ->get(route('reportes.csv'))
        ->assertOk()
        ->streamedContent();
    $csvSegundo = $this->actingAs($segundo)
        ->get(route('reportes.csv'))
        ->assertOk()
        ->streamedContent();

    expect($csvPrimero)
        ->toContain('Registro privado del primero')
        ->not->toContain('Registro privado del segundo')
        ->and($csvSegundo)
        ->toContain('Registro privado del segundo')
        ->not->toContain('Registro privado del primero');
});
