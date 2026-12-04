<?php

namespace App\Http\Controllers\App;

use App\Enums\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Horario\ConfiguracionRequest;
use App\Http\Resources\ConfiguracionResource;
use App\Services\Empresas\ConfiguracionService;
use App\Support\EmpresaActual;
use Illuminate\Support\Facades\Gate;

/** Parámetros de negocio de la empresa actual. */
class ConfiguracionController extends Controller
{
    public function __construct(private readonly ConfiguracionService $configuracion, private readonly EmpresaActual $empresaActual) {}

    public function show(): ConfiguracionResource
    {
        Gate::authorize(Permiso::ConfiguracionGestionar->value);

        return new ConfiguracionResource($this->configuracion->de($this->empresaActual->obtener()));
    }

    public function update(ConfiguracionRequest $request): ConfiguracionResource
    {
        return new ConfiguracionResource($this->configuracion->actualizar($this->empresaActual->obtener(), $request->validated(), $request->user()));
    }
}
