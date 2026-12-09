<?php

namespace Database\Seeders;

use App\Models\UnidadMedida;
use Illuminate\Database\Seeder;

/**
 * Unidades universales de medida, no parámetros agronómicos. El usuario puede
 * crear otras desde la interfaz; los factores son definiciones de conversión.
 */
class UnidadMedidaSeeder extends Seeder
{
    public function run(): void
    {
        $unidades = [
            ['nombre' => 'Kilogramo', 'simbolo' => 'kg', 'tipo' => 'masa', 'factor_base' => 1],
            ['nombre' => 'Tonelada métrica', 'simbolo' => 't', 'tipo' => 'masa', 'factor_base' => 1000],
            ['nombre' => 'Litro', 'simbolo' => 'L', 'tipo' => 'volumen', 'factor_base' => 1],
            ['nombre' => 'Unidad', 'simbolo' => 'und', 'tipo' => 'unidad', 'factor_base' => 1],
        ];

        foreach ($unidades as $unidad) {
            UnidadMedida::query()->updateOrCreate(
                ['simbolo' => $unidad['simbolo']],
                $unidad + ['activo' => true],
            );
        }
    }
}
