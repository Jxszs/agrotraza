<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Asignación de un usuario (agrónomo o dueño) a un predio.
 *
 * @property int $id
 * @property int $predio_id
 * @property int $user_id
 */
class PredioUsuario extends Model
{
    /** @var string */
    protected $table = 'predio_usuario';

    /** @var list<string> */
    protected $fillable = ['predio_id', 'user_id'];

    /** @return BelongsTo<Predio, $this> */
    public function predio(): BelongsTo
    {
        return $this->belongsTo(Predio::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
