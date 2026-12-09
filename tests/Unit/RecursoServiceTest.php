<?php

use App\Services\ProduccionService;
use App\Services\RecursoService;

test('la cantidad estimada de recurso es superficie por dosis', function (): void {
    $servicio = new RecursoService(new ProduccionService);

    expect($servicio->calcularEstimada(3, 2.5))->toBe(7.5)
        ->and($servicio->calcularEstimada(2, 0.5))->toBe(1.0);
});
