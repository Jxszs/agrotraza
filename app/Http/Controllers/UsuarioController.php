<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Models\User;
use App\Services\AuditService;
use App\Support\Catalogos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UsuarioController extends Controller
{
    public function index(Request $request): Response
    {
        $usuarios = User::query()
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')->toString()))
            ->when($request->string('q')->toString(), fn ($query, string $q) => $query->where(function ($query) use ($q): void {
                $query->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
            }))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('agrotraza/Usuarios/Index', [
            'usuarios' => [
                'data' => $usuarios->getCollection()->map(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'role_label' => Catalogos::etiqueta(Catalogos::ROLES, $user->role),
                    'activo' => (bool) $user->activo,
                    'email_verified' => $user->email_verified_at !== null,
                ])->all(),
                'links' => $usuarios->linkCollection()->all(),
                'meta' => [
                    'current_page' => $usuarios->currentPage(),
                    'last_page' => $usuarios->lastPage(),
                    'per_page' => $usuarios->perPage(),
                    'total' => $usuarios->total(),
                ],
            ],
            'roles' => Catalogos::opciones(Catalogos::ROLES),
            'filtros' => $request->only(['q', 'role']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('agrotraza/Usuarios/Form', [
            'usuario' => null,
            'roles' => Catalogos::opciones(Catalogos::ROLES),
        ]);
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $datos['activo'] = $request->boolean('activo', true);
        $datos['email_verified_at'] = now();

        $usuario = User::query()->create($datos);

        AuditService::registrar('Creó usuario', 'Usuario', $usuario->id, null, $this->datosAuditoria($datos));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario creado correctamente.']);

        return redirect()->route('usuarios.index');
    }

    public function edit(User $usuario): Response
    {
        return Inertia::render('agrotraza/Usuarios/Form', [
            'usuario' => [
                'id' => $usuario->id,
                'name' => $usuario->name,
                'email' => $usuario->email,
                'role' => $usuario->role,
                'activo' => (bool) $usuario->activo,
            ],
            'roles' => Catalogos::opciones(Catalogos::ROLES),
        ]);
    }

    public function update(UsuarioRequest $request, User $usuario): RedirectResponse
    {
        $datos = $request->validated();
        $datos['activo'] = $request->boolean('activo');

        if (! $request->filled('password')) {
            unset($datos['password']);
        }

        $anteriores = AuditService::valoresAnteriores($usuario, array_keys($datos));

        $nuevoRol = $datos['role'] ?? $usuario->role;

        if ($usuario->esAdministrador() && $nuevoRol !== 'administrador') {
            $administradores = User::query()->where('role', 'administrador')->count();

            if ($usuario->id === auth()->id() || $administradores <= 1) {
                Inertia::flash('toast', ['type' => 'error', 'message' => 'No se puede cambiar el rol del único administrador activo.']);

                return back();
            }
        }

        $usuario->update($datos);

        AuditService::registrar('Actualizó usuario', 'Usuario', $usuario->id, $anteriores, $this->datosAuditoria($datos));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario actualizado correctamente.']);

        return redirect()->route('usuarios.index');
    }

    public function cambiarEstado(Request $request, User $usuario): RedirectResponse
    {
        $request->validate(['activo' => ['required', 'boolean']]);

        if ($usuario->id === auth()->id()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No puedes desactivar tu propia cuenta.']);

            return back();
        }

        $anteriores = ['activo' => $usuario->activo];
        $usuario->update(['activo' => $request->boolean('activo')]);

        AuditService::registrar(
            $usuario->activo ? 'Activó usuario' : 'Desactivó usuario',
            'Usuario',
            $usuario->id,
            $anteriores,
            ['activo' => $usuario->activo],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado del usuario actualizado.']);

        return back();
    }

    public function destroy(User $usuario): RedirectResponse
    {
        if ($usuario->id === auth()->id()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'No puedes eliminar tu propia cuenta.']);

            return back();
        }

        $anteriores = ['name' => $usuario->name, 'email' => $usuario->email, 'role' => $usuario->role];
        $usuario->delete();

        AuditService::registrar('Eliminó usuario', 'Usuario', $usuario->id, $anteriores, null);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario eliminado correctamente.']);

        return redirect()->route('usuarios.index');
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function datosAuditoria(array $datos): array
    {
        unset($datos['password']);

        return $datos;
    }
}
