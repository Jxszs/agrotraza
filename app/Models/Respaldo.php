<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon $fecha
 * @property string $responsable
 * @property string $estado
 * @property string|null $ruta_archivo
 * @property int|null $tamano_bytes
 * @property string|null $observaciones
 */
class Respaldo extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'fecha',
        'responsable',
        'estado',
        'ruta_archivo',
        'tamano_bytes',
        'observaciones',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['fecha' => 'datetime'];
    }
}
