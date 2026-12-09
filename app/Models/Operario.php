<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Padrón de operarios. Un operario puede figurar como ejecutor sin tener
 * cuenta en el sistema.
 *
 * @property int $id
 * @property string $nombre
 * @property string|null $documento
 * @property string|null $telefono
 * @property string|null $email
 * @property bool $activo
 * @property-read Collection<int, OperarioPredio> $asignaciones
 */
class Operario extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'nombre',
        'documento',
        'telefono',
        'email',
        'activo',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @return HasMany<OperarioPredio, $this> */
    public function asignaciones(): HasMany
    {
        return $this->hasMany(OperarioPredio::class);
    }

    /** @return HasMany<Actividad, $this> */
    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class, 'operario_id');
    }

    /**
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function etiqueta(): string
    {
        return $this->documento ? "{$this->nombre} ({$this->documento})" : $this->nombre;
    }

    public function vigenteEn(int $predioId, Carbon|string $fecha): bool
    {
        $fecha = $fecha instanceof Carbon ? $fecha->toDateString() : $fecha;

        return $this->asignaciones()
            ->where('predio_id', $predioId)
            ->where('fecha_inicio', '<=', $fecha)
            ->where(function (Builder $query) use ($fecha): void {
                $query->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', $fecha);
            })
            ->exists();
    }
}
