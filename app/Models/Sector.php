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
 * @property int $predio_id
 * @property string $nombre
 * @property string|null $descripcion
 * @property float|null $superficie
 * @property-read Predio $predio
 * @property-read MapaSector|null $mapa
 */
class Sector extends Model
{
    /** @var string */
    protected $table = 'sectores';

    /** @var list<string> */
    protected $fillable = ['predio_id', 'nombre', 'descripcion', 'superficie'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'superficie' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Predio, $this> */
    public function predio(): BelongsTo
    {
        return $this->belongsTo(Predio::class);
    }

    /** @return HasMany<Lote, $this> */
    public function lotes(): HasMany
    {
        return $this->hasMany(Lote::class);
    }

    /** @return HasOne<MapaSector, $this> */
    public function mapa(): HasOne
    {
        return $this->hasOne(MapaSector::class);
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeVisiblesPara(Builder $query, ?User $user = null): Builder
    {
        $user ??= Auth::user();

        return $query->whereHas('predio', fn (Builder $q): Builder => $q->visiblesPara($user));
    }
}
