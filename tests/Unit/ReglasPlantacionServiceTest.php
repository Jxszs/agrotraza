<?php

use App\Services\ReglasPlantacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\Datos;
use Tests\TestCase;

uses(TestCase::class)->use(RefreshDatabase::class);

test('una regla de superficie minima bloquea valores inferiores al umbral configurado', function (): void {
    Datos::reglaPlantacion([
        'tipo' => 'superficie_minima',
        'severidad' => 'error',
        'parametros' => ['valor' => 2],
    ]);

    $servicio = app(ReglasPlantacionService::class);

    expect(fn () => $servicio->validar([
        'cultivo_id' => 1,
        'lote_id' => 1,
        'superficie' => '1.5',
        'fecha_inicio' => '2026-03-01',
    ]))->toThrow(ValidationException::class);

    $resultado = $servicio->validar([
        'cultivo_id' => 1,
        'lote_id' => 1,
        'superficie' => '3',
        'fecha_inicio' => '2026-03-01',
    ]);

    expect($resultado['advertencias'])->toBe([])
        ->and($resultado['resultados'][0]['resultado'])->toBe('cumplida');
});

test('una advertencia no bloquea y se devuelve al llamador', function (): void {
    Datos::reglaPlantacion([
        'tipo' => 'requiere_responsable',
        'severidad' => 'advertencia',
        'parametros' => null,
    ]);

    $resultado = app(ReglasPlantacionService::class)->validar([
        'superficie' => '1',
        'fecha_inicio' => '2026-03-01',
        'responsable_id' => '',
    ]);

    expect($resultado['advertencias'])->toHaveCount(1)
        ->and($resultado['resultados'][0]['resultado'])->toBe('advertencia')
        ->and($resultado['resultados'][0]['campo'])->toBe('responsable_id');
});

test('una regla de duracion sin fechas se marca como no evaluada', function (): void {
    Datos::reglaPlantacion([
        'tipo' => 'duracion_maxima',
        'severidad' => 'error',
        'parametros' => ['dias' => 90],
    ]);

    $resultado = app(ReglasPlantacionService::class)->validar([
        'superficie' => '1',
        'fecha_inicio' => '2026-03-01',
    ]);

    expect($resultado['resultados'][0]['resultado'])->toBe('omitida')
        ->and($resultado['resultados'][0]['valores_evaluados']['limite_dias'])->toBe(90.0);
});
