<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuarios\StoreUsuarioRequest;
use App\Http\Requests\Usuarios\UpdateUsuarioRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Usuarios\UserService;
use App\Support\EmpresaActual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Personal de la empresa actual (spec §4.9.5). */
class UsuarioController extends Controller
{
    public function __construct(
        private readonly UserService $users,
        private readonly EmpresaActual $empresaActual,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $usuarios = $this->empresaActual->obtener()->usuarios()
            ->with('role')
            ->orderBy('nombre')
            ->paginate($this->porPagina($request));

        return UserResource::collection($usuarios);
    }

    public function store(StoreUsuarioRequest $request): JsonResponse
    {
        $usuario = $this->users->crearPersonal($this->empresaActual->obtener(), $request->validated(), $request->user());

        return (new UserResource($usuario->load('role')))->response()->setStatusCode(201);
    }

    public function show(User $usuario): UserResource
    {
        $this->authorize('view', $usuario);

        return new UserResource($usuario->load('role'));
    }

    public function update(UpdateUsuarioRequest $request, User $usuario): UserResource
    {
        return new UserResource($this->users->actualizar($usuario, $request->validated(), $request->user())->load('role'));
    }

    public function desactivar(Request $request, User $usuario): UserResource
    {
        $this->authorize('cambiarEstado', $usuario);

        return new UserResource($this->users->desactivar($usuario, $request->user())->load('role'));
    }

    public function activar(Request $request, User $usuario): UserResource
    {
        $this->authorize('cambiarEstado', $usuario);

        return new UserResource($this->users->activar($usuario, $request->user())->load('role'));
    }
}
