<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $accion
 * @property string $entidad
 * @property int|null $entidad_id
 * @property int|null $actividad_id
 * @property int|null $lote_id
 * @property string|null $motivo
 * @property array<string, mixed>|null $valores_anteriores
 * @property array<string, mixed>|null $valores_nuevos
 * @property string|null $ip
 * @property Carbon $fecha
 * @property-read User|null $usuario
 */
class Auditoria extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'accion',
        'entidad',
        'entidad_id',
        'actividad_id',
        'lote_id',
        'motivo',
        'valores_anteriores',
        'valores_nuevos',
        'ip',
        'fecha',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'valores_anteriores' => 'array',
            'valores_nuevos' => 'array',
            'fecha' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Actividad, $this> */
    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class, 'actividad_id');
    }

    /** @return BelongsTo<Lote, $this> */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class, 'lote_id');
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopePorLote(Builder $query, int $loteId): Builder
    {
        return $query->where(function (Builder $q) use ($loteId): void {
            $q->where('lote_id', $loteId)
                ->orWhere(function (Builder $inner) use ($loteId): void {
                    $inner->where('entidad', 'Lote')->where('entidad_id', $loteId);
                })
                ->orWhereHas('actividad', fn (Builder $actividad) => $actividad->where('lote_id', $loteId));
        });
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopePorActividad(Builder $query, int $actividadId): Builder
    {
        return $query->where(function (Builder $q) use ($actividadId): void {
            $q->where('actividad_id', $actividadId)
                ->orWhere(function (Builder $inner) use ($actividadId): void {
                    $inner->where('entidad', 'Actividad')->where('entidad_id', $actividadId);
                });
        });
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeEnPeriodo(Builder $query, ?string $desde, ?string $hasta): Builder
    {
        return $query
            ->when($desde !== null && $desde !== '', fn (Builder $q) => $q->whereDate('fecha', '>=', $desde))
            ->when($hasta !== null && $hasta !== '', fn (Builder $q) => $q->whereDate('fecha', '<=', $hasta));
    }
}
