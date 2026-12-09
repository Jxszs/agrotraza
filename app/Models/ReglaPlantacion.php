<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $tipo
 * @property string $nombre
 * @property string|null $descripcion
 * @property string $severidad
 * @property array<string, mixed>|null $parametros
 * @property bool $activo
 * @property Carbon $created_at
 * @property-read Collection<int, ReglaPlantacionAplicada> $aplicaciones
 */
class ReglaPlantacion extends Model
{
    /** @var string */
    protected $table = 'reglas_plantacion';

    /** @var list<string> */
    protected $fillable = [
        'tipo',
        'nombre',
        'descripcion',
        'severidad',
        'parametros',
        'activo',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'parametros' => 'array',
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<ReglaPlantacionAplicada, $this> */
    public function aplicaciones(): HasMany
    {
        return $this->hasMany(ReglaPlantacionAplicada::class, 'regla_id');
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}
