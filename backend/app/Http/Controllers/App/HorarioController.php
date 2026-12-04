<?php

namespace App\Http\Controllers\App;

use App\Enums\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Horario\HorarioRequest;
use App\Http\Resources\HorarioAtencionResource;
use App\Services\Horario\HorarioService;
use App\Support\EmpresaActual;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/** Horario semanal de la empresa actual. */
class HorarioController extends Controller
{
    public function __construct(private readonly HorarioService $horario, private readonly EmpresaActual $empresaActual) {}

    public function show(): AnonymousResourceCollection
    {
        Gate::authorize(Permiso::CatalogoVer->value);
        $empresa = $this->empresaActual->obtener();

        return HorarioAtencionResource::collection($this->horario->semana($empresa))
            ->additional(['estado' => $this->horario->estado($empresa)]);
    }

    public function update(HorarioRequest $request): AnonymousResourceCollection
    {
        return HorarioAtencionResource::collection(
            $this->horario->actualizarHorario($this->empresaActual->obtener(), $request->validated('dias'), $request->user()),
        );
    }
}
