<?php

namespace App\Http\Controllers\App;

use App\Enums\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Reportes\PeriodoRequest;
use App\Http\Resources\AuditLogResource;
use App\Models\User;
use App\Services\Reportes\AuditoriaQuery;
use App\Support\EmpresaActual;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Auditoría de la empresa actual (EmpresaScope + RLS): operaciones o completa según el rol. */
class AuditoriaController extends Controller
{
    public function __invoke(PeriodoRequest $request, AuditoriaQuery $auditoria, EmpresaActual $empresaActual): AnonymousResourceCollection
    {
        Gate::authorize(Permiso::AuditoriaOperaciones->value);
        $request->validate(['accion' => ['sometimes', 'string', 'max:60']]);

        /** @var User $actor */
        $actor = $request->user();
        [$desde, $hasta] = $request->periodo($empresaActual->obtener()->zona_horaria);

        return AuditLogResource::collection(
            $auditoria->listar($desde, $hasta, $request->input('accion'), ! $actor->tienePermiso(Permiso::AuditoriaCompleta))
                ->paginate($this->porPagina($request)),
        );
    }
}
