<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $sector_id
 * @property string $nombre
 * @property string|null $descripcion
 * @property array<string, mixed> $geojson
 * @property string $geojson_crudo
 * @property bool $activo
 * @property-read Sector $sector
 * @property-read Collection<int, VersionMapaSector> $versiones
 */
class MapaSector extends Model
{
    /** @var string */
    protected $table = 'mapas_sector';

    /** @var list<string> */
    protected $fillable = [
        'sector_id',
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

    /** @return BelongsTo<Sector, $this> */
    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    /** @return HasMany<VersionMapaSector, $this> */
    public function versiones(): HasMany
    {
        return $this->hasMany(VersionMapaSector::class, 'mapa_sector_id')->orderByDesc('numero_version');
    }
}
