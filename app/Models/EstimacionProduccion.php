<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $ciclo_id
 * @property int $unidad_id
 * @property string $superficie_ha
 * @property string $rendimiento
 * @property string $produccion_estimada
 * @property string $factor_base
 * @property string $produccion_base
 * @property int|null $user_id
 * @property string|null $observaciones
 * @property Carbon $created_at
 * @property-read CicloCultivo $ciclo
 * @property-read UnidadMedida $unidad
 * @property-read User|null $usuario
 */
class EstimacionProduccion extends Model
{
    /** @var string */
    protected $table = 'estimaciones_produccion';

    /** @var list<string> */
    protected $fillable = [
        'ciclo_id',
        'unidad_id',
        'superficie_ha',
        'rendimiento',
        'produccion_estimada',
        'factor_base',
        'produccion_base',
        'user_id',
        'observaciones',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'superficie_ha' => 'decimal:2',
            'rendimiento' => 'decimal:4',
            'produccion_estimada' => 'decimal:4',
            'factor_base' => 'decimal:6',
            'produccion_base' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<CicloCultivo, $this> */
    public function ciclo(): BelongsTo
    {
        return $this->belongsTo(CicloCultivo::class, 'ciclo_id');
    }

    /** @return BelongsTo<UnidadMedida, $this> */
    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_id');
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeVisiblesPara(Builder $query, ?User $user = null): Builder
    {
        return $query->whereHas(
            'ciclo',
            fn (Builder $q): Builder => $q->visiblesPara($user),
        );
    }
}
