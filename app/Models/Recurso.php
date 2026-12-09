<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nombre
 * @property string $tipo
 * @property int $unidad_id
 * @property string|null $dosis_referencia
 * @property bool $activo
 * @property string|null $observaciones
 * @property-read UnidadMedida $unidad
 * @property-read Collection<int, EstimacionRecurso> $estimaciones
 * @property-read Collection<int, UsoRecurso> $usos
 */
class Recurso extends Model
{
    /** @var string */
    protected $table = 'recursos';

    /** @var list<string> */
    protected $fillable = [
        'nombre',
        'tipo',
        'unidad_id',
        'dosis_referencia',
        'activo',
        'observaciones',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'dosis_referencia' => 'decimal:4',
            'activo' => 'boolean',
        ];
    }

    /** @return BelongsTo<UnidadMedida, $this> */
    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_id');
    }

    /** @return HasMany<EstimacionRecurso, $this> */
    public function estimaciones(): HasMany
    {
        return $this->hasMany(EstimacionRecurso::class, 'recurso_id');
    }

    /** @return HasMany<UsoRecurso, $this> */
    public function usos(): HasMany
    {
        return $this->hasMany(UsoRecurso::class, 'recurso_id');
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}
