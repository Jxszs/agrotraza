<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $mapa_lote_id
 * @property int $numero_version
 * @property array<string, mixed> $geojson
 * @property string $geojson_crudo
 * @property string $motivo
 * @property int|null $user_id
 * @property-read MapaLote|null $mapa
 * @property-read User|null $usuario
 */
class VersionMapaLote extends Model
{
    /** @var string */
    protected $table = 'versiones_mapa_lote';

    /** @var list<string> */
    protected $fillable = [
        'mapa_lote_id',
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

    /** @return BelongsTo<MapaLote, $this> */
    public function mapa(): BelongsTo
    {
        return $this->belongsTo(MapaLote::class, 'mapa_lote_id');
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
