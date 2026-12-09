<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $predio_id
 * @property string $nombre
 * @property string|null $descripcion
 * @property array<string, mixed> $geojson
 * @property string $geojson_crudo
 * @property bool $activo
 * @property-read Predio $predio
 * @property-read Collection<int, VersionMapaPredio> $versiones
 */
class MapaPredio extends Model
{
    /** @var string */
    protected $table = 'mapas_predio';

    /** @var list<string> */
    protected $fillable = [
        'predio_id',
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

    /** @return BelongsTo<Predio, $this> */
    public function predio(): BelongsTo
    {
        return $this->belongsTo(Predio::class);
    }

    /** @return HasMany<VersionMapaPredio, $this> */
    public function versiones(): HasMany
    {
        return $this->hasMany(VersionMapaPredio::class, 'mapa_predio_id')->orderByDesc('numero_version');
    }
}
