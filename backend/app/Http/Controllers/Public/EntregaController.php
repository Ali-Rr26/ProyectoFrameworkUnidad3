<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\ZonaEnvioResource;
use App\Models\ZonaEnvio;
use App\Services\Empresas\ConfiguracionService;
use App\Support\EmpresaActual;
use Illuminate\Http\JsonResponse;

/** Opciones de entrega de una empresa (para el checkout): domicilio, mínimo, zonas. */
class EntregaController extends Controller
{
    public function __invoke(EmpresaActual $empresaActual, ConfiguracionService $configuracion): JsonResponse
    {
        $config = $configuracion->de($empresaActual->obtener());

        return response()->json(['data' => [
            'retiro' => true,
            'domicilio' => $config->entrega_domicilio,
            'pedido_minimo_domicilio' => $config->pedido_minimo_domicilio,
            'envio_gratis_desde' => $config->envio_gratis_desde,
            'zonas' => $config->entrega_domicilio
                ? ZonaEnvioResource::collection(ZonaEnvio::query()->where('activa', true)->orderBy('nombre')->get())
                : [],
        ]]);
    }
}
