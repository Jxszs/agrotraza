<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;

/**
 * @property int $id
 * @property int $sector_id
 * @property string $nombre
 * @property float|null $superficie
 * @property string $estado
 * @property-read Sector $sector
 * @property-read MapaLote|null $mapa
 */
class Lote extends Model
{
    /** @var list<string> */
    protected $fillable = ['sector_id', 'nombre', 'superficie', 'estado'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['superficie' => 'decimal:2'];
    }

    /** @return BelongsTo<Sector, $this> */
    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    /** @return HasMany<Actividad, $this> */
    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class);
    }

    /** @return HasMany<AreaCultivo, $this> */
    public function areasCultivo(): HasMany
    {
        return $this->hasMany(AreaCultivo::class);
    }

    /** @return HasMany<CicloCultivo, $this> */
    public function ciclos(): HasMany
    {
        return $this->hasMany(CicloCultivo::class);
    }

    /** @return HasOne<MapaLote, $this> */
    public function mapa(): HasOne
    {
        return $this->hasOne(MapaLote::class);
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeVisiblesPara(Builder $query, ?User $user = null): Builder
    {
        $user ??= Auth::user();

        return $query->whereHas(
            'sector.predio',
            fn (Builder $q): Builder => $q->visiblesPara($user),
        );
    }
}
