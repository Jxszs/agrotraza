<?php

namespace Tests\Support;

use App\Models\Actividad;
use App\Models\AreaCultivo;
use App\Models\CicloCultivo;
use App\Models\Cultivo;
use App\Models\Lote;
use App\Models\Predio;
use App\Models\Recurso;
use App\Models\ReglaPlantacion;
use App\Models\Sector;
use App\Models\UnidadMedida;
use App\Models\User;
use Illuminate\Support\Str;

/** Datos mínimos para las pruebas de dominio de AgroTraza. */
final class Datos
{
    /** @param array<string, mixed> $atributos */
    public static function usuario(string $rol = User::ROL_INGENIERO, array $atributos = []): User
    {
        return User::factory()->create(array_merge(['role' => $rol], $atributos));
    }

    /** @param array<string, mixed> $atributos */
    public static function predio(array $atributos = []): Predio
    {
        return Predio::query()->create(array_merge([
            'nombre' => 'Predio '.Str::random(6),
            'propietario' => 'Propietario '.Str::random(4),
            'superficie' => 100,
            'activo' => true,
        ], $atributos));
    }

    /** @param array<string, mixed> $atributos */
    public static function sector(?Predio $predio = null, array $atributos = []): Sector
    {
        return Sector::query()->create(array_merge([
            'predio_id' => ($predio ?? self::predio())->id,
            'nombre' => 'Sector '.Str::random(6),
        ], $atributos));
    }

    /** @param array<string, mixed> $atributos */
    public static function lote(?Sector $sector = null, array $atributos = []): Lote
    {
        return Lote::query()->create(array_merge([
            'sector_id' => ($sector ?? self::sector())->id,
            'nombre' => 'Lote '.Str::random(6),
            'superficie' => 100,
            'estado' => 'disponible',
        ], $atributos));
    }

    /** @param array<string, mixed> $atributos */
    public static function cultivo(array $atributos = []): Cultivo
    {
        return Cultivo::query()->create(array_merge([
            'nombre' => 'Cultivo '.Str::random(6),
            'estado' => 'activo',
        ], $atributos));
    }

    /** @param array<string, mixed> $atributos */
    public static function area(?Lote $lote = null, array $atributos = []): AreaCultivo
    {
        return AreaCultivo::query()->create(array_merge([
            'lote_id' => ($lote ?? self::lote())->id,
            'nombre' => 'Área '.Str::random(6),
            'superficie' => 50,
        ], $atributos));
    }

    /** @param array<string, mixed> $atributos */
    public static function ciclo(?Lote $lote = null, ?Cultivo $cultivo = null, array $atributos = []): CicloCultivo
    {
        return CicloCultivo::query()->create(array_merge([
            'lote_id' => ($lote ?? self::lote())->id,
            'cultivo_id' => ($cultivo ?? self::cultivo())->id,
            'fecha_inicio' => '2026-01-01',
            'superficie' => 50,
            'estado' => 'planificado',
        ], $atributos));
    }

    /** @param array<string, mixed> $atributos */
    public static function unidad(array $atributos = []): UnidadMedida
    {
        $simbolo = 'u'.Str::lower(Str::random(6));

        return UnidadMedida::query()->create(array_merge([
            'nombre' => 'Unidad '.$simbolo,
            'simbolo' => $simbolo,
            'tipo' => 'masa',
            'factor_base' => 1,
            'activo' => true,
        ], $atributos));
    }

    /** @param array<string, mixed> $atributos */
    public static function recurso(?UnidadMedida $unidad = null, array $atributos = []): Recurso
    {
        return Recurso::query()->create(array_merge([
            'nombre' => 'Recurso '.Str::random(6),
            'tipo' => 'fertilizante',
            'unidad_id' => ($unidad ?? self::unidad())->id,
            'dosis_referencia' => 2,
            'activo' => true,
        ], $atributos));
    }

    /** @param array<string, mixed> $atributos */
    public static function reglaPlantacion(array $atributos = []): ReglaPlantacion
    {
        $tipo = $atributos['tipo'] ?? 'superficie_minima';

        return ReglaPlantacion::query()->create(array_merge([
            'tipo' => $tipo,
            'nombre' => 'Regla '.Str::random(6),
            'descripcion' => 'Regla de prueba',
            'severidad' => 'error',
            'parametros' => null,
            'activo' => true,
        ], $atributos));
    }

    /** @param array<string, mixed> $atributos */
    public static function actividad(?Lote $lote = null, array $atributos = []): Actividad
    {
        return Actividad::query()->create(array_merge([
            'lote_id' => ($lote ?? self::lote())->id,
            'tipo' => 'labor',
            'fecha' => '2026-01-05',
            'operario' => 'Operario de prueba',
            'estado' => 'registrada',
        ], $atributos));
    }
}
