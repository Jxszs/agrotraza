<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

/**
 * @property int $id
 * @property int $lote_id
 * @property string $nombre
 * @property string|null $superficie
 * @property string|null $descripcion
 * @property-read Lote $lote
 */
class AreaCultivo extends Model
{
    /** @var string */
    protected $table = 'areas_cultivo';

    /** @var list<string> */
    protected $fillable = [
        'lote_id',
        'nombre',
        'superficie',
        'descripcion',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['superficie' => 'decimal:2'];
    }

    /** @return BelongsTo<Lote, $this> */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    /** @return HasMany<CicloCultivo, $this> */
    public function ciclos(): HasMany
    {
        return $this->hasMany(CicloCultivo::class);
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
