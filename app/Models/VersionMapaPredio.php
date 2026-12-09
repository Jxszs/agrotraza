<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $mapa_predio_id
 * @property int $numero_version
 * @property array<string, mixed> $geojson
 * @property string $geojson_crudo
 * @property string $motivo
 * @property int|null $user_id
 * @property-read MapaPredio|null $mapa
 * @property-read User|null $usuario
 */
class VersionMapaPredio extends Model
{
    /** @var string */
    protected $table = 'versiones_mapa_predio';

    /** @var list<string> */
    protected $fillable = [
        'mapa_predio_id',
        'numero_version',
        'geojson',
        'geojson_crudo',
        'motivo',
        'user_id',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'geojson' => 'array',
    ];

    /** @return BelongsTo<MapaPredio, $this> */
    public function mapa(): BelongsTo
    {
        return $this->belongsTo(MapaPredio::class, 'mapa_predio_id');
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
