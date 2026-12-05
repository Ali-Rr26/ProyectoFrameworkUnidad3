<?php

namespace App\Http\Resources;

use App\Models\Configuracion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Configuracion */
class ConfiguracionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return $this->resource->only([
            'corte_pedidos_minutos', 'limite_personas_grupo', 'duracion_reserva_minutos',
            'cancelacion_reserva_horas', 'minutos_sin_pago',
            'entrega_domicilio', 'pedido_minimo_domicilio', 'envio_gratis_desde',
        ]);
    }
}
