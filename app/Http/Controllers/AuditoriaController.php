<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Support\Presenters;
use App\Support\Selectores;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditoriaController extends Controller
{
    public function index(Request $request): Response
    {
        $auditorias = Auditoria::query()
            ->with('usuario:id,name')
            ->when($request->filled('user_id'), fn ($query) => $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('entidad'), fn ($query) => $query->where('entidad', $request->string('entidad')->toString()))
            ->when($request->filled('fecha_desde'), fn ($query) => $query->whereDate('fecha', '>=', $request->string('fecha_desde')->toString()))
            ->when($request->filled('fecha_hasta'), fn ($query) => $query->whereDate('fecha', '<=', $request->string('fecha_hasta')->toString()))
            ->latest('fecha')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('agrotraza/Auditorias/Index', [
            'auditorias' => [
                'data' => $auditorias->getCollection()->map(fn (Auditoria $auditoria): array => Presenters::auditoria($auditoria))->all(),
                'links' => $auditorias->linkCollection()->all(),
                'meta' => [
                    'current_page' => $auditorias->currentPage(),
                    'last_page' => $auditorias->lastPage(),
                    'per_page' => $auditorias->perPage(),
                    'total' => $auditorias->total(),
                ],
            ],
            'usuarios' => Selectores::usuarios(false),
            'filtros' => $request->only(['user_id', 'entidad', 'fecha_desde', 'fecha_hasta']),
        ]);
    }
}
