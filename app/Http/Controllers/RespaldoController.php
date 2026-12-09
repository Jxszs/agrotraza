<?php

namespace App\Http\Controllers;

use App\Models\Respaldo;
use App\Services\BackupService;
use App\Support\Presenters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RespaldoController extends Controller
{
    public function __construct(private readonly BackupService $respaldos) {}

    public function index(): Response
    {
        $respaldos = Respaldo::query()
            ->latest('fecha')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('agrotraza/Respaldos/Index', [
            'respaldos' => [
                'data' => $respaldos->getCollection()->map(fn (Respaldo $respaldo): array => Presenters::respaldo($respaldo))->all(),
                'links' => $respaldos->linkCollection()->all(),
                'meta' => [
                    'current_page' => $respaldos->currentPage(),
                    'last_page' => $respaldos->lastPage(),
                    'per_page' => $respaldos->perPage(),
                    'total' => $respaldos->total(),
                ],
            ],
        ]);
    }

    public function store(): RedirectResponse
    {
        $respaldo = $this->respaldos->ejecutar(auth()->user());

        Inertia::flash('toast', $respaldo->estado === 'completado'
            ? ['type' => 'success', 'message' => 'Respaldo generado correctamente.']
            : ['type' => 'error', 'message' => 'El respaldo falló: '.$respaldo->observaciones]);

        return back();
    }

    public function descargar(Respaldo $respaldo): StreamedResponse|RedirectResponse
    {
        if (! $respaldo->ruta_archivo || ! Storage::disk('local')->exists($respaldo->ruta_archivo)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'El archivo de respaldo ya no está disponible.']);

            return back();
        }

        return Storage::disk('local')->download(
            $respaldo->ruta_archivo,
            basename($respaldo->ruta_archivo),
        );
    }
}
