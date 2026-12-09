<?php

namespace App\Http\Controllers;

use App\Models\Actividad;
use App\Models\Lote;
use App\Models\Predio;
use App\Models\Respaldo;
use App\Models\Sector;
use App\Support\Catalogos;
use App\Support\Presenters;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $predios = Predio::visiblesPara();
        $sectores = Sector::visiblesPara();
        $lotes = Lote::visiblesPara();
        $actividades = Actividad::visiblesPara();

        $porTipo = collect(Catalogos::TIPOS_ACTIVIDAD)->map(
            fn (string $label, string $tipo): array => [
                'tipo' => $tipo,
                'label' => $label,
                'total' => (clone $actividades)->where('tipo', $tipo)->count(),
            ],
        )->values()->all();

        $recientes = (clone $actividades)
            ->with(['lote.sector.predio', 'responsable', 'registradoPor'])
            ->latest('fecha')
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (Actividad $actividad): array => Presenters::actividad($actividad))
            ->all();

        $ultimoRespaldo = Respaldo::query()->latest('fecha')->first();

        return Inertia::render('Dashboard', [
            'estadisticas' => [
                'predios' => $predios->count(),
                'predios_activos' => (clone $predios)->where('activo', true)->count(),
                'sectores' => $sectores->count(),
                'lotes' => $lotes->count(),
                'actividades' => $actividades->count(),
                'actividades_mes' => (clone $actividades)
                    ->whereBetween('fecha', [now()->startOfMonth(), now()->endOfMonth()])
                    ->count(),
            ],
            'porTipo' => $porTipo,
            'actividadesRecientes' => $recientes,
            'ultimoRespaldo' => $ultimoRespaldo
                ? Presenters::respaldo($ultimoRespaldo)
                : null,
        ]);
    }
}
