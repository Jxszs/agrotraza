<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nombre
 * @property string|null $nombre_cientifico
 * @property string|null $variedad
 * @property string|null $descripcion
 * @property string $estado
 * @property array<string, mixed>|null $informacion_adicional
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Cultivo extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'nombre',
        'nombre_cientifico',
        'variedad',
        'descripcion',
        'estado',
        'informacion_adicional',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['informacion_adicional' => 'array'];
    }

    /** @return HasMany<CicloCultivo, $this> */
    public function ciclos(): HasMany
    {
        return $this->hasMany(CicloCultivo::class);
    }
}
