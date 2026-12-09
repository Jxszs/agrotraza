<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nombre
 * @property string $simbolo
 * @property string $tipo
 * @property string $factor_base
 * @property bool $activo
 */
class UnidadMedida extends Model
{
    /** @var string */
    protected $table = 'unidades_medida';

    /** @var list<string> */
    protected $fillable = ['nombre', 'simbolo', 'tipo', 'factor_base', 'activo'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'factor_base' => 'decimal:6',
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<EstimacionProduccion, $this> */
    public function estimaciones(): HasMany
    {
        return $this->hasMany(EstimacionProduccion::class, 'unidad_id');
    }

    /** @return HasMany<ProduccionReal, $this> */
    public function produccionesReales(): HasMany
    {
        return $this->hasMany(ProduccionReal::class, 'unidad_id');
    }

    /** @return HasMany<Recurso, $this> */
    public function recursos(): HasMany
    {
        return $this->hasMany(Recurso::class, 'unidad_id');
    }

    /** @return HasMany<EstimacionRecurso, $this> */
    public function estimacionesRecurso(): HasMany
    {
        return $this->hasMany(EstimacionRecurso::class, 'unidad_id');
    }

    /** @return HasMany<UsoRecurso, $this> */
    public function usosRecurso(): HasMany
    {
        return $this->hasMany(UsoRecurso::class, 'unidad_id');
    }

    public function etiqueta(): string
    {
        return "{$this->nombre} ({$this->simbolo})";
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
