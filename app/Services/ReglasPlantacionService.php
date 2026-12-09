<?php

namespace App\Services;

use App\Models\CicloCultivo;
use App\Models\ReglaPlantacion;
use App\Models\ReglaPlantacionAplicada;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Evaluación centralizada de las reglas de plantación configuradas.
 *
 * El catálogo sólo contiene comprobaciones estructurales y umbrales que el
 * usuario introduce explícitamente; el sistema no genera valores agronómicos.
 */
class ReglasPlantacionService
{
    /**
     * @param  array<string, mixed>  $datos
     * @return array{resultados: array<int, array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}>, advertencias: list<string>}
     */
    public function validar(array $datos): array
    {
        $resultados = $this->evaluar($datos);
        $errores = [];
        $advertencias = [];

        foreach ($resultados as $resultado) {
            if ($resultado['resultado'] === 'error') {
                $campo = $resultado['campo'] ?? 'reglas';
                $errores[$campo][] = $resultado['mensaje'];
            } elseif ($resultado['resultado'] === 'advertencia') {
                $advertencias[] = $resultado['mensaje'];
            }
        }

        if ($errores !== []) {
            AuditService::registrar('Rechazó ciclo por reglas de plantación', 'ReglaPlantacion', null, null, [
                'errores' => $errores,
                'valores' => [
                    'cultivo_id' => $datos['cultivo_id'] ?? null,
                    'lote_id' => $datos['lote_id'] ?? null,
                    'superficie' => $datos['superficie'] ?? null,
                    'fecha_inicio' => $datos['fecha_inicio'] ?? null,
                    'fecha_plantacion' => $datos['fecha_plantacion'] ?? null,
                    'fecha_estimada_cosecha' => $datos['fecha_estimada_cosecha'] ?? null,
                ],
            ]);

            throw ValidationException::withMessages($errores);
        }

        return ['resultados' => $resultados, 'advertencias' => $advertencias];
    }

    /**
     * @param  array<int, array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}>  $resultados
     */
    public function registrar(CicloCultivo $ciclo, array $resultados, ?User $user = null): void
    {
        if ($resultados === []) {
            return;
        }

        $userId = ($user ?? Auth::user())?->id;

        DB::transaction(function () use ($ciclo, $resultados, $userId): void {
            foreach ($resultados as $resultado) {
                ReglaPlantacionAplicada::query()->create([
                    'ciclo_id' => $ciclo->id,
                    'regla_id' => $resultado['regla_id'],
                    'regla_tipo' => $resultado['regla_tipo'],
                    'regla_nombre' => $resultado['regla_nombre'],
                    'severidad' => $resultado['severidad'],
                    'resultado' => $resultado['resultado'],
                    'mensaje' => $resultado['mensaje'],
                    'parametros' => $resultado['parametros'] !== [] ? $resultado['parametros'] : null,
                    'valores_evaluados' => $resultado['valores_evaluados'] !== [] ? $resultado['valores_evaluados'] : null,
                    'user_id' => $userId,
                ]);
            }
        });

        AuditService::registrar('Aplicó reglas de plantación', 'Ciclo', $ciclo->id, null, [
            'reglas_evaluadas' => count($resultados),
            'advertencias' => count(array_filter(
                $resultados,
                fn (array $resultado): bool => $resultado['resultado'] === 'advertencia',
            )),
        ]);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<int, array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}>
     */
    private function evaluar(array $datos): array
    {
        return ReglaPlantacion::query()
            ->activas()
            ->orderBy('tipo')
            ->get()
            ->map(fn (ReglaPlantacion $regla): array => $this->evaluarRegla($regla, $datos))
            ->all();
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}
     */
    private function evaluarRegla(ReglaPlantacion $regla, array $datos): array
    {
        $parametros = is_array($regla->parametros) ? $regla->parametros : [];
        $base = [
            'regla_id' => $regla->id,
            'regla_tipo' => $regla->tipo,
            'regla_nombre' => $regla->nombre,
            'severidad' => $regla->severidad,
            'resultado' => 'omitida',
            'mensaje' => '',
            'campo' => null,
            'parametros' => $parametros,
            'valores_evaluados' => [],
        ];

        return match ($regla->tipo) {
            'cronologia' => $this->evaluarCronologia($base, $datos),
            'superficie_minima' => $this->evaluarSuperficie($base, $datos, 'minima'),
            'superficie_maxima' => $this->evaluarSuperficie($base, $datos, 'maxima'),
            'duracion_minima' => $this->evaluarDuracion($base, $datos, 'minima'),
            'duracion_maxima' => $this->evaluarDuracion($base, $datos, 'maxima'),
            'requiere_responsable' => $this->evaluarResponsable($base, $datos),
            default => $this->conResultado(
                $base,
                'omitida',
                'El tipo de regla configurado no tiene una evaluación disponible.',
                null,
                [],
            ),
        };
    }

