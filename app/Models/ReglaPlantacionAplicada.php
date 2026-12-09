<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $ciclo_id
 * @property int|null $regla_id
 * @property string $regla_tipo
 * @property string $regla_nombre
 * @property string $severidad
 * @property string $resultado
 * @property string $mensaje
 * @property array<string, mixed>|null $parametros
 * @property array<string, mixed>|null $valores_evaluados
 * @property int|null $user_id
 * @property Carbon $created_at
 * @property-read CicloCultivo $ciclo
 * @property-read ReglaPlantacion|null $regla
 * @property-read User|null $usuario
 */
class ReglaPlantacionAplicada extends Model
{
    /** @var string */
    protected $table = 'reglas_plantacion_aplicadas';

    /** @var list<string> */
    protected $fillable = [
        'ciclo_id',
        'regla_id',
        'regla_tipo',
        'regla_nombre',
        'severidad',
        'resultado',
        'mensaje',
        'parametros',
        'valores_evaluados',
        'user_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'parametros' => 'array',
            'valores_evaluados' => 'array',
        ];
    }

    /** @return BelongsTo<CicloCultivo, $this> */
    public function ciclo(): BelongsTo
    {
        return $this->belongsTo(CicloCultivo::class, 'ciclo_id');
    }

    /** @return BelongsTo<ReglaPlantacion, $this> */
    public function regla(): BelongsTo
    {
        return $this->belongsTo(ReglaPlantacion::class, 'regla_id');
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
