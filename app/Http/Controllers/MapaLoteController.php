<?php

namespace App\Http\Controllers;

use App\Http\Requests\MapaLoteRequest;
use App\Models\Lote;
use App\Models\VersionMapaLote;
use App\Services\AuditService;
use App\Services\MapaLoteService;
use App\Support\Presenters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MapaLoteController extends Controller
{
    public function __construct(private readonly MapaLoteService $service) {}

    public function index(Lote $lote): Response
    {
        abort_unless(Lote::visiblesPara()->whereKey($lote->id)->exists(), 403);

        return $this->render($lote);
    }

    public function guardar(MapaLoteRequest $request, Lote $lote): RedirectResponse
    {
        abort_unless(Lote::visiblesPara()->whereKey($lote->id)->exists(), 403);

        $anterior = $lote->mapa;
        $mapa = $this->service->guardar($lote, $request->validated());

        AuditService::registrar(
            $anterior !== null ? 'Actualizó mapa de lote' : 'Registró mapa de lote',
            'MapaLote',
            $mapa->id,
            null,
            [
                'lote_id' => $lote->id,
                'nombre' => $mapa->nombre,
                'motivo' => $request->string('motivo')->toString(),
            ],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Mapa guardado. Cada cambio de geometría queda registrado en el historial; la superficie original del lote no se modifica.',
        ]);

        return redirect()->route('lotes.mapa.index', $lote);
    }

    public function eliminar(Request $request, Lote $lote): RedirectResponse
    {
        abort_unless(Lote::visiblesPara()->whereKey($lote->id)->exists(), 403);

        $request->validate(['motivo' => ['nullable', 'string', 'max:500']]);
        $mapa = $lote->mapa;

        if ($mapa === null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'El lote no tiene un mapa registrado.']);

            return back();
        }

        $id = $mapa->id;
        $this->service->eliminar($lote, $request->only('motivo'));

        AuditService::registrar('Eliminó mapa de lote', 'MapaLote', $id, null, ['lote_id' => $lote->id]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mapa eliminado. La geometría anterior se conserva en el historial.']);

        return redirect()->route('lotes.mapa.index', $lote);
    }

    private function render(Lote $lote): Response
    {
        $lote->loadMissing('sector.predio');
        $mapa = $lote->mapa;

        return Inertia::render('agrotraza/Mapas/Index', [
            'lote' => Presenters::lote($lote),
            'mapa' => $mapa !== null ? Presenters::mapaLote($mapa) : null,
            'versiones' => $mapa !== null
                ? $mapa->versiones()->with('usuario')->get()->map(
                    fn (VersionMapaLote $version): array => Presenters::versionMapaLote($version),
                )->all()
                : [],
        ]);
    }
}