    /**
     * @param  array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}  $base
     * @param  array<string, mixed>  $datos
     * @return array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}
     */
    private function evaluarCronologia(array $base, array $datos): array
    {
        $inicio = $this->fecha($datos['fecha_inicio'] ?? null);
        $plantacion = $this->fecha($datos['fecha_plantacion'] ?? null);
        $cosecha = $this->fecha($datos['fecha_estimada_cosecha'] ?? null);
        $fin = $this->fecha($datos['fecha_finalizacion'] ?? null);

        $valores = [
            'fecha_inicio' => $inicio?->toDateString(),
            'fecha_plantacion' => $plantacion?->toDateString(),
            'fecha_estimada_cosecha' => $cosecha?->toDateString(),
            'fecha_finalizacion' => $fin?->toDateString(),
        ];

        $valido = true;

        if ($inicio !== null && $plantacion !== null && $plantacion->lessThan($inicio)) {
            $valido = false;
        }
        if ($plantacion !== null && $cosecha !== null && $cosecha->lessThan($plantacion)) {
            $valido = false;
        }
        if ($inicio !== null && $fin !== null && $fin->lessThan($inicio)) {
            $valido = false;
        }

        if ($valido) {
            return $this->conResultado(
                $base,
                'cumplida',
                'Las fechas registradas siguen el orden inicio → plantación → cosecha estimada → finalización.',
                null,
                $valores,
            );
        }

        return $this->conResultado(
            $base,
            $this->resultadoFallido($base),
            'Las fechas deben seguir el orden: inicio → plantación → cosecha estimada → finalización.',
            'fecha_plantacion',
            $valores,
        );
    }

    /**
     * @param  array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}  $base
     * @param  array<string, mixed>  $datos
     * @return array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}
     */
    private function evaluarSuperficie(array $base, array $datos, string $modo): array
    {
        $limite = $this->parametroNumerico($base['parametros'], 'valor');
        $superficie = round((float) ($datos['superficie'] ?? 0), 2);
        $valores = ['superficie_ha' => $superficie, 'limite_ha' => $limite];

        if ($limite === null) {
            return $this->conResultado(
                $base,
                'omitida',
                'La regla no tiene un valor de superficie configurado; el sistema no propone uno.',
                'superficie',
                $valores,
            );
        }

        $prefijo = $modo === 'minima' ? 'mínimo' : 'máximo';
        $cumple = $modo === 'minima' ? $superficie >= $limite : $superficie <= $limite;

        if ($cumple) {
            $mensaje = sprintf('Superficie de %s ha: cumple el %s configurado de %s ha.', $superficie, $prefijo, $limite);
        } elseif ($modo === 'minima') {
            $mensaje = sprintf('Superficie de %s ha: es menor al mínimo configurado de %s ha.', $superficie, $limite);
        } else {
            $mensaje = sprintf('Superficie de %s ha: es mayor al máximo configurado de %s ha.', $superficie, $limite);
        }

        return $this->conResultado(
            $base,
            $cumple ? 'cumplida' : $this->resultadoFallido($base),
            $mensaje,
            'superficie',
            $valores,
        );
    }

