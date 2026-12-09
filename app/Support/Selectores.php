<?php

namespace App\Support;

use App\Models\AreaCultivo;
use App\Models\CicloCultivo;
use App\Models\Cultivo;
use App\Models\Lote;
use App\Models\Operario;
use App\Models\Predio;
use App\Models\Recurso;
use App\Models\ReglaPlantacion;
use App\Models\Sector;
use App\Models\UnidadMedida;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/** Listas reutilizables para los formularios y filtros. */
final class Selectores
{
    /**
     * Elimina opciones repetidas por value. Los selectores se construyen desde
     * varias relaciones y una misma entidad podía aparecer más de una vez.
     *
     * @template T of array<string, mixed>
     *
     * @param  array<int, T>  $opciones
     * @return array<int, T>
     */
    private static function unicas(array $opciones): array
    {
        $vistas = [];

        return array_values(array_filter($opciones, function (array $opcion) use (&$vistas): bool {
            $clave = (string) ($opcion['value'] ?? '');

            if ($clave === '' || isset($vistas[$clave])) {
                return false;
            }

            $vistas[$clave] = true;

            return true;
        }));
    }

    /** @return array<int, array{value: int, label: string}> */
    public static function predios(?User $user = null): array
    {
        return self::unicas(Predio::visiblesPara($user ?? Auth::user())
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(fn (Predio $predio): array => [
                'value' => $predio->id,
                'label' => $predio->nombre,
            ])
            ->all());
    }

    /** @return array<int, array{value: int, label: string, predio_id: int}> */
    public static function sectores(?User $user = null): array
    {
        return self::unicas(Sector::visiblesPara($user ?? Auth::user())
            ->with('predio:id,nombre')
            ->get(['id', 'predio_id', 'nombre'])
            ->map(fn (Sector $sector): array => [
                'value' => $sector->id,
                'label' => "{$sector->predio->nombre} / {$sector->nombre}",
                'predio_id' => $sector->predio_id,
            ])
            ->all());
    }

    /** @return array<int, array{value: int, label: string, predio_id: int|null, sector_id: int}> */
    public static function lotes(?User $user = null): array
    {
        return self::unicas(Lote::visiblesPara($user ?? Auth::user())
            ->with('sector.predio:id,nombre')
            ->orderBy('nombre')
            ->get(['id', 'sector_id', 'nombre'])
            ->map(fn (Lote $lote): array => [
                'value' => $lote->id,
                'label' => Presenters::lote($lote)['ruta'],
                'predio_id' => $lote->sector->predio->id,
                'sector_id' => $lote->sector_id,
            ])
            ->all());
    }

    /** @return array<int, array{value: int, label: string}> */
    public static function cultivos(bool $soloActivos = true): array
    {
        return Cultivo::query()
            ->when($soloActivos, fn ($query) => $query->where('estado', 'activo'))
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'variedad'])
            ->map(fn (Cultivo $cultivo): array => [
                'value' => $cultivo->id,
                'label' => $cultivo->variedad
                    ? "{$cultivo->nombre} ({$cultivo->variedad})"
                    : $cultivo->nombre,
            ])
            ->all();
    }

    /** @return array<int, array{value: int, label: string, lote_id: int}> */
    public static function areasCultivo(?User $user = null): array
    {
        return AreaCultivo::visiblesPara($user ?? Auth::user())
            ->with('lote.sector.predio')
            ->orderBy('nombre')
            ->get()
            ->map(fn (AreaCultivo $area): array => [
                'value' => $area->id,
                'label' => Presenters::areaCultivo($area)['ruta'],
                'lote_id' => $area->lote_id,
            ])
            ->all();
    }

    /** @return array<int, array{value: int, label: string, lote_id: int}> */
    public static function ciclos(?User $user = null, ?int $loteId = null, bool $soloActivos = false): array
    {
        return self::unicas(CicloCultivo::visiblesPara($user ?? Auth::user())
            ->with('cultivo', 'lote.sector.predio')
            ->when($loteId !== null, fn ($query) => $query->where('lote_id', $loteId))
            ->when($soloActivos, fn ($query) => $query->whereIn('estado', Catalogos::CICLOS_ACTIVOS))
            ->orderByDesc('fecha_inicio')
            ->get()
            ->map(fn (CicloCultivo $ciclo): array => [
                'value' => $ciclo->id,
                'label' => Presenters::ciclo($ciclo)['etiqueta'],
                'lote_id' => $ciclo->lote_id,
            ])
            ->all());
    }

    /**
     * Operarios vigentes en el predio del lote para una fecha. Si no se indican
     * el lote y la fecha se devuelve el padrón activo completo.
     *
     * @return array<int, array{value: int, label: string, documento: string|null}>
     */
    public static function operarios(?int $loteId = null, ?string $fecha = null): array
    {
        $predioId = null;

        if ($loteId !== null) {
            $predioId = Lote::query()->with('sector:id,predio_id')->find($loteId)?->sector?->predio_id;
        }

        return Operario::query()
            ->activos()
            ->orderBy('nombre')
            ->get()
            ->filter(function (Operario $operario) use ($predioId, $fecha): bool {
                return $predioId === null || $fecha === null || $operario->vigenteEn($predioId, $fecha);
            })
            ->map(fn (Operario $operario): array => [
                'value' => $operario->id,
                'label' => $operario->etiqueta(),
                'documento' => $operario->documento,
            ])
            ->values()
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    public static function reglasPlantacion(): array
    {
        return ReglaPlantacion::query()
            ->activas()
            ->orderBy('tipo')
            ->get()
            ->map(fn (ReglaPlantacion $regla): array => Presenters::reglaPlantacion($regla))
            ->all();
    }

    /**
     * @return array<int, array{
     *     value: int,
     *     label: string,
     *     tipo: string,
     *     unidad_id: int,
     *     simbolo: string,
     *     dosis_referencia: float|null
     * }>
     */
    public static function recursos(): array
    {
        return Recurso::query()
            ->activos()
            ->with('unidad:id,simbolo')
            ->orderBy('nombre')
            ->get()
            ->map(fn (Recurso $recurso): array => [
                'value' => $recurso->id,
                'label' => "{$recurso->nombre} (".Catalogos::etiqueta(Catalogos::TIPOS_RECURSO, $recurso->tipo).')',
                'tipo' => $recurso->tipo,
                'unidad_id' => $recurso->unidad_id,
                'simbolo' => $recurso->unidad->simbolo,
                'dosis_referencia' => $recurso->dosis_referencia !== null
                    ? (float) $recurso->dosis_referencia
                    : null,
            ])
            ->all();
    }

    /** @return array<int, array{value: int, label: string, tipo: string, factor_base: float}> */
    public static function unidadesMedida(): array
    {
        return UnidadMedida::query()
            ->activas()
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->get()
            ->map(fn (UnidadMedida $unidad): array => [
                'value' => $unidad->id,
                'label' => $unidad->etiqueta(),
                'tipo' => $unidad->tipo,
                'factor_base' => (float) $unidad->factor_base,
            ])
            ->all();
    }

    /** @return array<int, array{value: int, label: string}> */
    public static function usuarios(bool $soloActivos = true): array
    {
        return User::query()
            ->when($soloActivos, fn ($query) => $query->where('activo', true))
            ->orderBy('name')
            ->get(['id', 'name', 'role'])
            ->map(fn (User $user): array => [
                'value' => $user->id,
                'label' => "{$user->name} (".Catalogos::etiqueta(Catalogos::ROLES, $user->role).')',
            ])
            ->all();
    }
}
