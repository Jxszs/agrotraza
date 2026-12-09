<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string $role
 * @property bool $activo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'role', 'activo'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    public const ROL_ADMINISTRADOR = 'administrador';

    public const ROL_INGENIERO = 'ingeniero';

    public const ROL_PROPIETARIO = 'propietario';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'activo' => 'boolean',
        ];
    }

    public function esAdministrador(): bool
    {
        return $this->role === self::ROL_ADMINISTRADOR;
    }

    public function esPropietario(): bool
    {
        return $this->role === self::ROL_PROPIETARIO;
    }

    public function esAgronomo(): bool
    {
        return $this->role === self::ROL_INGENIERO;
    }

    public function puedeGestionar(): bool
    {
        return in_array($this->role, [self::ROL_ADMINISTRADOR, self::ROL_INGENIERO], true);
    }

    /** @return BelongsToMany<Predio, $this> */
    public function prediosAsignados(): BelongsToMany
    {
        return $this->belongsToMany(Predio::class, 'predio_usuario')->withTimestamps();
    }

    /** @return HasMany<PredioUsuario, $this> */
    public function asignacionesPredios(): HasMany
    {
        return $this->hasMany(PredioUsuario::class, 'user_id');
    }

    /** @return HasMany<Predio, $this> */
    public function predios(): HasMany
    {
        return $this->hasMany(Predio::class);
    }

    /** @return HasMany<Actividad, $this> */
    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class);
    }

    /** @return HasMany<Actividad, $this> */
    public function actividadesResponsables(): HasMany
    {
        return $this->hasMany(Actividad::class, 'responsable_id');
    }
}