    /**
     * @param  array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}  $base
     * @param  array<string, mixed>  $datos
     * @return array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}
     */
    private function evaluarDuracion(array $base, array $datos, string $modo): array
    {
        $limite = $this->parametroNumerico($base['parametros'], 'dias');
        $plantacion = $this->fecha($datos['fecha_plantacion'] ?? null);
        $cosecha = $this->fecha($datos['fecha_estimada_cosecha'] ?? null);

        if ($plantacion === null || $cosecha === null) {
            return $this->conResultado(
                $base,
                'omitida',
                'No se puede evaluar: faltan la fecha de plantación o la cosecha estimada.',
                'fecha_estimada_cosecha',
                [
                    'fecha_plantacion' => $plantacion?->toDateString(),
                    'fecha_estimada_cosecha' => $cosecha?->toDateString(),
                    'limite_dias' => $limite,
                ],
            );
        }

        $duracion = $plantacion->diffInDays($cosecha);
        $valores = [
            'dias' => $duracion,
            'limite_dias' => $limite,
        ];

        if ($limite === null) {
            return $this->conResultado(
                $base,
                'omitida',
                'La regla no tiene un número de días configurado; el sistema no propone uno.',
                'fecha_estimada_cosecha',
                $valores,
            );
        }

        $prefijo = $modo === 'minima' ? 'mínima' : 'máxima';
        $cumple = $modo === 'minima' ? $duracion >= $limite : $duracion <= $limite;

        return $this->conResultado(
            $base,
            $cumple ? 'cumplida' : $this->resultadoFallido($base),
            $cumple
                ? sprintf('Duración de %d días: cumple la %s configurada de %d días.', $duracion, $prefijo, (int) $limite)
                : sprintf('Duración de %d días: no cumple la %s configurada de %d días.', $duracion, $prefijo, (int) $limite),
            'fecha_estimada_cosecha',
            $valores,
        );
    }

    /**
     * @param  array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}  $base
     * @param  array<string, mixed>  $datos
     * @return array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}
     */
    private function evaluarResponsable(array $base, array $datos): array
    {
        $responsableId = $datos['responsable_id'] ?? null;
        $asignado = $responsableId !== null && $responsableId !== '';

        return $this->conResultado(
            $base,
            $asignado ? 'cumplida' : $this->resultadoFallido($base),
            $asignado
                ? 'El ciclo tiene un responsable asignado.'
                : 'El ciclo no tiene responsable asignado.',
            'responsable_id',
            ['responsable_id' => $responsableId],
        );
    }

    /**
     * @param  array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}  $base
     * @param  array<string, mixed>  $valores
     * @return array{regla_id: int, regla_tipo: string, regla_nombre: string, severidad: string, resultado: string, mensaje: string, campo: string|null, parametros: array<string, mixed>, valores_evaluados: array<string, mixed>}
     */
    private function conResultado(array $base, string $resultado, string $mensaje, ?string $campo, array $valores): array
    {
        $base['resultado'] = $resultado;
        $base['mensaje'] = $mensaje;
        $base['campo'] = $campo;
        $base['valores_evaluados'] = $valores;

        return $base;
    }

    /**
     * @param  array{severidad: string}  $base
     */
    private function resultadoFallido(array $base): string
    {
        return $base['severidad'] === 'error' ? 'error' : 'advertencia';
    }

    /** @param array<string, mixed>|null $parametros */
    private function parametroNumerico(?array $parametros, string $clave): ?float
    {
        if ($parametros === null || ! array_key_exists($clave, $parametros) || ! is_numeric($parametros[$clave])) {
            return null;
        }

        return (float) $parametros[$clave];
    }

    private function fecha(mixed $valor): ?CarbonImmutable
    {
        if (! is_string($valor) || trim($valor) === '') {
            return null;
        }

        return CarbonImmutable::parse($valor);
    }
}
