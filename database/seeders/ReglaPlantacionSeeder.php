<?php

namespace Database\Seeders;

use App\Models\ReglaPlantacion;
use Illuminate\Database\Seeder;

/**
 * Sólo reglas estructurales: no se siembra ningún umbral numérico porque no
 * se deben inventar valores agronómicos. Los administradores configuran los
 * parámetros que consideren oportunos desde la interfaz.
 */
class ReglaPlantacionSeeder extends Seeder
{
    public function run(): void
    {
        $reglas = [
            [
                'tipo' => 'cronologia',
                'nombre' => 'Orden válido de fechas',
                'descripcion' => 'Comprueba que inicio, plantación, cosecha estimada y finalización estén en orden cronológico.',
                'severidad' => 'error',
                'parametros' => null,
            ],
            [
                'tipo' => 'requiere_responsable',
                'nombre' => 'Responsable asignado',
                'descripcion' => 'Advierte cuando un ciclo queda sin responsable. No bloquea el guardado.',
                'severidad' => 'advertencia',
                'parametros' => null,
            ],
        ];

        foreach ($reglas as $regla) {
            ReglaPlantacion::query()->updateOrCreate(
                ['tipo' => $regla['tipo']],
                $regla + ['activo' => true],
            );
        }
    }
}
