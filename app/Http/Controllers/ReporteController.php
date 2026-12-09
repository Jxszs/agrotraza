<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Lote;
use App\Services\TrazabilidadService;
use App\Support\Catalogos;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    public function index(Request $request): Response
    {
        $actividades = TrazabilidadService::consultar($request, 'asc')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('agrotraza/Reportes/Index', [
            'actividades' => [
                'data' => $actividades->getCollection()->map(fn (Actividad $actividad): array => Presenters::actividad($actividad))->all(),
                'links' => $actividades->linkCollection()->all(),
                'meta' => [
                    'current_page' => $actividades->currentPage(),
                    'last_page' => $actividades->lastPage(),
                    'per_page' => $actividades->perPage(),
                    'total' => $actividades->total(),
                ],
            ],
            'lote' => $request->filled('lote_id')
                ? (($lote = Lote::visiblesPara()->find($request->integer('lote_id'))) ? Presenters::lote($lote) : null)
                : null,
            'predios' => Selectores::predios(),
            'lotes' => Selectores::lotes(),
            'ciclos' => Selectores::ciclos(),
            'operarios' => Selectores::operarios(),
            'tipos' => Catalogos::opciones(Catalogos::TIPOS_ACTIVIDAD),
            'estados' => Catalogos::opciones(Catalogos::ESTADOS_ACTIVIDAD),
            'filtros' => $request->only(TrazabilidadService::FILTROS),
        ]);
    }

    public function exportarCsv(Request $request): StreamedResponse
    {
        $registros = TrazabilidadService::consultar($request, 'asc')
            ->get()
            ->map(fn (Actividad $actividad): array => Presenters::actividad($actividad));

        $nombre = 'trazabilidad_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($registros): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF"); // BOM para que Excel reconozca UTF-8.
            fputcsv($handle, [
                'Fecha', 'Hora', 'Tipo', 'Predio', 'Sector', 'Lote', 'Ciclo',
                'Responsable', 'Registrado por', 'Ejecutor', 'Cantidad', 'Unidad',
                'Resultado', 'Estado', 'Observaciones',
            ], ';');

            foreach ($registros as $registro) {
                $partes = explode(' / ', (string) $registro['ruta_lote']);

                fputcsv($handle, [
                    $registro['fecha'],
                    $registro['hora'] ?? '',
                    $registro['tipo_label'],
                    $partes[0],
                    $partes[1] ?? '',
                    $partes[2] ?? $registro['lote_nombre'],
                    $registro['ciclo_nombre'] ?? '',
                    $registro['responsable'],
                    $registro['registrado_por'],
                    $registro['operario'],
                    $registro['cantidad'] ?? '',
                    $registro['unidad_simbolo'] ?? '',
                    $registro['resultado_label'] ?? '',
                    $registro['estado_label'],
                    $registro['observaciones'],
                ], ';');
            }

            fclose($handle);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function imprimir(Request $request): View
    {
        $registros = TrazabilidadService::consultar($request, 'asc')
            ->get()
            ->map(fn (Actividad $actividad): array => Presenters::actividad($actividad))
            ->all();

        $lote = $request->filled('lote_id')
            ? Lote::visiblesPara()->find($request->integer('lote_id'))
            : null;

        return view('reportes.trazabilidad', [
            'actividades' => $registros,
            'lote' => $lote?->nombre,
            'ruta' => $lote ? Presenters::lote($lote)['ruta'] : 'Todos los lotes',
            'fechaDesde' => $request->string('fecha_desde')->toString(),
            'fechaHasta' => $request->string('fecha_hasta')->toString(),
            'generadoPor' => auth()->user()?->name,
        ]);
    }
}
