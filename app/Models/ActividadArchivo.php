<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Evidencia adjunta a una actividad o a su corrección.
 *
 * @property int $id
 * @property int $actividad_id
 * @property int|null $user_id
 * @property string $nombre
 * @property string $ruta
 * @property string|null $mime
 * @property int|null $tamano
 */
class ActividadArchivo extends Model
{
    /** @var string */
    protected $table = 'actividad_archivos';

    /** @var list<string> */
    protected $fillable = [
        'actividad_id',
        'user_id',
        'nombre',
        'ruta',
        'mime',
        'tamano',
        'descripcion',
    ];

    /** @return BelongsTo<Actividad, $this> */
    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
