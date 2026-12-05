<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEmpresa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['corte_pedidos_minutos', 'limite_personas_grupo', 'duracion_reserva_minutos', 'cancelacion_reserva_horas', 'minutos_sin_pago', 'entrega_domicilio', 'pedido_minimo_domicilio', 'envio_gratis_desde'])]
class Configuracion extends Model
{
    use BelongsToEmpresa;

    protected $table = 'configuraciones';

    protected function casts(): array
    {
        return [
            'corte_pedidos_minutos' => 'integer',
            'limite_personas_grupo' => 'integer',
            'duracion_reserva_minutos' => 'integer',
            'cancelacion_reserva_horas' => 'integer',
            'minutos_sin_pago' => 'integer',
            'entrega_domicilio' => 'boolean',
            'pedido_minimo_domicilio' => 'decimal:2',
            'envio_gratis_desde' => 'decimal:2',
        ];
    }
}
