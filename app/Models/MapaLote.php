<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $lote_id
 * @property string $nombre
 * @property string|null $descripcion
 * @property array<string, mixed> $geojson
 * @property string $geojson_crudo
 * @property bool $activo
 * @property-read Lote $lote
 * @property-read Collection<int, VersionMapaLote> $versiones
 */
class MapaLote extends Model
{
    /** @var string */
    protected $table = 'mapas_lote';

    /** @var list<string> */
    protected $fillable = [
        'lote_id',
        'nombre',
        'descripcion',
        'geojson',
        'geojson_crudo',
        'activo',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'geojson' => 'array',
        'activo' => 'boolean',
    ];

    /** @return BelongsTo<Lote, $this> */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    /** @return HasMany<VersionMapaLote, $this> */
    public function versiones(): HasMany
    {
        return $this->hasMany(VersionMapaLote::class, 'mapa_lote_id')->orderByDesc('numero_version');
    }
}
