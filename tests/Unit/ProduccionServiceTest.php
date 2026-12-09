<?php

use App\Services\ProduccionService;

test('la produccion estimada es superficie por rendimiento', function (): void {
    $servicio = new ProduccionService;

    expect($servicio->calcularEstimada(3, 12))->toBe(36.0)
        ->and($servicio->calcularEstimada(2.5, 4.2))->toBe(10.5)
        ->and($servicio->calcularEstimada(0, 10))->toBe(0.0);
});

test('la etiqueta de la unidad base depende del tipo', function (): void {
    $servicio = new ProduccionService;

    expect($servicio->etiquetaBase('masa'))->toBe('kg')
        ->and($servicio->etiquetaBase('volumen'))->toBe('L')
        ->and($servicio->etiquetaBase('unidad'))->toBe('und');
});
