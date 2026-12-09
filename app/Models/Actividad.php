<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * @property int $id
 * @property int $lote_id
 * @property int|null $ciclo_id
 * @property int|null $responsable_id
 * @property int|null $user_id
 * @property int|null $operario_id
 * @property int|null $unidad_id
 * @property int|null $cosecha_id
 * @property int|null $evaluado_por_id
 * @property string $tipo
 * @property Carbon $fecha
 * @property string|null $hora
 * @property string $operario
 * @property string|null $resultado
 * @property string $estado
 * @property string|null $observaciones
 * @property-read Lote $lote
 * @property-read CicloCultivo|null $ciclo
 * @property-read User|null $responsable
 * @property-read User|null $usuario
 * @property-read User|null $registradoPor
 * @property-read Operario|null $ejecutor
 * @property-read Actividad|null $cosecha
 * @property-read User|null $evaluadoPor
 * @property-read UnidadMedida|null $unidad
 */
class Actividad extends Model
{
    /** @var string */
    protected $table = 'actividades';

    /** @var list<string> */
    protected $fillable = [
        'lote_id',
        'ciclo_id',
        'responsable_id',
        'user_id',
        'operario_id',
        'operario',
        'tipo',
        'fecha',
        'hora',
        'estado',
        'observaciones',
        'cantidad',
        'unidad_id',
        'cosecha_id',
        'evaluado_por_id',
        'resultado',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'cantidad' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<Lote, $this> */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    /** @return BelongsTo<CicloCultivo, $this> */
    public function ciclo(): BelongsTo
    {
        return $this->belongsTo(CicloCultivo::class, 'ciclo_id');
    }

    /** @return BelongsTo<User, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    /** Registrador: usuario autenticado que creó la actividad (user_id). */
    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function registradoPor(): BelongsTo
    {
        return $this->usuario();
    }

    /** Ejecutor del padrón de operarios (puede no tener cuenta). */
    /** @return BelongsTo<Operario, $this> */
    public function ejecutor(): BelongsTo
    {
        return $this->belongsTo(Operario::class, 'operario_id');
    }

    /** @return BelongsTo<User, $this> */
    public function evaluadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluado_por_id');
    }

    /** @return BelongsTo<UnidadMedida, $this> */
    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_id');
    }

    /** @return BelongsTo<Actividad, $this> */
    public function cosecha(): BelongsTo
    {
        return $this->belongsTo(Actividad::class, 'cosecha_id');
    }

    /** @return HasMany<ActividadArchivo, $this> */
    public function archivos(): HasMany
    {
        return $this->hasMany(ActividadArchivo::class);
    }

    /** @return HasMany<Auditoria, $this> */
    public function auditorias(): HasMany
    {
        return $this->hasMany(Auditoria::class, 'actividad_id')->orderByDesc('fecha');
    }

    public function esEnviada(): bool
    {
        return in_array($this->estado, ['en_proceso', 'finalizada'], true);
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
