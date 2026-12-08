<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuarios\StoreUsuarioPlataformaRequest;
use App\Http\Resources\UserResource;
use App\Models\Empresa;
use App\Models\User;
use App\Services\Usuarios\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;

/**
 * Superadmin: usuarios de todas las empresas (grupo /api/plataforma, `can:plataforma`).
 * Puede crear personal de cualquier rol de empresa (Administrador incluido) en la empresa elegida.
 */
class UsuarioController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'empresa' => ['sometimes', 'uuid'],
            'rol' => ['sometimes', 'string', 'max:40'],
            'buscar' => ['sometimes', 'string', 'max:120'],
        ]);

        $usuarios = User::query()
            ->with(['role', 'empresa'])
            ->when($request->filled('empresa'), fn ($q) => $q->whereRelation('empresa', 'uuid', $request->string('empresa')))
            ->when($request->filled('rol'), fn ($q) => $q->whereRelation('role', 'slug', $request->string('rol')))
            ->when($request->filled('buscar'), function ($q) use ($request): void {
                $texto = '%'.$request->string('buscar').'%';
                $q->where(fn ($w) => $w->whereLike('nombre', $texto, caseSensitive: false)->orWhereLike('email', $texto, caseSensitive: false));
            })
            ->orderBy('nombre')
            ->paginate($this->porPagina($request));

        return UserResource::collection($usuarios);
    }

    public function store(StoreUsuarioPlataformaRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $empresa = Empresa::query()->where('uuid', $datos['empresa'])->firstOrFail();
        $usuario = $this->users->crearPersonal($empresa, Arr::except($datos, 'empresa'), $request->user());

        return (new UserResource($usuario->load(['role', 'empresa'])))->response()->setStatusCode(201);
    }

    public function desactivar(Request $request, User $usuario): UserResource
    {
        return new UserResource($this->users->desactivar($usuario, $request->user())->load(['role', 'empresa']));
    }

    public function activar(Request $request, User $usuario): UserResource
    {
        return new UserResource($this->users->activar($usuario, $request->user())->load(['role', 'empresa']));
    }
}
