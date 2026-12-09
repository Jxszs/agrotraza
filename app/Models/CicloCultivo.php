<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * @property int $id
 * @property int $cultivo_id
 * @property int $lote_id
 * @property int|null $area_cultivo_id
 * @property int|null $responsable_id
 * @property string|null $temporada
 * @property Carbon $fecha_inicio
 * @property Carbon|null $fecha_plantacion
 * @property Carbon|null $fecha_estimada_cosecha
 * @property Carbon|null $fecha_finalizacion
 * @property string $superficie
 * @property string $estado
 * @property string|null $observaciones
 * @property-read Cultivo $cultivo
 * @property-read Lote $lote
 * @property-read AreaCultivo|null $area
 * @property-read User|null $responsable
 * @property-read Collection<int, EstimacionProduccion> $estimaciones
 * @property-read Collection<int, ProduccionReal> $produccionesReales
 * @property-read Collection<int, EstimacionRecurso> $estimacionesRecurso
 * @property-read Collection<int, UsoRecurso> $usosRecurso
 * @property-read Collection<int, ReglaPlantacionAplicada> $reglasAplicadas
 */
class CicloCultivo extends Model
{
    /** @var string */
    protected $table = 'ciclos_cultivo';

    /** @var list<string> */
    protected $fillable = [
        'cultivo_id',
        'lote_id',
        'area_cultivo_id',
        'responsable_id',
        'temporada',
        'fecha_inicio',
        'fecha_plantacion',
        'fecha_estimada_cosecha',
        'fecha_finalizacion',
        'superficie',
        'estado',
        'observaciones',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_plantacion' => 'date',
            'fecha_estimada_cosecha' => 'date',
            'fecha_finalizacion' => 'date',
            'superficie' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Cultivo, $this> */
    public function cultivo(): BelongsTo
    {
        return $this->belongsTo(Cultivo::class);
    }

    /** @return BelongsTo<Lote, $this> */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    /** @return BelongsTo<AreaCultivo, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(AreaCultivo::class, 'area_cultivo_id');
    }

    /** @return BelongsTo<User, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    /** @return HasMany<Actividad, $this> */
    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class, 'ciclo_id');
    }

    /** @return HasMany<EstimacionProduccion, $this> */
    public function estimaciones(): HasMany
    {
        return $this->hasMany(EstimacionProduccion::class, 'ciclo_id');
    }

    /** @return HasMany<ProduccionReal, $this> */
    public function produccionesReales(): HasMany
    {
        return $this->hasMany(ProduccionReal::class, 'ciclo_id');
    }

    /** @return HasMany<EstimacionRecurso, $this> */
    public function estimacionesRecurso(): HasMany
    {
        return $this->hasMany(EstimacionRecurso::class, 'ciclo_id');
    }

    /** @return HasMany<UsoRecurso, $this> */
    public function usosRecurso(): HasMany
    {
        return $this->hasMany(UsoRecurso::class, 'ciclo_id');
    }

    /** @return HasMany<ReglaPlantacionAplicada, $this> */
    public function reglasAplicadas(): HasMany
    {
        return $this->hasMany(ReglaPlantacionAplicada::class, 'ciclo_id');
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeVisiblesPara(Builder $query, ?User $user = null): Builder
    {
        $user ??= Auth::user();

        return $query->whereHas(
            'lote.sector.predio',
            fn (Builder $q): Builder => $q->visiblesPara($user),
        );
    }
}
