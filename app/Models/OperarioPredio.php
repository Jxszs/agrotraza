<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Asignación histórica de un operario a un predio con fechas de vigencia.
 * Al cambiar de predio se cierra la vigencia anterior: el historial no se borra.
 *
 * @property int $id
 * @property int $operario_id
 * @property int $predio_id
 * @property Carbon $fecha_inicio
 * @property Carbon|null $fecha_fin
 */
class OperarioPredio extends Model
{
    /** @var string */
    protected $table = 'operario_predio';

    /** @var list<string> */
    protected $fillable = [
        'operario_id',
        'predio_id',
        'fecha_inicio',
        'fecha_fin',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    /** @return BelongsTo<Operario, $this> */
    public function operario(): BelongsTo
    {
        return $this->belongsTo(Operario::class);
    }

    /** @return BelongsTo<Predio, $this> */
    public function predio(): BelongsTo
    {
        return $this->belongsTo(Predio::class);
    }
}
