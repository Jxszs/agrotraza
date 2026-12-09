<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Auth;

/**
 * @property int $id
 * @property string $nombre
 * @property string $propietario
 * @property string|null $ubicacion
 * @property float|null $superficie
 * @property int|null $user_id
 * @property bool $activo
 * @property-read User|null $propietarioUsuario
 * @property-read MapaPredio|null $mapa
 */
class Predio extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'nombre',
        'propietario',
        'ubicacion',
        'superficie',
        'user_id',
        'activo',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'superficie' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function propietarioUsuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<Sector, $this> */
    public function sectores(): HasMany
    {
        return $this->hasMany(Sector::class);
    }

    /** @return HasManyThrough<Lote, Sector, $this> */
    public function lotes(): HasManyThrough
    {
        return $this->hasManyThrough(Lote::class, Sector::class);
    }

    /** @return HasOne<MapaPredio, $this> */
    public function mapa(): HasOne
    {
        return $this->hasOne(MapaPredio::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function usuariosAsignados(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'predio_usuario')->withTimestamps();
    }

    /** @return HasMany<OperarioPredio, $this> */
    public function operariosAsignados(): HasMany
    {
        return $this->hasMany(OperarioPredio::class);
    }

    /**
     * Un propietario sólo ve los predios asignados por identificador de usuario
     * o por la tabla de asignaciones. El texto de `propietario` es informativo:
     * dos cuentas pueden tener el mismo nombre y no debe ampliar permisos.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeVisiblesPara(Builder $query, ?User $user = null): Builder
    {
        $user ??= Auth::user();

        if ($user === null || $user->esAdministrador()) {
            return $query;
        }

        $asignado = fn (Builder $q): Builder => $q->where('users.id', $user->id);

        if ($user->esPropietario()) {
            return $query->where(function (Builder $q) use ($asignado, $user): void {
                $q->whereHas('usuariosAsignados', $asignado)
                    ->orWhere('user_id', $user->id);
            });
        }

        if ($user->esAgronomo() && $user->prediosAsignados()->exists()) {
            // Sin asignaciones se mantiene el acceso operativo histórico;
            // con asignaciones, el agrónomo queda limitado a sus predios.
            return $query->whereHas('usuariosAsignados', $asignado);
        }

        return $query;
    }
}
